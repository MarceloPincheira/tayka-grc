<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->risk = ['company_id' => $this->company, 'owner_position_id' => $this->position, 'name' => 'Interrupción',
        'threat' => 'Falla', 'vulnerability' => 'Dependencia'];
    $this->base = ['kind' => 'inherente', 'assessed_on' => today()->toDateString(), 'justification' => 'Revisión del escenario'];
});

/** @param array{company_id: int, owner_position_id: int, name: string, threat: string, vulnerability: string} $risk */
function assessmentPath(array $risk, string $method): string
{
    $process = $method === 'process';
    $table = DB::table($process ? 'processes' : 'assets');
    $element = $table->where('company_id', $risk['company_id'])->value('id')
        ?? $table->insertGetId(['name' => 'Recurso de prueba', 'company_id' => $risk['company_id']]);
    $id = DB::table('risks')->insertGetId($risk + ['method' => $method, ($process ? 'process_id' : 'asset_id') => $element]);

    return "/riesgos/$id/evaluaciones";
}

/** @return array{confidentiality: int, integrity: int, availability: int, threat: int, vulnerability: int} */
function assetFactors(): array
{
    return ['confidentiality' => 5, 'integrity' => 4, 'availability' => 2, 'threat' => 4, 'vulnerability' => 2];
}

/** @return array{exposure: int, frequent: int, participation: int, incidents: int, severity: int} */
function processFactors(): array
{
    return ['exposure' => 1, 'frequent' => 1, 'participation' => 1, 'incidents' => 0, 'severity' => 5];
}

/** @return array<string, int|string> */
function protectionFactors(string $type, int $grade): array
{
    return ['control_type' => $type] + array_fill_keys(['application', 'monitoring', 'responsibility', 'prevention', 'documentation'], $grade);
}

it('calcula el puntaje del activo sin redondeos intermedios y guarda los factores como números', function () {
    $path = assessmentPath($this->risk, 'asset');
    $this->post($path, $this->base + ['factors' => array_map('strval', assetFactors())])->assertRedirect()->assertValid();
    $original = DB::table('risk_assessments')->sole();
    expect(json_decode($original->factors, true))->toBe(assetFactors())
        ->and($original->baseline_id)->toBeNull()
        ->and($original->user_id)->toBe($this->officer->id)
        ->and([$original->scale, $original->likelihood, $original->impact, $original->score])->toBe([4, 4, 2, 29.33]);
    $this->assertDatabaseHas('audit_events', ['event' => 'riesgo.evaluado', 'user_id' => $this->officer->id]);

    [$control, $version] = RiskEvidence::create($this->company, $this->officer);
    $factors = ['threat' => 2, 'vulnerability' => 1];
    $residual = ['kind' => 'residual', 'baseline_id' => $original->id, 'factors' => $factors] + $this->base;
    $this->post($path, $residual)->assertInvalid('controls');
    $this->post($path, $residual + ['controls' => [$control]])->assertRedirect()->assertValid();
    $row = DB::table('risk_assessments')->where('kind', 'residual')->sole();
    expect($row->score)->toBe(7.33)->and($row->baseline_id)->toBe($original->id)
        ->and(json_decode($row->factors, true))->toMatchArray($factors + assetFactors())
        ->and(json_decode($row->support, true))->toBe([$control => [$version]]);
    $this->travel(3)->days();
    $this->post($path, ['assessed_on' => today()->toDateString(), 'controls' => [$control]] + $residual)->assertInvalid('controls');
    $this->assertDatabaseHas('risk_assessments', ['id' => $row->id, 'score' => 7.33]);
    $this->assertDatabaseCount('risk_assessments', 2);
});

it('calcula la exposición del proceso y redondea el grado conjunto de protección', function () {
    $path = assessmentPath($this->risk, 'process');
    $this->post($path, $this->base + ['factors' => array_map('strval', processFactors())])->assertRedirect()->assertValid();
    $original = DB::table('risk_assessments')->sole();
    expect([$original->scale, $original->likelihood, $original->impact, (float) $original->score])->toBe([5, 4, 5, 20.0]);
    [$control] = RiskEvidence::create($this->company, $this->officer);
    $residual = ['kind' => 'residual', 'baseline_id' => $original->id] + $this->base;
    $this->post($path, $residual + ['factors' => ['control_type' => 'none']])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('risk_assessments', ['kind' => 'residual', 'score' => 20, 'baseline_id' => $original->id]);

    foreach (['specific' => [20, 16, 12, 8, 4], 'general' => [20, 19, 18, 17, 16]] as $type => $scores) {
        foreach ($scores as $index => $score) {
            $factors = protectionFactors($type, $index + 1);
            if ($index === 3) {
                $factors['monitoring'] = 2;
            }
            $this->post($path, $residual + ['controls' => [$control], 'factors' => $factors])->assertRedirect()->assertValid();
            $row = DB::table('risk_assessments')->latest('id')->first();
            expect([$row->baseline_id, $row->likelihood, $row->impact, (float) $row->score])->toBe([$original->id, 4, 5, (float) $score])
                ->and(json_decode($row->factors, true))->toMatchArray(processFactors() + $factors);
        }
    }
});

