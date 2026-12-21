<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Support\RiskEvidence;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

final readonly class RiskCycleFixture
{
    public User $actor;

    public int $company;

    public int $position;

    public int $id;

    public array $scenario;

    public array $cycle;

    public function __construct()
    {
        $this->actor = User::factory()->create()->assignRole('oficial');
        actingAs($this->actor);
        $this->company = DB::table('companies')->insertGetId(['name' => 'Pruebas Delta', 'country' => 'CL']);
        $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
        $asset = DB::table('assets')->insertGetId(['name' => 'Registro de reservas', 'company_id' => $this->company]);
        $this->scenario = [
            'name' => 'Retraso en reservas', 'asset_id' => $asset, 'owner_position_id' => $this->position,
            'company_id' => $this->company, 'threat' => 'Falla del enlace', 'vulnerability' => 'Sin redundancia',
        ];
        post('/riesgos', $this->scenario)->assertValid();
        $this->id = DB::table('risks')->sole()->id;
        $this->cycle = [
            'name' => 'Revisión de reservas', 'company_id' => $this->company, 'method' => 'simple',
            'starts_on' => today()->subDay()->toDateString(), 'ends_on' => today()->toDateString(),
            'review_on' => today()->addMonth()->toDateString(), 'risk_ids' => [$this->id],
            'threshold' => 40, 'criteria' => 'Reducir interrupciones en temporada alta',
        ];
    }

    public function start(array $overrides = []): string
    {
        post('/riesgos/ciclos', $overrides + $this->cycle + ['user_id' => 9999])->assertValid()->assertRedirect();
        $cycle = DB::table('risk_cycles')->sole();
        expect($cycle->created_by)->toBe($this->actor->id);

        return '/riesgos/ciclos/'.$cycle->id;
    }

    public function assess(string $kind, array $extra = []): int
    {
        $rating = ['kind' => $kind, 'scale' => 5, 'impact' => 4, 'likelihood' => 3, 'assessed_on' => today()->toDateString(), 'justification' => 'Evaluación de la operación'];
        post("/riesgos/$this->id/evaluaciones", $extra + $rating)->assertValid()->assertRedirect();

        return DB::table('risk_assessments')->max('id');
    }
}

it('reutiliza escenarios, exige una revisión actual y conserva el corte al cerrar', function () {
    $fixture = new RiskCycleFixture;
    $path = $fixture->start();
    $this->get('/riesgos/ciclos')->assertInertia(fn (Page $p) => $p->where('cycles.0.name', $fixture->cycle['name'])->has('options', 1));
    $this->assertDatabaseCount('risks', 1);
    $this->assertDatabaseCount('risk_assessments', 0);
    $this->post("$path/cerrar")->assertInvalid('cycle');
    $inherent = $fixture->assess('inherente');
    $fixture->assess('simulacion');
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.residual', null)->where('rows.0.reviewed', false));
    $residual = $fixture->assess('residual');
    $review = ['strategy' => 'reduce', 'justification' => 'Probar enlace adicional', 'inherent_id' => $inherent, 'residual_id' => $residual];
    $this->post("$path/revisar/$fixture->id", ['justification' => ''] + $review)->assertInvalid('justification');
    $this->post("$path/revisar/$fixture->id", $review)->assertRedirect()->assertValid();
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.reviewed', true)->where('rows.0.above', true)->missing('rows.0.residual.support'));
    $next = $fixture->assess('residual', ['likelihood' => 2]);
    $this->post("$path/cerrar")->assertInvalid('cycle');
    $this->post("$path/revisar/$fixture->id", $review)->assertInvalid('review');
    $this->post("$path/revisar/$fixture->id", ['residual_id' => $next] + $review)->assertValid();
    $this->post("$path/cerrar")->assertRedirect()->assertValid();
    $this->post("$path/cerrar")->assertInvalid('cycle');
    $this->post("$path/revisar/$fixture->id", $review)->assertInvalid('cycle');
    $fixture->assess('residual', ['likelihood' => 1]);
    $this->post("/riesgos/$fixture->id/titulo", ['name' => 'Otra descripción', 'previous_name' => $fixture->scenario['name']])->assertValid();
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.name', $fixture->scenario['name'])->where('rows.0.above', false)
        ->where('rows.0.residual.score', 8)->where('rows.0.strategy', 'reduce')->where('rows.0.reviewed', true)
        ->where('rows.0.justification', $review['justification'])->whereNot('cycle.closed_at', null)->missing('cycle.snapshot'));
    $this->get($path.'?imprimir=1')->assertInertia(fn (Page $p) => $p->where('print', true)
        ->where('rows.0.name', $fixture->scenario['name'])->where('rows.0.residual.id', $next)
        ->where('cycle.closed_by', $fixture->actor->id)->where('cycle.criteria', $fixture->cycle['criteria']));
    $id = DB::table('risk_cycles')->sole()->id;
    $this->get('/riesgos/ciclos?repetir='.$id)->assertInertia(fn (Page $p) => $p->where('template.risk_ids.0', $fixture->id)
        ->where('template.threshold', 40)->missing('template.starts_on')->missing('template.strategy')->missing('template.snapshot'));
    $this->assertDatabaseCount('risk_cycles', 1);
    foreach (['creado', 'revisado', 'cerrado'] as $event) {
        $this->assertDatabaseHas('audit_events', ['event' => 'ciclo_riesgo.'.$event, 'user_id' => $fixture->actor->id]);
    }
    $this->assertDatabaseCount('risk_decisions', 0);
    $this->assertDatabaseCount('actions', 0);
});

