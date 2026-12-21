<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

function measureContext(): stdClass
{
    $context = new stdClass;
    test()->travelTo('2026-06-01 12:00');
    $context->lead = User::factory()->create()->assignRole('oficial');
    $context->reviewer = User::factory()->create()->assignRole('oficial');
    $context->reader = User::factory()->create();
    $context->position = DB::table('positions')->insertGetId(['name' => 'Responsable de continuidad']);
    $context->north = DB::table('companies')->insertGetId(['name' => 'Norte', 'country' => 'CL']);
    $context->south = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'CL']);
    test()->actingAs($context->lead);
    foreach ([$context->north, $context->south] as $company) {
        test()->post('/controles/alcances', [
            'company_id' => $company, 'service' => 'Plataforma', 'processes' => 'Operaciones',
            'stakeholders' => 'Usuarios', 'needs' => 'Continuidad',
            'period_from' => '2026-05-01', 'period_until' => '2026-12-31',
        ])->assertValid()->assertRedirect();
    }
    foreach (['CT-1', 'CT-2'] as $code) {
        test()->post('/controles', ['code' => $code, 'name' => "Control $code", 'framework' => 'annex',
            'edition' => '2022', 'guidance' => 'Pruebas'])->assertValid()->assertRedirect();
        foreach (DB::table('control_scopes')->orderBy('id')->get() as $scope) {
            test()->post('/controles/decisiones', [
                'scope_id' => $scope->id, 'edition_id' => DB::table('control_editions')->max('id'),
                'applicable' => $code === 'CT-1' || $scope->company_id === $context->north,
                'owner_position_id' => $context->position, 'justification' => 'Alcance del servicio',
            ])->assertValid()->assertRedirect();
        }
    }
    [$context->first, $context->second, $context->third, $context->excluded] = DB::table('control_decisions')->orderBy('id')->pluck('id')->all();
    $context->measure = [
        'name' => 'Restauración de copias', 'procedure' => 'Probar la recuperación en un entorno aislado.',
        'steps' => ['Recuperar copia', 'Cotejar registros'], 'owner_position_id' => $context->position,
        'interval_days' => 30, 'first_due_on' => '2026-06-05', 'decision_ids' => [$context->first, $context->second, $context->third],
    ];

    return $context;
}

function startMeasureTest(stdClass $context): string
{
    Storage::fake('private');
    $t = test();
    $t->post('/controles/medidas', $context->measure)->assertValid()->assertRedirect();
    $id = DB::table('control_measures')->soleValue('id');
    $person = DB::table('people')->insertGetId(['name' => 'Responsable']);
    $context->reviewer->update(['person_id' => $person]);
    DB::table('assignments')->insert([
        'person_id' => $person, 'position_id' => $context->position, 'company_id' => $context->north, 'starts_at' => now(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Sistemas']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Operar']),
    ]);
    $t->post('/evidencias/solicitudes', [
        'decision_ids' => [$context->first], 'owner_position_id' => $context->position, 'title' => 'Acta de restauración',
        'period_from' => '2026-06-01', 'period_until' => '2026-06-01', 'due_on' => '2026-06-02', 'interval_days' => 0,
    ])->assertValid()->assertRedirect();
    $request = DB::table('evidence_requests')->soleValue('id');
    $t->actingAs($context->reviewer)->post("/evidencias/solicitudes/$request/presentar", [
        'file' => UploadedFile::fake()->createWithContent('acta.txt', 'Prueba de recuperación'),
        'valid_until' => '2026-06-15',
    ])->assertValid()->assertRedirect();
    $version = DB::table('document_versions')->soleValue('id');
    $t->actingAs($context->lead)->post("/evidencias/versiones/$version/revisar", ['approved' => true, 'comment' => 'Válida'])
        ->assertValid()->assertRedirect();
    $context->execution = ['performed_on' => '2026-06-01', 'decision_id' => $context->first, 'version_id' => $version,
        'results' => ['pass', 'fail'], 'notes' => 'Falta un registro'];

    return "/controles/medidas/$id/pruebas";
}

it('comparte una medida y limita los alcances visibles según concesiones y filtros', function () {
    $context = measureContext();
    $this->post('/controles/medidas', $context->measure)->assertValid()->assertRedirect();
    $this->get('/controles?tab=medidas')->assertInertia(fn (Page $p) => $p
        ->has('measures', 1)->where('measures.0.name', $context->measure['name'])
        ->where('measures.0.steps', $context->measure['steps'])->has('measures.0.applications', 3)
        ->where('measures.0.applications.0.next_due_on', '2026-06-05'));
    DB::table('privilege_requests')->insert(['action' => 'view', 'resource' => 'control', 'company_id' => $context->south,
        'user_id' => $context->reader->id, 'requested_by' => $context->lead->id, 'reason' => 'Consulta', 'starts_at' => now(), 'status' => 'granted']);
    $this->actingAs($context->reader)->get('/controles?tab=medidas')->assertInertia(fn (Page $p) => $p
        ->has('measures.0.applications', 1)->where('measures.0.applications.0.decision_id', $context->second)
        ->missing('measures.0.decision_ids'));
    $this->get("/controles?tab=medidas&company_id=$context->north")->assertInertia(fn (Page $p) => $p->has('measures', 0));
});