it('exige la última referencia inherente del escenario al día de la evaluación incluso en simulaciones', function () {
    $path = assessmentPath($this->risk, 'asset');
    $other = assessmentPath($this->risk, 'asset');
    $inherent = ['factors' => assetFactors()] + $this->base;
    $yesterday = today()->subDay()->toDateString();
    $this->post($path, ['assessed_on' => $yesterday] + $inherent)->assertValid();
    $prior = DB::table('risk_assessments')->sole()->id;
    $this->post($other, $inherent)->assertValid();
    $foreign = DB::table('risk_assessments')->max('id');
    $this->post($path, $inherent)->assertValid();
    $superseded = DB::table('risk_assessments')->max('id');
    $this->post($path, $inherent)->assertValid();
    $current = DB::table('risk_assessments')->max('id');
    $draft = ['kind' => 'simulacion', 'factors' => ['threat' => 1, 'vulnerability' => 2]] + $this->base;
    $this->post($path, $draft)->assertInvalid('baseline_id');
    foreach ([$prior, $foreign, $superseded, $current + 10] as $invalid) {
        $this->post($path, $draft + ['baseline_id' => $invalid])->assertInvalid('baseline_id');
    }
    $this->post($path, ['assessed_on' => $yesterday, 'baseline_id' => $current] + $draft)->assertInvalid('baseline_id');
    $this->post($path, ['assessed_on' => $yesterday, 'baseline_id' => $prior] + $draft)->assertRedirect()->assertValid();
    $this->post($path, $draft + ['baseline_id' => DB::table('risk_assessments')->max('id')])->assertInvalid('baseline_id');
    $this->post($path, $draft + ['baseline_id' => $current])->assertRedirect()->assertValid();
    $this->assertDatabaseCount('risk_assessments', 6);
});

it('aísla los borradores sin evidencia y evita crear vínculos, acciones o asuntos al simular', function () {
    $path = assessmentPath($this->risk, 'process');
    $this->post($path, $this->base + ['factors' => processFactors()])->assertValid();
    $control = DB::table('controls')->insertGetId(['name' => 'Medida propuesta', 'code' => 'SIM']);
    $payload = ['baseline_id' => DB::table('risk_assessments')->sole()->id, 'controls' => [$control],
        'factors' => protectionFactors('specific', 5)] + $this->base;
    $this->post($path, ['kind' => 'residual'] + $payload)->assertInvalid('controls');
    $this->post($path, ['kind' => 'simulacion'] + $payload)->assertRedirect()->assertValid();
    $this->assertDatabaseCount('risk_controls', 0);
    $this->assertDatabaseCount('actions', 0);
    $this->assertDatabaseCount('committee_topics', 0);
    $audit = DB::table('audit_events')->where('event', 'riesgo.evaluado')->latest('id')->first();
    expect(json_decode($audit->changes, true))->not->toHaveKeys(['score', 'factors', 'controls']);
    $this->assertDatabaseCount('risk_assessments', 2);
    $this->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.projected.score', 4)->where('records.0.residual', null)->has('records.0.history', 2));
    $this->actingAs(User::factory()->create()->assignRole('oficial'))->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.projected', null)->where('records.0.residual', null)->has('records.0.history', 1));
    $this->actingAs(User::factory()->create())->post($path, ['kind' => 'simulacion'] + $payload)->assertForbidden();
    $this->actingAs($this->officer)->post($path, ['kind' => 'simulacion', 'controls' => [$control + 1]] + $payload)->assertForbidden();
});