it('valida período, método, selección y permisos sin mezclar empresas', function () {
    $fixture = new RiskCycleFixture;
    $other = DB::table('companies')->insertGetId(['name' => 'Delta Sur', 'country' => 'CL']);
    $this->post('/riesgos/ciclos', ['company_id' => $other] + $fixture->cycle)->assertInvalid('risk_ids');
    $this->post('/riesgos/ciclos', ['method' => 'asset'] + $fixture->cycle)->assertInvalid('risk_ids');
    $this->post('/riesgos/ciclos', ['risk_ids' => [$fixture->id, $fixture->id]] + $fixture->cycle)->assertInvalid('risk_ids.0');
    $this->post('/riesgos/ciclos', ['starts_on' => today()->addDay()->toDateString()] + $fixture->cycle)->assertInvalid('ends_on');
    $this->post('/riesgos/ciclos', ['threshold' => 105] + $fixture->cycle)->assertInvalid('threshold');
    $this->assertDatabaseCount('risk_cycles', 0);
    $path = $fixture->start();
    $reader = User::factory()->create();
    $this->actingAs($reader)->get($path)->assertForbidden();
    $this->post('/riesgos/ciclos', $fixture->cycle)->assertForbidden();
    DB::table('privilege_requests')->insert(['user_id' => $reader->id, 'requested_by' => $fixture->actor->id, 'resource' => 'risks',
        'action' => 'view', 'company_id' => $fixture->company, 'status' => 'granted', 'reason' => 'Consulta', 'starts_at' => now()]);
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('manage', false));
    $this->get('/riesgos/ciclos?repetir='.DB::table('risk_cycles')->sole()->id)->assertForbidden();
    $this->post("$path/cerrar")->assertForbidden();
    $this->post("$path/revisar/$fixture->id", ['strategy' => 'avoid', 'justification' => 'Trasladar', 'inherent_id' => 1, 'residual_id' => 2])->assertForbidden();
    $this->post("/riesgos/$fixture->id/titulo", ['previous_name' => $fixture->scenario['name'], 'name' => 'Cambio'])->assertForbidden();
    $this->travel(2)->days();
    DB::table('privilege_requests')->update(['ends_at' => now()->subDay()]);
    $this->get($path)->assertForbidden();
    $this->get($path.'?imprimir=1')->assertForbidden();
});

it('excluye resultados ajenos al período y bloquea el cierre cuando el respaldo vence', function () {
    $fixture = new RiskCycleFixture;
    [$control] = RiskEvidence::create($fixture->company, $fixture->actor);
    $path = $fixture->start();
    $fixture->assess('inherente', ['assessed_on' => today()->subWeek()->toDateString()]);
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.inherent', null));
    $inherent = $fixture->assess('inherente');
    $residual = $fixture->assess('residual', ['controls' => [$control]]);
    $this->post("$path/revisar/$fixture->id", ['strategy' => 'transfer', 'justification' => 'Póliza', 'inherent_id' => $inherent, 'residual_id' => $residual])->assertValid();
    $this->travel(3)->days();
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.pending', true)->where('rows.0.reviewed', false));
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('risks.0.pending', true)->where('risks.0.inherent.score', 12));
    $this->post("$path/cerrar")->assertInvalid('cycle');
});