it('muestra las vacantes de medidas una vez por sociedad y solo durante el alcance', function () {
    $context = measureContext();
    $position = DB::table('positions')->insertGetId(['name' => 'Encargado de pruebas']);
    $this->post('/controles/medidas', ['owner_position_id' => $position] + $context->measure)->assertValid()->assertRedirect();
    $companies = fn ($rows) => collect($rows)->where('position_id', $position)->pluck('company_id')->all();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p
        ->where('vacancies', fn ($rows) => $companies($rows) === [$context->north, $context->south]));
    DB::table('assignments')->insert([
        'person_id' => DB::table('people')->insertGetId(['name' => 'Titular']),
        'position_id' => $position, 'company_id' => $context->north, 'starts_at' => now(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Sistemas']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisar']),
    ]);
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p
        ->where('vacancies', fn ($rows) => $companies($rows) === [$context->south]));
    $this->travelTo('2027-01-01 11:00');
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->has('vacancies', 0));
});

it('deniega altas sin autorización, fuera de período, con exclusiones o pasos vacíos', function () {
    $context = measureContext();
    $this->actingAs($context->reader)->post('/controles/medidas', $context->measure)->assertForbidden();
    $this->actingAs($context->lead);
    foreach ([$context->excluded, 99999] as $invalid) {
        $this->postJson('/controles/medidas', ['decision_ids' => [$context->first, $invalid]] + $context->measure)->assertInvalid('decision_ids');
    }
    $this->postJson('/controles/medidas', ['steps' => [' '], 'interval_days' => 0] + $context->measure)->assertInvalid(['steps.0', 'interval_days']);
    $this->travelTo('2027-01-01 11:00');
    $this->postJson('/controles/medidas', $context->measure)->assertInvalid('decision_ids');
    $this->assertDatabaseCount('control_measures', 0);
});

it('conserva el resultado técnico separado de su aprobación y del estado de controles y riesgos', function () {
    $context = measureContext();
    $url = startMeasureTest($context);
    $this->post($url, $context->execution)->assertValid()->assertRedirect();
    $run = DB::table('control_measure_runs')->soleValue('id');
    $review = "/controles/pruebas/$run/revisar";
    $decision = ['approved' => true, 'comment' => 'El registro identifica la diferencia'];
    $this->post($review, $decision)->assertForbidden();
    $this->get('/controles?tab=medidas')->assertInertia(fn (Page $p) => $p
        ->where('measures.0.applications.0.next_due_on', '2026-06-05')
        ->where('measures.0.applications.0.runs.0.approved', null));
    $this->actingAs($context->reader)->post($review, $decision)->assertForbidden();
    $this->actingAs($context->reviewer)->post($review, $decision)->assertValid()->assertRedirect();
    $this->post($review, $decision)->assertConflict();
    $this->get('/controles?tab=medidas')->assertInertia(fn (Page $p) => $p
        ->where('measures.0.applications.0.next_due_on', '2026-07-01')
        ->where('measures.0.applications.1.next_due_on', '2026-06-05')
        ->where('measures.0.applications.0.runs.0.approved', true)
        ->where('measures.0.applications.0.runs.0.results', ['pass', 'fail'])
        ->where('matrix.0.verified', false));
    $this->assertDatabaseCount('control_assessments', 0);
    $this->assertDatabaseCount('risk_assessments', 0);
    $this->assertDatabaseCount('control_support', 1);
    expect(DB::table('audit_events')->where('event', 'like', 'measure.%')->count())->toBe(3);
});

it('aísla la evidencia por decisión y fecha y comprueba cada paso', function () {
    $context = measureContext();
    $url = startMeasureTest($context);
    $this->actingAs($context->reader)->post($url, $context->execution)->assertForbidden();
    $this->actingAs($context->lead);
    foreach ([$context->second, $context->third] as $invalid) {
        $this->postJson($url, ['decision_id' => $invalid] + $context->execution)->assertInvalid('version_id');
    }
    $this->postJson($url, ['decision_id' => $context->excluded] + $context->execution)->assertInvalid('decision_id');
    $this->postJson($url, ['results' => ['pass']] + $context->execution)->assertInvalid('results');
    $this->postJson($url, ['results' => ['pass', 'invalid']] + $context->execution)->assertInvalid('results.1');
    foreach (['2026-06-02', '2026-04-30'] as $day) {
        $this->postJson($url, ['performed_on' => $day] + $context->execution)->assertInvalid('performed_on');
    }
    $this->travelTo('2026-06-16 11:00');
    $this->postJson($url, $context->execution)->assertInvalid('version_id');
    $this->assertDatabaseCount('control_measure_runs', 0);
});

