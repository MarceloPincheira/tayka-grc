<?php

use App\Diligence\Services\QuestionnaireAssistant;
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

it('vincula una medida probada desde otra empresa sin copiar pruebas ni cambiar el historial', function () {
    $context = measureContext();
    $context->measure['decision_ids'] = [$context->first];
    $runUrl = startMeasureTest($context);
    $this->post($runUrl, $context->execution)->assertValid()->assertRedirect();
    $id = DB::table('control_measures')->soleValue('id');
    $url = "/controles/medidas/$id/vincular";
    $target = "/controles?tab=cobertura&company_id=$context->south";
    $this->travelTo('2026-06-07 12:00');
    $option = ['id' => $id, 'name' => $context->measure['name'], 'owner' => 'Responsable de continuidad',
        'procedure' => $context->measure['procedure'], 'interval_days' => 30, 'first_due_on' => '2026-06-05'];
    $this->get($target)->assertInertia(fn (Page $page) => $page
        ->where('measures', [])->where('measureOptions', [$option]));
    $this->from($target)->post($url, ['decision_id' => $context->second])->assertValid()->assertRedirect($target);
    $this->get($target)->assertInertia(fn (Page $page) => $page
        ->has('measures', 1)->has('measures.0.applications', 1)
        ->where('measures.0.id', $id)->where('measures.0.editable', false)
        ->where('measures.0.applications.0.decision_id', $context->second)
        ->where('measures.0.applications.0.linked_on', '2026-06-07')
        ->where('measures.0.applications.0.next_due_on', '2026-06-07')
        ->where('measures.0.applications.0.runs', []));
    $this->get($target.'&date=2026-06-06')->assertInertia(fn (Page $page) => $page
        ->where('measures', [])->where('measureOptions', []));
    $this->get('/controles?date=2026-06-06')->assertInertia(fn (Page $page) => $page
        ->has('measures.0.applications', 1)->where('measures.0.applications.0.linked_on', null)
        ->where('measures.0.applications.0.decision_id', $context->first)->has('measures.0.applications.0.runs', 1));
    $this->postJson($runUrl, ['decision_id' => $context->second] + $context->execution)->assertInvalid('performed_on');
    $this->postJson($url, ['decision_id' => $context->second])->assertInvalid('decision_id');
    $this->assertDatabaseCount('control_measures', 1);
    $this->assertDatabaseCount('control_measure_decisions', 2);
    $this->assertDatabaseCount('control_measure_runs', 1);
    $event = DB::table('audit_events')->where('event', 'measure.linked')->sole();
    expect($event->user_id)->toBe($context->lead->id)
        ->and($event->object_id)->toBe((string) $id)
        ->and(json_decode($event->changes, true)['decision_id'])->toBe($context->second);
});

it('vincula una medida sin adelantar el vencimiento ni permitir reemplazos de aplicaciones', function () {
    $context = measureContext();
    $measure = ['decision_ids' => [$context->first]] + $context->measure;
    $this->post('/controles/medidas', $measure)->assertValid();
    $id = DB::table('control_measures')->soleValue('id');
    $this->post("/controles/medidas/$id/vincular", ['decision_id' => $context->third])->assertValid()->assertRedirect();
    $this->postJson("/controles/medidas/$id", $measure)->assertInvalid('decision_ids');
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('measures.0.applications', 2)
        ->where('measures.0.applications.1.next_due_on', '2026-06-05')
        ->where('measures.0.applications.1.linked_on', '2026-06-01'));
});

it('deniega el vínculo de una medida sin autorización o sin origen o destino vigente', function () {
    $context = measureContext();
    $this->post('/controles/medidas', ['decision_ids' => [$context->first]] + $context->measure)->assertValid();
    $id = DB::table('control_measures')->soleValue('id');
    $url = "/controles/medidas/$id/vincular";
    $body = ['decision_id' => $context->second];
    DB::table('privilege_requests')->insert(['action' => 'manage', 'resource' => 'control', 'company_id' => $context->south,
        'user_id' => $context->reader->id, 'requested_by' => $context->lead->id, 'reason' => 'Gestión local',
        'starts_at' => now(), 'status' => 'granted']);
    $this->actingAs($context->reader)->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('measureOptions', [])->where('measures', []));
    $this->postJson($url, $body)->assertForbidden();
    $this->actingAs($context->lead)->postJson('/controles/medidas/999999/vincular', $body)->assertNotFound();
    foreach ([$context->first, $context->excluded, 999999, 'invalido', null] as $invalid) {
        $this->postJson($url, ['decision_id' => $invalid])->assertInvalid('decision_id');
    }
    DB::table('control_scopes')->where('company_id', $context->south)->update(['period_until' => '2026-06-01']);
    $this->travelTo('2026-06-02 13:00');
    $this->postJson($url, $body)->assertInvalid('decision_id');
    DB::table('control_scopes')->where('company_id', $context->south)->update(['period_until' => '2026-12-31']);
    DB::table('control_scopes')->where('company_id', $context->north)->update(['period_until' => '2026-06-01']);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('measureOptions', []));
    $this->postJson($url, $body)->assertInvalid('decision_id');
    $this->assertDatabaseCount('control_measure_decisions', 1);
    $this->assertDatabaseMissing('audit_events', ['event' => 'measure.linked']);
});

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
    $companies = fn ($rows) => $rows->where('position_id', $position)->pluck('company_id')->all();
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

