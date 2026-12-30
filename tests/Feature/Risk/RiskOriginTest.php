<?php

use App\Models\User;
use App\Risk\Queries\RiskQuery;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL']);
    $this->base = [
        'asset_id' => DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Archivo de pruebas']),
        'process_id' => DB::table('processes')->insertGetId(['company_id' => $this->company, 'name' => 'Preparar la entrega']),
    ];
    $this->risk = [
        'name' => 'Pérdida de registros', 'threat' => 'Incendio', 'vulnerability' => 'Soporte único',
        'company_id' => $this->company, 'owner_position_id' => DB::table('positions')->insertGetId(['name' => 'Coordinación']),
    ];
});

it('conserva los escenarios simples y permite el método guiado por activo', function () {
    $data = $this->risk + ['asset_id' => $this->base['asset_id']];
    $this->post('/riesgos', $data)->assertRedirect()->assertValid();
    $this->post('/riesgos', $data + ['method' => 'asset', 'process_id' => null])->assertRedirect()->assertValid();

    $this->get('/riesgos')->assertInertia(fn (Page $p) => $p->has('records', 2)
        ->where('records.0.method', 'asset')->where('records.0.asset', 'Archivo de pruebas')->missing('records.0.process_id')
        ->where('records.1.method', 'simple')->where('records.1.asset_id', $this->base['asset_id']));
});

it('registra un proceso sin activo y exige un cargo aunque el cliente envíe una cuenta', function () {
    $data = $this->risk + ['method' => 'process', 'asset_id' => null, 'process_id' => $this->base['process_id']];
    $this->post('/riesgos', $data + ['owner_id' => $this->officer->id])->assertInvalid('owner_id');
    $this->post('/riesgos', $data)->assertRedirect()->assertValid();

    $risk = DB::table('risks')->sole();
    expect($risk->asset_id)->toBeNull()->and($risk->process_id)->toBe($this->base['process_id']);
    $this->get("/riesgos?id=$risk->id")->assertInertia(fn (Page $p) => $p
        ->where('records.0.method', 'process')->where('records.0.process', 'Preparar la entrega')->missing('records.0.asset_id')
        ->where('records.0.owner', 'Coordinación')->where('options.processes.0.id', $this->base['process_id'])
        ->where('options.processes.0.company_id', $this->company));
});

it('rechaza métodos desconocidos, mezclas, referencias ausentes o de otra empresa', function () {
    $both = $this->risk + $this->base;
    $this->post('/riesgos', ['method' => 'mixto'] + $both)->assertInvalid('method');
    $this->post('/riesgos', $both)->assertInvalid('process_id');
    $this->post('/riesgos', ['method' => 'asset'] + $both)->assertInvalid('process_id');
    $this->post('/riesgos', ['method' => 'process'] + $both)->assertInvalid('asset_id');
    $this->post('/riesgos', ['method' => 'process'] + $this->risk)->assertInvalid('process_id');
    $this->post('/riesgos', ['method' => 'asset'] + $this->risk)->assertInvalid('asset_id');
    $other = DB::table('companies')->insertGetId(['name' => 'Filial secundaria', 'country' => 'PE']);
    $this->post('/riesgos', ['method' => 'process', 'process_id' => $this->base['process_id'], 'company_id' => $other] + $this->risk)->assertForbidden();
    $this->post('/riesgos', ['method' => 'asset', 'asset_id' => $this->base['asset_id'], 'company_id' => $other] + $this->risk)->assertForbidden();
    $this->assertDatabaseCount('risks', 0);
});

it('separa los permisos de proceso de los de activo en el alta, las opciones y la consulta', function () {
    $data = $this->risk + ['method' => 'process', 'process_id' => $this->base['process_id']];
    $this->post('/riesgos', $data)->assertRedirect()->assertValid();
    $reader = User::factory()->create();
    $grant = [
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'status' => 'granted', 'reason' => 'Revisión', 'starts_at' => now(),
    ];
    DB::table('privilege_requests')->insert(['resource' => 'risks', 'action' => 'manage'] + $grant);
    $view = ['resource' => 'inventory', 'resource_id' => $this->base['process_id'], 'action' => 'view'] + $grant;
    DB::table('privilege_requests')->insert(['inventory_type' => 'assets'] + $view);
    $this->actingAs($reader)->get('/riesgos')->assertInertia(fn (Page $p) => $p
        ->where('records.0.process', null)->missing('records.0.process_id')->has('options.processes', 0));
    $this->post('/riesgos', $data)->assertForbidden();

    DB::table('privilege_requests')->insert(['inventory_type' => 'processes', 'ends_at' => now()->addHour()] + $view);
    $this->get('/riesgos')->assertInertia(fn (Page $p) => $p
        ->where('records.0.process_id', $this->base['process_id'])->where('options.processes.0.name', 'Preparar la entrega'));
    $this->post('/riesgos', $data)->assertRedirect()->assertValid();
    $this->travel(2)->hours();
    $this->get('/riesgos')->assertInertia(fn (Page $p) => $p->has('options.processes', 0)
        ->missing('records.0.process_id')->where('records.0.process', null));
    $this->post('/riesgos', $data)->assertForbidden();
});