it('rechaza factores de control incoherentes o manipulados en el proceso', function () {
    $path = assessmentPath($this->risk, 'process');
    $this->post($path, $this->base + ['factors' => processFactors()])->assertValid();
    $control = DB::table('controls')->insertGetId(['name' => 'Medida propuesta', 'code' => 'SIM']);
    $draft = ['kind' => 'simulacion', 'baseline_id' => DB::table('risk_assessments')->sole()->id] + $this->base;
    $type = ['control_type' => 'none'];
    $grades = protectionFactors('specific', 4);
    $this->post($path, $draft + ['factors' => $grades])->assertInvalid('controls');
    $this->post($path, $draft + ['factors' => $type, 'controls' => [$control]])->assertInvalid('controls');
    $this->post($path, $draft + ['factors' => $type + $grades])->assertInvalid('factors');
    $this->post($path, $draft + ['factors' => $type + processFactors()])->assertInvalid('factors');
    foreach (['control_type' => 'unknown', 'application' => 0, 'monitoring' => 6, 'responsibility' => 2.3, 'prevention' => true, 'documentation' => null] as $key => $value) {
        $this->post($path, $draft + ['factors' => [$key => $value] + $grades, 'controls' => [$control]])->assertInvalid("factors.$key");
    }
    $this->assertDatabaseCount('risk_assessments', 1);
});

it('no permite cambiar el método, los valores calculados ni los factores de referencia', function () {
    $simple = assessmentPath($this->risk, 'simple');
    $asset = assessmentPath($this->risk, 'asset');
    $process = assessmentPath($this->risk, 'process');
    $manual = ['scale' => 5, 'likelihood' => 3, 'impact' => 5] + $this->base;
    $guided = $this->base + ['factors' => assetFactors()];
    $this->post($simple, $guided)->assertInvalid('factors');
    $this->post($simple, $manual + ['baseline_id' => 1])->assertInvalid('baseline_id');
    $this->post($asset, $manual)->assertInvalid('factors');
    $this->post($process, $guided)->assertInvalid('factors');
    $this->post($asset, $guided + $manual)->assertInvalid(['scale', 'impact', 'likelihood']);
    foreach (['user_id' => $this->officer->id, 'score' => 1, 'multiplier' => 0, 'method' => 'process', 'baseline_id' => 1, 'controls' => [1]] as $key => $value) {
        $this->post($asset, $guided + [$key => $value])->assertInvalid($key);
    }
    foreach (['confidentiality' => 6, 'integrity' => 0, 'availability' => null, 'threat' => 5, 'vulnerability' => 2.7] as $key => $value) {
        $this->post($asset, $this->base + ['factors' => [$key => $value] + assetFactors()])->assertInvalid("factors.$key");
    }
    foreach (['exposure' => 2, 'frequent' => -1, 'participation' => 'sí', 'incidents' => true, 'severity' => 6] as $key => $value) {
        $this->post($process, $this->base + ['factors' => [$key => $value] + processFactors()])->assertInvalid("factors.$key");
    }
    $this->assertDatabaseCount('risk_assessments', 0);
    $this->post($asset, $guided)->assertValid();
    $draft = ['kind' => 'simulacion', 'baseline_id' => DB::table('risk_assessments')->sole()->id] + $guided;
    $this->post($asset, $draft)->assertInvalid('factors');
    $this->assertDatabaseCount('risk_assessments', 1);
});

it('mantiene la escala simple de 2 a 100 y permite revertir sin perder estos puntajes', function () {
    $path = assessmentPath($this->risk, 'simple');
    foreach ([1, 101] as $scale) {
        $this->post($path, $this->base + ['scale' => $scale, 'likelihood' => 1, 'impact' => 1])->assertInvalid('scale');
    }
    foreach ([2, 100] as $scale) {
        $this->post($path, $this->base + ['scale' => $scale, 'likelihood' => $scale, 'impact' => $scale])->assertRedirect()->assertValid();
    }
    $migration = require database_path('migrations/2026_01_02_140000_add_risk_assessment_factors.php');
    $migration->down();
    expect(DB::table('risk_assessments')->orderBy('id')->pluck('score')->all())->toBe([4, 10000]);
    $migration->up();
    foreach ([4, 10000] as $score) {
        $this->assertDatabaseHas('risk_assessments', ['score' => $score, 'baseline_id' => null, 'factors' => null]);
    }
    $asset = assessmentPath($this->risk, 'asset');
    $this->post($asset, $this->base + ['factors' => assetFactors()])->assertValid();
    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'La reversión perdería');
    $this->assertDatabaseHas('risk_assessments', ['score' => 29.33]);
});