it('conecta una prueba fallida, sus causas, verificación independiente y reincidencia', function () {
    $c = measureContext();
    $url = startMeasureTest($c);
    $this->post($url, $c->execution)->assertValid();
    $run = DB::table('control_measure_runs')->soleValue('id');
    $this->actingAs($c->reviewer)->post("/controles/pruebas/$run/revisar", ['approved' => true, 'comment' => 'Resultado contrastado'])->assertValid();
    $data = ['name' => 'Corregir copia', 'position' => $c->position, 'due' => '2026-06-10'];
    $this->actingAs($c->reader)->postJson("/operaciones/corregir/$run", $data)->assertNotFound();
    $id = $this->actingAs($c->lead)->postJson("/operaciones/corregir/$run", $data)->assertOk()->json('id');
    $this->getJson("/operaciones/contexto/prueba/$run")->assertOk()
        ->assertJsonPath('failures.0.action_id', $id)->assertJsonPath('failures.0.steps.0', 'Cotejar registros');
    $support = ['version' => $c->execution['version_id'], 'reason' => 'Cotejo documentado'];
    $this->postJson("/operaciones/causa/$id", $support + ['method' => 'why', 'causes' => [['question' => '¿Por qué?', 'answer' => 'Retención insuficiente']]])->assertOk();
    $this->postJson("/operaciones/ejecutar/$id", $support)->assertOk();
    $check = $support + ['criterion' => 'Recuperación completa', 'effective' => true];
    $this->postJson("/operaciones/verificar/$id", $check)->assertForbidden();
    $this->postJson("/acciones/$id/avance", [
        'previous_owner_position_id' => $c->position, 'owner_position_id' => $c->position, 'progress' => 100,
        'due_on' => '2026-06-10', 'versions' => [$c->execution['version_id']],
    ])->assertJsonValidationErrors('progress');
    $this->actingAs($c->reviewer)->postJson("/operaciones/verificar/$id", $check)->assertOk();
    expect(DB::table('actions')->where('id', $id)->value('progress'))->toEqual(100);
    $this->postJson("/operaciones/verificar/$id", ['effective' => false] + $check)->assertOk();
    expect(DB::table('actions')->where('id', $id)->value('progress'))->toBeLessThan(100);
    $this->getJson("/operaciones/contexto/acciones/$id")->assertOk()
        ->assertJsonPath('failures.0.state', 'reopened')->assertJsonCount(4, 'failures.0.events');
    $this->postJson("/operaciones/leccion/$id", ['origin' => 'actions', 'cause' => 'Configuración', 'result' => 'Recurrencia', 'recommendation' => 'Validar frecuencia', 'action' => $id])->assertOk();
    $this->actingAs($c->reader)->getJson("/operaciones/contexto/acciones/$id")->assertNotFound();
    $this->actingAs($c->lead)->post($url, ['results' => ['pass', 'pass']] + $c->execution)->assertValid();
    $good = DB::table('control_measure_runs')->max('id');
    $this->actingAs($c->reviewer)->post("/controles/pruebas/$good/revisar", ['approved' => true, 'comment' => 'Prueba contrastada'])->assertValid();
    $this->postJson("/operaciones/corregir/$good", $data)->assertNotFound();
});