it('lee el histórico simple y calcula el porcentaje con su propia escala', function () {
    $risk = DB::table('risks')->insertGetId($this->risk + ['asset_id' => $this->base['asset_id']]);
    DB::table('risk_assessments')->insert([
        'risk_id' => $risk, 'kind' => 'residual', 'assessed_on' => today(), 'user_id' => $this->officer->id,
        'scale' => 10, 'impact' => 8, 'likelihood' => 5, 'score' => 40, 'support' => '[]', 'justification' => 'Revisión',
    ]);
    $this->get('/?critical=40')->assertInertia(fn (Page $p) => $p
        ->where('risks.0.maximum', 100)->where('risks.0.critical', true)->where('risks.0.score', 40));
    $this->get('/riesgos')->assertInertia(fn (Page $p) => $p->where('records.0.method', 'simple')
        ->where('records.0.residual.score', 40)->where('records.0.residual.factors', null)->where('records.0.history.0.baseline_id', null));
});

it('ordena el panel por porcentaje del máximo y toma solo las coordenadas del último residual al corte', function () {
    $asset = DB::table('risks')->insertGetId($this->risk + ['method' => 'asset', 'asset_id' => $this->base['asset_id']]);
    $process = DB::table('risks')->insertGetId($this->risk + ['method' => 'process', 'process_id' => $this->base['process_id']]);
    DB::table('risks')->insert($this->risk + ['asset_id' => $this->base['asset_id']]);
    $day = today()->subDay()->toDateString();
    $data = ['user_id' => $this->officer->id, 'support' => '[]', 'justification' => 'Revisión', 'kind' => 'residual', 'assessed_on' => $day];
    $base = ['risk_id' => $asset, 'scale' => 4, 'impact' => 2, 'likelihood' => 4, 'score' => 32] + $data;
    DB::table('risk_assessments')->insert($base);
    DB::table('risk_assessments')->insert(['kind' => 'simulacion', 'likelihood' => 1, 'score' => 8] + $base);
    DB::table('risk_assessments')->insert(['assessed_on' => today(), 'impact' => 4, 'score' => 64] + $base);
    DB::table('risk_assessments')->insert(['risk_id' => $process, 'scale' => 5, 'impact' => 5, 'likelihood' => 4, 'score' => 17] + $data);

    $this->get("/?until=$day&critical=68")->assertInertia(fn (Page $p) => $p->has('risks', 3)
        ->where('risks.0.id', $process)->where('risks.0.method', 'process')->where('risks.0.maximum', 25)
        ->where('risks.0.likelihood', 4)->where('risks.0.impact', 5)->where('risks.0.critical', true)
        ->where('risks.1.id', $asset)->where('risks.1.method', 'asset')->where('risks.1.maximum', 80)
        ->where('risks.1.score', 32)->where('risks.1.likelihood', 4)->where('risks.1.impact', 2)->where('risks.1.critical', false)
        ->where('risks.2.method', 'simple')->where('risks.2.maximum', null)->where('risks.2.likelihood', null)
        ->where('risks.2.impact', null)->where('risks.2.critical', null)->missing('risks.0.support')->missing('risks.0.factors'));
});

it('mantiene en el panel la madurez autorizada al corte aunque el historial filtrado esté vacío', function () {
    DB::table('positions')->insert(['name' => 'OSI']);
    RiskEvidence::create($this->company, $this->officer);
    DB::table('control_assessments')->update(['current_level' => 0, 'target_level' => 4, 'projected_level' => 3]);
    $scope = DB::table('control_scopes')->sole()->id;
    DB::table('control_scopes')->update(['period_from' => today()->subDays(2)]);
    $from = today()->toDateString();
    $until = today()->addMonth()->toDateString();
    $day = today()->addDay()->toDateString();
    $this->travel(2)->days();
    $new = (array) DB::table('control_assessments')->sole();
    unset($new['id']);
    DB::table('control_assessments')->insert(['created_at' => now(), 'current_level' => 2, 'projected_level' => null] + $new);

    $this->get("/?scope=$scope&from=$day&until=$day")->assertInertia(fn (Page $p) => $p
        ->where("scopes.$scope.from", $from)->where("scopes.$scope.until", $until)
        ->where('controls.0.cells.0.current', 0)->where('controls.0.cells.0.projected', 3)->where('controls.0.cells.0.target', 4)
        ->has('controls.0.cells.0.history', 0)->missing('controls.0.cells.0.justification'));
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('controls.0.cells.0.current', 2)
        ->where('controls.0.cells.0.projected', null)->has('controls.0.cells.0.history', 2));
    $reader = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'resource' => 'dashboard', 'action' => 'view', 'status' => 'granted', 'reason' => 'Resumen', 'starts_at' => now(),
    ]);
    $this->actingAs($reader)->get('/')->assertInertia(fn (Page $p) => $p->has('controls', 0));
    $this->get("/?scope=$scope")->assertForbidden();
});