it('preserva el rechazo, exige motivo y vuelve a validar la evidencia al aprobar otro intento', function () {
    $context = measureContext();
    $url = startMeasureTest($context);
    $this->post($url, $context->execution)->assertValid()->assertRedirect();
    $id = DB::table('control_measure_runs')->soleValue('id');
    $this->actingAs($context->reviewer)->postJson("/controles/pruebas/$id/revisar", ['approved' => false])->assertInvalid('comment');
    $this->post("/controles/pruebas/$id/revisar", ['approved' => false, 'comment' => 'Aclarar resultado'])->assertValid()->assertRedirect();
    $this->actingAs($context->lead)->post($url, $context->execution)->assertValid()->assertRedirect();
    $second = DB::table('control_measure_runs')->max('id');
    $this->travelTo('2026-06-16 11:00');
    $this->actingAs($context->reviewer)->postJson("/controles/pruebas/$second/revisar", ['approved' => true, 'comment' => 'Conforme'])->assertInvalid('version_id');
    $this->get('/controles?tab=medidas')->assertInertia(fn (Page $p) => $p
        ->where('measures.0.applications.0.next_due_on', '2026-06-05')
        ->has('measures.0.applications.0.runs', 2)
        ->where('measures.0.applications.0.runs.1.comment', 'Aclarar resultado'));
});

it('revalida permisos por empresa y oculta la referencia al archivo a quien solo ve el control', function () {
    $context = measureContext();
    $url = startMeasureTest($context);
    $this->postJson($url, ['author_id' => $context->reviewer->id] + $context->execution)->assertInvalid('author_id');
    $this->post($url, $context->execution)->assertValid()->assertRedirect();
    $id = DB::table('control_measure_runs')->soleValue('id');
    $review = "/controles/pruebas/$id/revisar";
    $body = ['approved' => '1', 'comment' => 'Conforme al informe'];
    DB::table('privilege_requests')->insert(['action' => 'manage', 'resource' => 'control', 'company_id' => $context->north,
        'user_id' => $context->reader->id, 'requested_by' => $context->lead->id, 'reason' => 'Revisión temporal',
        'starts_at' => now(), 'ends_at' => now()->addDay(), 'status' => 'granted']);
    $this->actingAs($context->reader)->get('/controles?tab=medidas')->assertInertia(fn (Page $p) => $p
        ->has('measures.0.applications', 2)->where('measures.0.applications.0.runs.0.version_id', null));
    $this->postJson($url, $context->execution)->assertInvalid('version_id');
    $this->postJson($review, $body)->assertInvalid('version_id');
    $this->travelTo('2026-06-02 13:00');
    $this->post($review, $body)->assertForbidden();
    $this->post($url, $context->execution)->assertForbidden();
    $this->assertDatabaseCount('control_measure_runs', 1);
    $this->assertDatabaseHas('control_measure_runs', ['id' => $id, 'approved' => null]);
});

it('al consultar el historial conserva la decisión de revisión conocida a esa fecha', function () {
    $context = measureContext();
    $url = startMeasureTest($context);
    $this->post($url, $context->execution)->assertValid()->assertRedirect();
    $id = DB::table('control_measure_runs')->soleValue('id');
    $this->travelTo('2026-06-02 12:00');
    $this->actingAs($context->reviewer)->post("/controles/pruebas/$id/revisar", [
        'approved' => '1', 'comment' => 'Revisión del día siguiente',
    ])->assertValid()->assertRedirect();
    $this->get('/controles?tab=medidas&date=2026-06-01')->assertInertia(fn (Page $p) => $p
        ->where('measures.0.applications.0.next_due_on', '2026-06-05')
        ->where('measures.0.applications.0.runs.0.approved', null)
        ->where('measures.0.applications.0.runs.0.reviewer', null)
        ->where('measures.0.applications.0.runs.0.comment', null)
        ->where('measures.0.applications.0.runs.0.can_review', false));
    $this->get('/controles?tab=medidas')->assertInertia(fn (Page $p) => $p
        ->where('measures.0.applications.0.next_due_on', '2026-07-01')
        ->where('measures.0.applications.0.runs.0.reviewer', $context->reviewer->name));
});

it('permite editar la medida íntegra antes de su primera prueba y luego la conserva', function () {
    $context = measureContext();
    $execution = startMeasureTest($context);
    $path = dirname($execution);
    $this->get('/controles?tab=medidas')->assertInertia(fn (Page $page) => $page->where('measures.0.editable', true));
    $this->get('/controles?tab=medidas&company_id='.$context->north)->assertInertia(fn (Page $page) => $page->where('measures.0.editable', false));
    $this->actingAs($context->reader)->post($path, $context->measure)->assertForbidden();
    $this->actingAs($context->lead)->post($path, ['decision_ids' => [$context->first]] + $context->measure)->assertInvalid('decision_ids');
    $this->post($path, ['name' => 'Restaurar respaldos'] + $context->measure)->assertValid()->assertRedirect();
    expect(DB::table('control_measures')->soleValue('name'))->toBe('Restaurar respaldos');
    $this->post($execution, $context->execution)->assertValid();
    $this->post($path, $context->measure)->assertInvalid('name');
    $this->get('/controles?tab=medidas')->assertInertia(fn (Page $page) => $page->where('measures.0.editable', false));
    expect(DB::table('audit_events')->where('event', 'measure.updated')->count())->toBe(1);
});