it('preserva servicio, reevaluación por sociedad y excepción al revisar su compensación', function () {
    $c = measureContext();
    startMeasureTest($c);
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de ejemplo']);
    $service = DB::table('supplier_services')->insertGetId(['company_id' => $c->north, 'service' => 'Copias', 'owner_position_id' => $c->position, 'supplier_id' => $supplier]);
    $this->getJson("/operaciones/contexto/impacto/$service?source=supplier_services")->assertOk()
        ->assertJsonPath("nodes.supplier_services:$service.name", 'Copias')
        ->assertJsonPath("nodes.supplier_services:$service.company_id", $c->north);
    $record = ['reason' => 'Disponibilidad', 'result' => 'Parcial', 'next' => '2026-06-30', 'version' => $c->execution['version_id']];
    $this->postJson("/operaciones/proveedor/$service", $record)->assertOk();
    DB::table('supplier_services')->where('id', $service)->update(['ends_on' => '2026-05-31']);
    $this->postJson("/operaciones/proveedor/$service", $record)->assertConflict();
    $risk = DB::table('risks')->insertGetId(['company_id' => $c->north, 'asset_id' => DB::table('assets')->insertGetId(['name' => 'Servidor', 'company_id' => $c->north]), 'name' => 'Continuidad', 'threat' => 'Corte', 'vulnerability' => 'Suministro', 'owner_position_id' => $c->position]);
    $decision = DB::table('risk_decisions')->insertGetId(['risk_id' => $risk, 'user_id' => $c->lead->id, 'conditions' => 'Alternativa', 'limits' => 'Pruebas', 'compensation' => 'Cotejo', 'status' => 'vigente', 'kind' => 'excepcion', 'review_on' => '2026-06-04', 'expires_on' => '2026-06-08']);
    $this->postJson("/operaciones/compensar/$decision", ['control' => $c->second])->assertNotFound();
    $this->postJson("/operaciones/compensar/$decision", ['control' => $c->first])->assertOk();
    $this->getJson("/operaciones/contexto/riesgos/$risk")->assertOk()->assertJsonPath('exceptions.0.review', true);
    $this->getJson("/operaciones/contexto/servicio/$service")->assertOk()->assertJsonPath('services.0.active', false)->assertJsonCount(1, 'services.0.events');
    DB::table('evidence_requests')->update(['period_from' => '2026-05-01']);
    $this->post("/controles/decisiones/$c->first/evaluaciones", [
        'implemented' => true, 'measure' => 'Supervisión', 'owner_position_id' => $c->position,
        'justification' => 'Comprobado', 'version_id' => $c->execution['version_id'],
        'current_level' => 3, 'target_level' => 4,
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->artisan('tayka:revisiones')->assertSuccessful();
    $this->artisan('tayka:revisiones')->assertSuccessful();
    expect(DB::table('notice_outbox')->where('key', 'like', 'operacion.excepcion.%')->where('user_id', $c->lead->id)->count())->toBe(1);
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $c->lead->id, 'url' => "/riesgos?id=$risk&excepcion=$decision"]);
    DB::table('document_versions')->where('id', $c->execution['version_id'])->update(['damaged_at' => now()]);
    $this->artisan('tayka:revisiones')->assertSuccessful();
    $this->artisan('tayka:revisiones')->assertSuccessful();
    expect(DB::table('notice_outbox')->where('key', 'like', 'operacion.excepcion.%')->where('user_id', $c->lead->id)->count())->toBe(2);
});

it('revalida la pregunta y sus fuentes sin responder al tercero', function () {
    $c = measureContext();
    startMeasureTest($c);
    $form = DB::table('diligence_questionnaires')->insertGetId(['company_id' => $c->north, 'title' => 'Evaluación', 'direction' => 'received', 'recipient' => 'Equipo', 'scope' => 'Plataforma', 'period_from' => '2026-01-01', 'period_until' => '2026-12-31', 'author_id' => $c->lead->id]);
    $id = DB::table('diligence_answers')->insertGetId(['questionnaire_id' => $form, 'code' => 'Q1', 'question' => '¿Hay prueba?', 'comparison' => 'new']);
    $service = app(QuestionnaireAssistant::class);
    $sources = [['type' => 'evidence', 'id' => $c->execution['version_id'], 'version' => 1, 'company_id' => $c->north, 'fragment' => 'Prueba', 'classification' => 'internal']];
    $service->propose($c->lead, $id, $sources, 'Revisar la prueba');
    expect(DB::table('diligence_answers')->where('id', $id)->value('answer'))->toBeNull();
    $this->getJson("/operaciones/contexto/pregunta/$id")->assertOk()->assertJsonCount(1, 'suggestions');
    $this->travel(16)->days();
    $this->getJson("/operaciones/contexto/pregunta/$id")->assertOk()->assertJsonCount(0, 'suggestions');
});

it('distingue el alcance parcial y los respaldos que vencieron al explorar el impacto', function () {
    $context = measureContext();
    startMeasureTest($context);
    $this->travelTo('2026-06-16 12:00');
    $request = DB::table('evidence_requests')->soleValue('id');
    $url = "/operaciones/contexto/impacto/$context->first?source=decision";
    $this->getJson($url)->assertOk()->assertJsonPath("nodes.evidence:$request.expired", '2026-06-15');
    DB::table('privilege_requests')->insert([
        'user_id' => $context->reader->id, 'requested_by' => $context->lead->id,
        'resource' => 'control', 'company_id' => $context->north, 'status' => 'granted',
        'action' => 'view', 'reason' => 'Consulta', 'starts_at' => now(),
    ]);
    $this->actingAs($context->reader)->get('/controles')->assertInertia(fn (Page $p) => $p
        ->where('partial', true)->has('companies', 1));
    $this->getJson($url)->assertOk()->assertJsonMissingPath("nodes.evidence:$request");
});