it('exige actualizar el residual simple si se registró un nuevo inherente el mismo día', function () {
    $fixture = new RiskCycleFixture;
    $path = $fixture->start();
    $fixture->assess('inherente');
    $residual = $fixture->assess('residual');
    $inherent = $fixture->assess('inherente');
    $review = ['strategy' => 'reduce', 'justification' => 'Restaurar enlace', 'inherent_id' => $inherent, 'residual_id' => $residual];
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.ready', false));
    $this->post("$path/revisar/$fixture->id", $review)->assertInvalid('review');
    $this->post("$path/revisar/$fixture->id", ['residual_id' => $fixture->assess('residual')] + $review)->assertValid();
});

it('respeta la escala guiada y exige actualizar el residual cuando cambia su referencia', function () {
    $fixture = new RiskCycleFixture;
    $this->post('/riesgos', ['method' => 'asset', 'name' => 'Error de sincronización'] + $fixture->scenario)->assertValid();
    $risk = DB::table('risks')->where('method', 'asset')->sole()->id;
    $path = $fixture->start(['method' => 'asset', 'risk_ids' => [$risk], 'threshold' => 25]);
    $assessment = "/riesgos/$risk/evaluaciones";
    $base = ['assessed_on' => today()->toDateString(), 'justification' => 'Escala por activo'];
    $factors = ['threat' => 2, 'vulnerability' => 2];
    $initial = ['kind' => 'inherente', 'factors' => $factors + ['confidentiality' => 5, 'integrity' => 5, 'availability' => 5]] + $base;
    $this->post($assessment, $initial)->assertValid();
    $baseline = DB::table('risk_assessments')->sole()->id;
    $this->post($assessment, ['kind' => 'residual', 'baseline_id' => $baseline, 'factors' => $factors] + $base)->assertValid();
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.ready', true)->where('rows.0.inherent.maximum', 80)
        ->where('rows.0.residual.score', 20)->where('rows.0.above', false));
    $review = ['strategy' => 'accept', 'justification' => 'En el umbral de referencia',
        'inherent_id' => $baseline, 'residual_id' => DB::table('risk_assessments')->max('id')];
    $this->post("$path/revisar/$fixture->id", $review)->assertForbidden();
    $this->post("$path/revisar/$risk", $review)->assertValid();
    $this->post($assessment, $initial)->assertValid();
    $this->get($path)->assertInertia(fn (Page $p) => $p->where('rows.0.ready', false)->where('rows.0.reviewed', false));
    $this->post("$path/cerrar")->assertInvalid('cycle');
    $this->assertDatabaseCount('risk_decisions', 0);
});

it('compara inherente y residual al corte sin confundir simulaciones ni cambiar relaciones al corregir títulos', function () {
    $fixture = new RiskCycleFixture;
    $fixture->assess('inherente');
    $fixture->assess('simulacion');
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('risks.0.inherent.score', 12)->where('risks.0.score', null)
        ->where('risks.0.inherent.maximum', 25)->where('risks.0.inherent.likelihood', 3)->missing('risks.0.inherent.support'));
    $data = ['previous_name' => $fixture->scenario['name'], 'name' => 'Interrupción de reservas'];
    $this->post("/riesgos/$fixture->id/titulo", $data)->assertValid()->assertRedirect();
    $this->post("/riesgos/$fixture->id/titulo", $data)->assertInvalid('previous_name');
    $this->assertDatabaseHas('risks', ['id' => $fixture->id, 'name' => $data['name'], 'owner_position_id' => $fixture->position]);
    $this->assertDatabaseCount('risk_assessments', 2);
    $this->assertDatabaseHas('audit_events', ['event' => 'riesgo.titulo', 'user_id' => $fixture->actor->id]);
});