it('devuelve factores y procedencia en la ficha y en el corte de comité sin publicar borradores privados', function () {
    $risk = DB::table('risks')->insertGetId($this->risk + ['method' => 'asset', 'asset_id' => $this->base['asset_id']]);
    $dimensions = ['confidentiality' => 5, 'integrity' => 4, 'availability' => 2];
    $base = [
        'risk_id' => $risk, 'user_id' => $this->officer->id, 'support' => '[]', 'assessed_on' => today(),
        'justification' => 'Escenario de prueba', 'scale' => 4, 'impact' => 2, 'likelihood' => 4, 'score' => 29.33,
        'factors' => json_encode($dimensions + ['threat' => 4, 'vulnerability' => 2]),
    ];
    $id = DB::table('risk_assessments')->insertGetId(['kind' => 'inherente'] + $base);
    $residual = DB::table('risk_assessments')->insertGetId(['kind' => 'residual', 'baseline_id' => $id] + $base);
    DB::table('risk_assessments')->insert([
        'kind' => 'simulacion', 'baseline_id' => $id, 'likelihood' => 1, 'score' => 7.33,
        'factors' => json_encode($dimensions + ['threat' => 1, 'vulnerability' => 2]),
    ] + $base);

    $this->get("/riesgos?id=$risk")->assertInertia(fn (Page $p) => $p
        ->where('records.0.inherent.factors.integrity', 4)->where('records.0.inherent.baseline_id', null)
        ->where('records.0.residual.factors.availability', 2)->where('records.0.residual.baseline_id', $id)
        ->where('records.0.residual.score', 29.33)->where('records.0.projected.score', 7.33)
        ->where('records.0.projected.factors.threat', 1)->where('records.0.projected.baseline_id', $id)
        ->where('records.0.history.1.factors.confidentiality', 5)->where('records.0.history.1.baseline_id', $id)
        ->missing('records.0.history.1.user_id'));
    $this->actingAs(User::factory()->create()->assignRole('oficial'))->get('/riesgos')->assertInertia(fn (Page $p) => $p
        ->has('records.0.history', 2)->where('records.0.projected', null)->where('records.0.history.0.id', $residual));
    $snapshot = RiskQuery::committeeSummary(RiskQuery::snapshot($risk));
    expect($snapshot['method'])->toBe('asset')->and($snapshot)->not->toHaveKeys(['projected', 'history'])
        ->and($snapshot['residual'])->not->toHaveKey('support')
        ->and($snapshot['residual']['factors'])->toMatchArray($dimensions)
        ->and($snapshot['residual']['baseline_id'])->toBe($id)
        ->and($snapshot['residual']['score'])->toBe(29.33);
});

it('presenta un acuerdo anterior como simple sin recalcularlo ni modificar la instantánea original', function () {
    $legacy = ['inherent' => null, 'residual' => ['score' => 20, 'scale' => 10, 'support' => []]];
    $summary = RiskQuery::committeeSummary($legacy);
    expect($summary)->toMatchArray([
        'method' => 'simple', 'inherent' => null, 'residual' => ['score' => 20, 'scale' => 10, 'factors' => null, 'baseline_id' => null],
    ])->and($legacy)->not->toHaveKey('method');
});

it('migra escenarios anteriores, impide dos orígenes y detiene una reversión con métodos guiados', function () {
    $migration = require database_path('migrations/2026_01_02_130000_add_risk_methods.php');
    $migration->down();
    $legacy = $this->risk + ['asset_id' => $this->base['asset_id']];
    DB::table('risks')->insert($legacy);
    $migration->up();
    $this->assertDatabaseHas('risks', $legacy + ['method' => 'simple', 'process_id' => null]);
    expect(fn () => DB::transaction(fn () => DB::table('risks')->insert($this->risk + $this->base)))
        ->toThrow(QueryException::class, 'risks_method_origin');
    DB::table('risks')->insert($this->risk + ['method' => 'process', 'process_id' => $this->base['process_id']]);
    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'La reversión perdería');
    $this->assertDatabaseCount('risks', 2);
});
