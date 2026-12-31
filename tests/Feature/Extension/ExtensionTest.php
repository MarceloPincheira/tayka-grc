<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

function extensionProof(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('respaldo.txt', 'Registro del ejercicio simulado.');
}

function extensionGrant(User $actor, User $reader, string $resource, int $company, string $action = 'view', ?int $id = null): int
{
    return DB::table('privilege_requests')->insertGetId([
        'requested_by' => $actor->id, 'user_id' => $reader->id, 'company_id' => $company, 'resource' => $resource,
        'action' => $action, 'resource_id' => $id, 'status' => 'granted', 'reason' => 'Alcance de prueba', 'starts_at' => now(),
    ]);
}

beforeEach(function () {
    Storage::set('private', Storage::fake('extension_test'));
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->reader = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Fábrica lunar', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Sede solar', 'country' => 'PE']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Coordinación']);
    $this->base = ['company_id' => $this->company, 'owner_position_id' => $this->position, 'name' => 'Gestión de pedidos'];
    $this->process = DB::table('processes')->insertGetId(['company_id' => $this->company, 'name' => 'Ventas']);
    $this->service = DB::table('services')->insertGetId(['company_id' => $this->company, 'name' => 'Correo']);
    $this->supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de ejemplo']);
    foreach ([$this->company, $this->other] as $company) {
        DB::table('supplier_services')->insert(['company_id' => $company, 'owner_position_id' => $this->position, 'supplier_id' => $this->supplier, 'service' => 'Correo', 'criticality' => 'Alta']);
    }
    $this->extensionAction = DB::table('actions')->insertGetId($this->base + ['due_on' => today()->addDay()]);
    $this->bia = $this->base + ['process_id' => $this->process, 'impacts' => [['minutes' => 60, 'impact' => 'Retraso']],
        'maximum' => 120, 'rto' => 90, 'rpo' => 10, 'services' => [$this->service], 'suppliers' => [$this->supplier]];
    $this->plan = ['version' => 1, 'activation' => 'Falla de red', 'owner_position_id' => $this->position, 'resources' => 'Antena', 'temporary' => 'Turnos', 'recovery' => 'Conmutar', 'return_steps' => 'Verificar'];
    $step = ['step' => 'Alternar ruta', 'position_id' => $this->position, 'date' => today()->toDateString()];
    $this->change = $this->base + ['kind' => 'tecnológico', 'reason' => 'Actualizar', 'scope' => 'Operación', 'objective' => 'Eliminar cortes',
        'risks' => 'Pérdida de conexión', 'impacts' => 'Retraso', 'measures' => 'Respaldo', 'processes' => [$this->process],
        'execution' => [$step], 'rollback' => [$step], 'criteria' => 'Sin señal', 'required_approvals' => 1];
    $this->activity = $this->base + ['subjects' => 'Personal', 'categories' => ['Correo', 'Teléfono'],
        'purposes' => [['purpose' => 'Avisos', 'basis' => 'Contrato']],
        'parties' => [['supplier_id' => $this->supplier, 'role' => 'encargado', 'starts_on' => '2025-01-01', 'ends_on' => '2030-12-31']]];
});

it('rechaza consultas sin permiso y creaciones en otra empresa', function (string $path, string $resource, string $input) {
    extensionGrant($this->officer, $this->reader, $resource, $this->other, 'manage');
    $this->actingAs($this->reader)->post($path, $this->{$input})->assertForbidden();
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
})->with([['/continuidad', 'continuity', 'bia'], ['/cambios', 'changes', 'change'], ['/privacidad', 'privacy', 'activity']]);

it('preserva el BIA, planes versionados y resultados independientes frente a una revisión', function () {
    $this->post('/continuidad', $this->bia)->assertValid()->assertRedirect();
    $id = DB::table('business_analyses')->sole()->id;
    $this->post("/continuidad/$id/versiones", ['version' => 1, 'rto' => 121] + $this->bia)->assertInvalid('rto');
    $this->post("/continuidad/$id/planes", $this->plan)->assertValid()->assertRedirect();
    $plan = DB::table('recovery_plans')->sole()->id;
    $this->post("/continuidad/$id/planes", ['recovery' => 'Reponer'] + $this->plan)->assertValid()->assertRedirect();
    $this->post("/continuidad/$id/simulacros", ['plan_id' => $plan, 'scenario' => 'Caída', 'scheduled_on' => today()->toDateString()])->assertValid()->assertRedirect();
    $drill = DB::table('recovery_exercises')->sole()->id;
    $result = ['elapsed' => 60, 'loss' => 11, 'participants' => 'Equipo de redes', 'result' => 'Parcial', 'evidence' => extensionProof(), 'actions' => [$this->extensionAction]];
    $this->post("/continuidad/$id/simulacros/$drill", $result)->assertValid()->assertRedirect();
    $event = DB::table('system_events')->where(['event' => 'data.update', 'object_type' => 'recovery_exercises', 'object_id' => (string) $drill])->sole();
    expect(json_decode($event->details, true)['changes']['result'])->toBe(['redacted' => true])
        ->and($event->details)->not->toContain($result['result'], $result['participants']);
    $this->post("/continuidad/$id/simulacros/$drill", $result)->assertInvalid('exercise');
    $this->post("/continuidad/$id/versiones", ['version' => 1, 'rpo' => 15] + $this->bia)->assertValid()->assertRedirect();
    $this->get("/continuidad?id=$id")->assertInertia(fn (Page $p) => $p->has('detail.versions', 2)
        ->where('detail.versions.0.rpo', 15)->where('detail.versions.1.services.0.name', 'Correo')
        ->where('detail.versions.1.suppliers.0.criticality', 'Alta')->has('detail.plans', 2)
        ->where('detail.plans.1.recovery', 'Conmutar')->where('detail.plans.1.version', 1)
        ->where('detail.exercises.0.rto_met', true)->where('detail.exercises.0.rpo_met', false)
        ->where('detail.exercises.0.actions.0.id', $this->extensionAction));
    $this->assertDatabaseCount('incidents', 0);
    $grant = extensionGrant($this->officer, $this->reader, 'continuity', $this->company, 'view', $id);
    $url = "/continuidad/$id/simulacros/$drill/evidencia";
    $this->actingAs($this->reader)->get($url)->assertDownload();
    $this->get("/continuidad?id=$id")->assertInertia(fn (Page $p) => $p->has('detail.versions.1.services', 0)->has('detail.versions.1.suppliers', 0)->has('detail.exercises.0.actions', 0));
    DB::table('privilege_requests')->where('id', $grant)->update(['ends_at' => now()]);
    extensionGrant($this->officer, $this->reader, 'continuity', $this->other);
    $this->get($url)->assertForbidden();
    $this->get("/continuidad?id=$id")->assertForbidden();
});

it('planifica una campaña anual y conserva intentos y certificados con alcance individual', function () {
    $area = DB::table('areas')->insertGetId(['name' => 'Producción']);
    $function = DB::table('functions')->insertGetId(['name' => 'Operación']);
    $users = [];
    for ($i = 0; $i < 10; $i++) {
        $person = DB::table('people')->insertGetId(['name' => 'Participante '.$i]);
        $users[] = User::factory()->create(['person_id' => $person]);
        DB::table('assignments')->insert(['company_id' => $this->company, 'person_id' => $person, 'position_id' => $this->position,
            'area_id' => $area, 'function_id' => $function, 'starts_at' => now()->subYear()]);
    }
    $payload = $this->base + ['objective' => 'Prevenir pérdidas', 'starts_on' => today()->subDays(10)->toDateString(), 'due_on' => today()->subDay()->toDateString(),
        'material' => 'Guía para reportar', 'minimum_score' => 70, 'attendance_required' => true, 'areas' => [$area], 'positions' => [$this->position]];
    extensionGrant($this->officer, $this->reader, 'training', $this->other, 'manage');
    $this->actingAs($this->reader)->post('/capacitacion', $payload)->assertForbidden();
    $this->get('/capacitacion')->assertInertia(fn (Page $p) => $p->has('records', 0)->where('totals.invited', 0));
    $this->actingAs($this->officer)->post('/capacitacion', $payload)->assertValid()->assertRedirect();
    $id = DB::table('training_campaigns')->sole()->id;
    $this->assertDatabaseCount('training_assignments', 10);
    $this->assertDatabaseCount('notice_outbox', 10);
    $items = DB::table('training_assignments')->orderBy('person_id')->pluck('id');
    $url = "/capacitacion/$id/asignaciones";
    $this->actingAs($users[0])->post("$url/{$items[0]}/lectura", ['version' => 1])->assertValid()->assertRedirect();
    $this->get("/capacitacion?id=$id")->assertInertia(fn (Page $p) => $p->has('detail.assignments', 1)
        ->where('detail.assignments.0.passed_at', null)->where('detail.assignments.0.attended_at', null)->missing('totals'));
    $this->post("$url/{$items[0]}/intentos", ['score' => 100, 'evidence' => extensionProof()])->assertForbidden();
    $this->get("$url/{$items[0]}/certificado")->assertForbidden();
    $this->actingAs($this->officer);
    $evaluation = UploadedFile::fake()->createWithContent('resultado.pdf', "%PDF-1.4\nEvaluación de prueba");
    $this->post("$url/{$items[0]}/intentos", ['score' => 55, 'evidence' => $evaluation])->assertValid()->assertRedirect();
    foreach ($items as $i => $item) {
        if ($i < 8) {
            $this->post("$url/$item/asistencia", ['evidence' => extensionProof()])->assertValid()->assertRedirect();
        }
        if ($i < 6) {
            $this->post("$url/$item/intentos", ['score' => 80, 'evidence' => extensionProof()])->assertValid()->assertRedirect();
        }
    }
    $this->get("/capacitacion?id=$id")->assertInertia(fn (Page $p) => $p->where('totals.invited', 10)->where('totals.attended', 8)
        ->where('totals.passed', 6)->where('totals.pending', 4)->where('totals.overdue', 4)->has('detail.assignments.0.attempts', 2)
        ->where('detail.assignments.0.attempts.0.passed', false)->where('detail.assignments.0.attempts.1.passed', true)
        ->where('detail.assignments.0.attendance_format', 'TXT')->where('detail.assignments.8.attendance_format', null)
        ->where('detail.assignments.0.attempts.0.format', 'PDF')->where('detail.assignments.0.attempts.1.format', 'TXT')
        ->missing('detail.assignments.0.proof_id')->missing('detail.assignments.0.attempts.0.proof_id'));
    $attempt = DB::table('training_attempts')->where('assignment_id', $items[0])->orderBy('id')->first();
    $attendance = DB::table('training_assignments')->where('id', $items[0])->value('proof_id');
    $this->actingAs($users[0])->get("/capacitacion?id=$id")->assertInertia(fn (Page $p) => $p->has('detail.assignments', 1)
        ->where('detail.assignments.0.attendance_format', 'TXT')->where('detail.assignments.0.attempts.0.format', 'PDF'));
    $this->get("$url/{$items[0]}/asistencia")->assertDownload("asistencia-$attendance.txt");
    $this->get("$url/{$items[0]}/intentos/{$attempt->id}")->assertDownload("evaluacion-{$attempt->proof_id}.pdf");
    $this->get("$url/{$items[1]}/intentos/{$attempt->id}")->assertForbidden();
    $this->actingAs($users[0])->get("$url/{$items[0]}/certificado")->assertDownload()->assertSee('Participante 0')->assertSee('Fábrica lunar')->assertSee('Gestión de pedidos');
    $this->get("$url/{$items[1]}/certificado")->assertForbidden();
    $this->get("$url/{$items[1]}/asistencia")->assertForbidden();
    $this->actingAs($this->reader)->get('/capacitacion')->assertInertia(fn (Page $p) => $p->where('totals.invited', 0));
});

it('protege análisis, votos por versión y empresa, evidencia de ejecución, reversión y cierre', function () {
    $foreign = DB::table('assets')->insertGetId(['company_id' => $this->other, 'name' => 'Elemento reservado']);
    $this->post('/cambios', $this->change + ['assets' => [$foreign]])->assertForbidden();
    $this->post('/cambios', $this->change)->assertValid()->assertRedirect();
    $id = DB::table('change_requests')->sole()->id;
    $url = "/cambios/$id";
    $vote = ['version' => 1, 'decision' => 'aprobar', 'reason' => 'Viable'];
    $perform = ['version' => 1, 'kind' => 'ejecución', 'step' => 1, 'result' => 'Se interrumpió la conexión', 'evidence' => extensionProof()];
    $this->post("$url/pasos", $perform)->assertInvalid('version');
    $this->post("$url/decisiones", $vote)->assertValid()->assertRedirect();
    $this->post("$url/versiones", ['version' => 1, 'scope' => 'Ampliado', 'required_approvals' => 2] + $this->change)->assertValid()->assertRedirect();
    $perform['version'] = $vote['version'] = 2;
    $this->post("$url/pasos", $perform)->assertInvalid('version');
    $this->post("$url/decisiones", $vote)->assertValid()->assertRedirect();
    $this->post("$url/decisiones", $vote)->assertInvalid('decision');
    $this->post("$url/pasos", $perform)->assertInvalid('version');
    extensionGrant($this->officer, $this->reader, 'changes', $this->other, 'manage');
    $this->actingAs($this->reader)->post("$url/decisiones", $vote)->assertForbidden();
    extensionGrant($this->officer, $this->reader, 'changes', $this->company, 'approve', $id);
    $this->post("$url/decisiones", $vote)->assertValid()->assertRedirect();
    $this->post("$url/pasos", $perform)->assertForbidden();
    $this->actingAs($this->officer)->post("$url/pasos", ['evidence' => null] + $perform)->assertInvalid('evidence');
    $this->post("$url/pasos", $perform)->assertValid()->assertRedirect();
    $this->post("$url/pasos", ['kind' => 'reversión', 'reason' => 'Sin señal', 'result' => 'Restaurado', 'evidence' => extensionProof()] + $perform)->assertValid()->assertRedirect();
    $this->post("$url/cierre", ['version' => 2])->assertInvalid('review');
    $this->post("$url/revision", ['version' => 2, 'comparison' => 'Objetivo no alcanzado', 'deviations' => 'Sin red', 'conclusion' => 'Repetir', 'actions' => [$this->extensionAction]])->assertValid()->assertRedirect();
    $this->post("$url/cierre", ['version' => 2])->assertValid()->assertRedirect();
    $this->get("/cambios?id=$id")->assertInertia(fn (Page $p) => $p->where('detail.status', 'cerrado')->has('detail.versions', 2)
        ->has('detail.versions.1.decisions', 1)->has('detail.versions.0.steps', 2)->where('detail.versions.0.steps.1.reason', 'Sin señal')
        ->where('detail.versions.0.review.actions.0.id', $this->extensionAction));
    $this->post("$url/versiones", ['version' => 2] + $this->change)->assertInvalid('version');
});

it('separa finalidad, destinatario y evaluación por empresa y versión de tratamiento', function () {
    $this->post('/privacidad', $this->activity)->assertValid()->assertRedirect();
    $id = DB::table('processing_activities')->sole()->id;
    $this->post('/privacidad', ['company_id' => $this->other, 'purposes' => [['purpose' => 'Control', 'basis' => 'Contrato']]] + $this->activity)->assertValid()->assertRedirect();
    $this->post("/privacidad/$id/evaluaciones", $assessment = ['version' => 1, 'risks' => 'Suplantación', 'measures' => 'Restringir', 'owner_position_id' => $this->position,
        'residual' => 'Bajo', 'decision' => 'aceptar', 'reason' => 'Medidas verificadas'])->assertValid()->assertRedirect();
    $this->post("/privacidad/$id/versiones", ['version' => 1, 'purposes' => [['purpose' => 'Seguimiento', 'basis' => 'Consentimiento']]] + $this->activity)->assertValid()->assertRedirect();
    $this->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p->has('detail.versions.0.assessments', 0)->has('detail.versions.1.assessments', 1)
        ->where('detail.versions.1.purposes.0.purpose', 'Avisos')->where('detail.versions.1.parties.0.id', $this->supplier));
    extensionGrant($this->officer, $this->reader, 'inventory', $this->company);
    $this->actingAs($this->reader)->get("/privacidad?id=$id")->assertForbidden();
    extensionGrant($this->officer, $this->reader, 'privacy', $this->company);
    $this->get('/privacidad')->assertInertia(fn (Page $p) => $p->has('records', 1));
    $this->post("/privacidad/$id/evaluaciones", ['version' => 2] + $assessment)->assertForbidden();
});

it('restringe solicitudes, conserva entrega y vencimiento, y exige respaldo para la disposición', function () {
    $this->post('/privacidad', $this->activity)->assertValid()->assertRedirect();
    $id = DB::table('processing_activities')->sole()->id;
    $url = "/privacidad/$id";
    $created = $this->from("/privacidad?page=3&id=$id")->post("$url/derechos", ['reference' => 'REF-0007', 'right' => 'Acceso', 'received_on' => '2024-01-15', 'due_on' => '2024-02-15', 'owner_position_id' => $this->position, 'activities' => [$id]])->assertValid()->assertRedirect();
    $case = DB::table('subject_requests')->sole()->id;
    $created->assertRedirect("/privacidad?page=3&id=$id&case=$case");
    $this->get("/privacidad?id=$id&case=$case")->assertInertia(fn (Page $p) => $p
        ->where('detail.requests.0.overdue', true)->where('detail.selectedCase', $case));
    $this->from("/privacidad?id=$id")->post("$url/derechos/$case", ['resolution' => 'Conceder acceso', 'reason' => 'Verificación completa', 'delivered_on' => '2024-02-17', 'evidence' => extensionProof()])->assertValid()->assertRedirect("/privacidad?id=$id&case=$case");
    $this->get("$url/derechos/$case/evidencia")->assertDownload();
    $this->post("$url/conservacion", ['version' => 1, 'category' => 'Correo', 'starts_on' => '2020-01-01', 'due_on' => '2021-01-01', 'disposition' => 'Eliminar'])->assertValid()->assertRedirect();
    $rule = DB::table('retention_rules')->sole()->id;
    $this->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p->where('detail.retentions.0.pending', true));
    $decision = ['decision' => 'realizar', 'reason' => 'Depuración'];
    $this->post("$url/conservacion/$rule", $decision)->assertInvalid('evidence');
    $this->post("$url/conservacion/$rule", ['evidence' => extensionProof(), 'decision' => 'ampliar', 'due_on' => today()->addDay()->toDateString(), 'reason' => 'Auditoría'])->assertValid()->assertRedirect();
    $this->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p->where('detail.retentions.0.pending', false)->has('detail.retentions.0.decisions', 1));
    extensionGrant($this->officer, $this->reader, 'privacy', $this->company);
    $this->actingAs($this->reader)->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p->missing('detail.requests'))->assertDontSee('REF-0007');
    $this->get("/privacidad?id=$id&case=$case")->assertForbidden();
    $this->get("$url/derechos/$case/evidencia")->assertForbidden();
    expect(DB::table('audit_events')->pluck('changes')->implode(' '))->not->toContain('REF-0007');
});

it('enlaza varios tratamientos al incidente original sin duplicarlo ni exponer sus documentos', function () {
    $this->post('/privacidad', $this->activity)->assertValid()->assertRedirect();
    $this->post('/privacidad', ['name' => 'Otro tratamiento'] + $this->activity)->assertValid()->assertRedirect();
    [$id,$second] = DB::table('processing_activities')->orderBy('id')->pluck('id');
    $incident = DB::table('incidents')->insertGetId(['company_id' => $this->company, 'service_id' => $this->service, 'name' => 'Incidente simulado', 'occurred_at' => now(), 'severity' => 'alta', 'measures' => 'Aislar', 'versions' => '[]']);
    $this->post("/privacidad/$id/incidentes", ['incident_id' => $incident, 'activities' => [$id, $second], 'categories' => ['Correo'], 'impact' => 'Divulgación', 'measures' => 'Bloqueo', 'notification' => 'notificar', 'reason' => 'Riesgo elevado', 'evidence' => extensionProof()])->assertValid()->assertRedirect();
    $this->assertDatabaseCount('incidents', 1);
    $record = DB::table('privacy_incidents')->sole()->id;
    $this->get("/privacidad?id=$second")->assertInertia(fn (Page $p) => $p->where('detail.incidents.0.incident_id', $incident));
    $this->get("/privacidad/$id/incidentes/$record/evidencia")->assertDownload();
    extensionGrant($this->officer, $this->reader, 'incidents', $this->company);
    $this->actingAs($this->reader)->get("/privacidad/$id/incidentes/$record/evidencia")->assertForbidden();
});

it('tramita el permiso por el flujo de accesos y lo vuelve a comprobar al revocarlo', function (string $resource, string $path, string $action) {
    $this->actingAs($this->reader)->get($path)->assertForbidden();
    $payload = ['resource' => 'permission', 'user_id' => $this->reader->id, 'company_id' => $this->company, 'reason' => 'Revisión de prueba',
        'action' => 'grant', 'scope_kind' => 'E', 'starts_at' => now()->subMinute()->toDateTimeString(), 'indefinite' => true];
    $this->actingAs($this->officer)->post('/accesos', $payload + ['permission_code' => "$resource.view"])->assertValid()->assertRedirect();
    $grant = DB::table('privilege_requests')->sole()->id;
    $this->actingAs($this->reader)->get($path)->assertForbidden();
    $this->actingAs($this->officer)->post("/accesos/$grant/aprobar")->assertValid()->assertRedirect();
    $key = $resource === 'training' ? 'training.material' : "$resource.$action";
    if ($action !== 'view') {
        $this->post('/accesos', $payload + ['permission_code' => $key])->assertValid()->assertRedirect();
        $next = DB::table('privilege_requests')->where('permission_code', $key)->sole()->id;
        $this->post("/accesos/$next/aprobar")->assertValid()->assertRedirect();
    }
    $this->actingAs($this->reader)->get($path)->assertOk();
    expect($this->reader->allows($action, $resource, null, $this->company, $key))->toBeTrue()
        ->and($this->reader->allows($action, $resource, null, $this->other, $key))->toBeFalse();
    $this->actingAs($this->officer)->post("/accesos/$grant/revocar", ['reason' => 'Trabajo terminado'])->assertValid()->assertRedirect();
    $this->actingAs($this->reader)->get($path)->assertForbidden();
    expect($this->reader->allows($action, $resource, null, $this->company, $key))->toBeFalse();
})->with([['continuity', '/continuidad', 'view'], ['changes', '/cambios', 'approve'], ['training', '/capacitacion', 'manage'], ['privacy', '/privacidad', 'view']]);

it('separa el anexo del plan del proveedor compartido y evita una revisión incompleta desde inventario parcial', function () {
    $this->post('/continuidad', $this->bia)->assertValid()->assertRedirect();
    $id = DB::table('business_analyses')->sole()->id;
    $this->post("/continuidad/$id/planes", $this->plan + ['evidence' => extensionProof()])->assertValid()->assertRedirect();
    $plan = DB::table('recovery_plans')->sole()->id;
    $url = "/continuidad/$id/planes/$plan/anexo";
    $this->get($url)->assertDownload();
    extensionGrant($this->officer, $this->reader, 'continuity', $this->other, 'manage');
    extensionGrant($this->officer, $this->reader, 'inventory', $this->other);
    $this->actingAs($this->reader)->get($url)->assertForbidden();
    $this->get("/continuidad?id=$id")->assertForbidden();
    extensionGrant($this->officer, $this->reader, 'continuity', $this->company, 'manage', $id);
    $grant = extensionGrant($this->officer, $this->reader, 'inventory', $this->company, 'view', $this->process);
    DB::table('privilege_requests')->where('id', $grant)->update(['inventory_type' => 'processes']);
    $this->post("/continuidad/$id/versiones", ['version' => 1, 'services' => [], 'suppliers' => []] + $this->bia)->assertForbidden();
    $this->assertDatabaseCount('business_revisions', 1);
});

it('asocia la evaluación y lectura con la versión vista y retira la descarga al cesar el vínculo laboral', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Persona de pruebas']);
    $user = User::factory()->create(['person_id' => $person]);
    DB::table('assignments')->insert(['person_id' => $person, 'company_id' => $this->company, 'position_id' => $this->position, 'starts_at' => now()->subDay(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Centro']), 'function_id' => DB::table('functions')->insertGetId(['name' => 'Programar'])]);
    $this->post('/capacitacion', $this->base + ['starts_on' => '2024-02-01', 'due_on' => '2024-03-01', 'objective' => 'Repasar', 'material' => 'Manual inicial', 'attendance_required' => false, 'minimum_score' => 80])->assertValid()->assertRedirect();
    $id = DB::table('training_campaigns')->sole()->id;
    $item = DB::table('training_assignments')->sole()->id;
    $url = "/capacitacion/$id/asignaciones/$item";
    $this->post("$url/intentos", ['version' => 1, 'score' => 79, 'evidence' => extensionProof()])->assertValid()->assertRedirect();
    $this->post("/capacitacion/$id/material", ['version' => 1, 'material' => 'Manual revisado'])->assertValid()->assertRedirect();
    $this->post("$url/intentos", ['version' => 1, 'score' => 99, 'evidence' => extensionProof()])->assertInvalid('version');
    $this->actingAs($user)->post("$url/lectura", ['version' => 1])->assertInvalid('version');
    $this->get("$url/certificado")->assertForbidden();
    $this->actingAs($this->officer)->post("$url/intentos", ['version' => 2, 'score' => 80, 'evidence' => extensionProof()])->assertValid()->assertRedirect();
    $this->get('/capacitacion?year=2023')->assertInertia(fn (Page $p) => $p->has('records', 0)->where('totals.invited', 0));
    $this->get("/capacitacion?year=2024&id=$id")->assertInertia(fn (Page $p) => $p->where('totals.passed', 1)
        ->where('detail.assignments.0.attempts.0.material_version', 1)->where('detail.assignments.0.attempts.1.material_version', 2));
    $this->actingAs($user)->get("$url/certificado")->assertDownload();
    DB::table('assignments')->where('person_id', $person)->update(['ends_at' => now()]);
    $this->get("$url/certificado")->assertForbidden();
    $this->get('/capacitacion')->assertForbidden();
});

it('mantiene dos autorizaciones de empresa independientes y rechaza el cierre con evidencia dañada', function () {
    $this->post('/cambios', $this->change)->assertValid()->assertRedirect();
    $id = DB::table('change_requests')->sole()->id;
    $process = DB::table('processes')->insertGetId(['company_id' => $this->other, 'name' => 'Producción']);
    $this->post('/cambios', ['company_id' => $this->other, 'processes' => [$process]] + $this->change)->assertValid()->assertRedirect();
    $other = DB::table('change_requests')->where('company_id', $this->other)->sole()->id;
    $this->post("/cambios/$id/decisiones", ['version' => 1, 'decision' => 'aprobar', 'reason' => 'Respaldo confirmado'])->assertValid()->assertRedirect();
    $step = ['version' => 1, 'kind' => 'ejecución', 'step' => 1, 'result' => 'Correcto', 'evidence' => extensionProof()];
    $this->post("/cambios/$other/pasos", $step)->assertInvalid('version');
    $this->post("/cambios/$id/pasos", ['step' => 2] + $step)->assertInvalid('step');
    $this->post("/cambios/$id/pasos", $step)->assertValid()->assertRedirect();
    $event = DB::table('change_events')->where('kind', 'ejecución')->sole()->id;
    $this->get("/cambios/$id/pasos/$event/evidencia")->assertDownload();
    $this->get("/cambios/$other/pasos/$event/evidencia")->assertForbidden();
    $this->post("/cambios/$id/revision", ['version' => 1, 'comparison' => 'Conforme', 'deviations' => 'Ninguna', 'conclusion' => 'Aceptar'])->assertValid()->assertRedirect();
    DB::table('extension_proofs')->update(['sha256' => str_repeat('0', 64)]);
    $this->get("/cambios/$id/pasos/$event/evidencia")->assertStatus(409);
    $this->post("/cambios/$id/cierre", ['version' => 1])->assertInvalid('evidence');
    $this->assertDatabaseHas('change_requests', ['id' => $id, 'status' => 'revisado']);
});

it('revalida todos los tratamientos del expediente al consultar, responder y descargar', function () {
    $this->post('/privacidad', $this->activity)->assertValid()->assertRedirect();
    $this->post('/privacidad', ['name' => 'Otra finalidad'] + $this->activity)->assertValid()->assertRedirect();
    [$id,$other] = DB::table('processing_activities')->orderBy('id')->pluck('id');
    $url = "/privacidad/$id/derechos";
    $this->post($url, ['reference' => 'INT-113', 'right' => 'Rectificación', 'received_on' => '2025-01-01', 'due_on' => '2025-01-30', 'owner_position_id' => $this->position, 'activities' => [$id, $other]])->assertValid()->assertRedirect();
    $item = DB::table('subject_requests')->sole()->id;
    $reply = ['resolution' => 'Rectificación registrada', 'reason' => 'Solicitud procedente', 'delivered_on' => '2025-01-24', 'evidence' => extensionProof()];
    extensionGrant($this->officer, $this->reader, 'privacy_cases', $this->company, 'manage', $id);
    $this->actingAs($this->reader)->get("/privacidad?id=$id")->assertForbidden();
    extensionGrant($this->officer, $this->reader, 'privacy', $this->company);
    $this->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p->has('detail.requests', 0))->assertDontSee('INT-113');
    $this->post("$url/$item", $reply)->assertForbidden();
    $grant = extensionGrant($this->officer, $this->reader, 'privacy_cases', $this->company, 'manage', $other);
    $this->post("$url/$item", $reply)->assertValid()->assertRedirect();
    $this->get("$url/$item/evidencia")->assertDownload();
    DB::table('privilege_requests')->where('id', $grant)->update(['status' => 'revoked']);
    $this->get("$url/$item/evidencia")->assertForbidden();
});

it('solo admite la disposición vencida documentada y mantiene la trazabilidad de una extensión', function () {
    $this->post('/privacidad', $this->activity)->assertValid()->assertRedirect();
    $id = DB::table('processing_activities')->sole()->id;
    $url = "/privacidad/$id/conservacion";
    $payload = ['version' => 1, 'category' => 'Correo', 'starts_on' => '2025-01-01', 'due_on' => '2025-01-02', 'disposition' => 'Eliminar'];
    $this->post($url, ['category' => 'Desconocida'] + $payload)->assertInvalid('category');
    $this->post($url, $payload)->assertValid()->assertRedirect();
    $rule = DB::table('retention_rules')->sole()->id;
    $decision = ['decision' => 'ampliar', 'reason' => 'Verificación en curso', 'evidence' => extensionProof()];
    $this->post("$url/$rule", $decision)->assertInvalid('due_on');
    $this->post("$url/$rule", ['due_on' => today()->addDay()->toDateString()] + $decision)->assertValid()->assertRedirect();
    $this->post("$url/$rule", ['decision' => 'realizar'] + $decision)->assertInvalid('decision');
    $this->travel(2)->days();
    $this->post("$url/$rule", ['decision' => 'realizar'] + $decision)->assertValid()->assertRedirect();
    $this->post("$url/$rule", ['decision' => 'realizar'] + $decision)->assertInvalid('decision');
    $this->assertDatabaseCount('retention_decisions', 2);
    $last = DB::table('retention_decisions')->max('id');
    $this->get("$url/$last/evidencia")->assertDownload();
    $this->actingAs($this->reader)->get("$url/$last/evidencia")->assertForbidden();
});

it('descarta remitentes y autores aportados por el cliente', function () {
    $this->post('/continuidad', $this->bia + ['actor_id' => $this->reader->id])->assertInvalid('actor_id');
    $this->post('/cambios', $this->change + ['author_id' => $this->reader->id])->assertInvalid('author_id');
    $this->post('/privacidad', $this->activity + ['user_id' => $this->reader->id])->assertInvalid('user_id');
    $this->assertDatabaseCount('processing_activities', 0);
});

it('custodia el anexo cifrado fuera de la base y rechaza la sustitución del objeto privado', function () {
    $this->post('/continuidad', $this->bia)->assertValid();
    $id = DB::table('business_analyses')->sole()->id;
    $this->post("/continuidad/$id/planes", $this->plan + ['evidence' => extensionProof()])->assertValid();
    $plan = DB::table('recovery_plans')->sole()->id;
    $disk = Storage::disk('private');
    expect($disk->allFiles('extension'))->toHaveCount(1);
    $proof = DB::table('extension_proofs')->sole();
    expect($proof->author_id)->toBe($this->officer->id)
        ->and($disk->get($proof->object_key))->not->toContain('Registro del ejercicio')
        ->and(property_exists($proof, 'content'))->toBeFalse();
    $this->get("/continuidad/$id/planes/$plan/anexo")->assertContent('Registro del ejercicio simulado.');
    $disk->put($proof->object_key, 'Objeto sustituido');
    $this->get("/continuidad/$id/planes/$plan/anexo")->assertStatus(409);
    $this->assertDatabaseHas('audit_events', ['event' => 'extension.damaged', 'result' => 'denied']);
});

it('conserva los cargos del autor al momento de cada decisión y excluye cargos de otra empresa', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Persona de control']);
    $this->officer->update(['person_id' => $person]);
    $area = DB::table('areas')->insertGetId(['name' => 'Producción']);
    $function = DB::table('functions')->insertGetId(['name' => 'Planificación']);
    foreach ([$this->company => $this->position, $this->other => DB::table('positions')->insertGetId(['name' => 'Otra función'])] as $company => $position) {
        DB::table('assignments')->insert(['person_id' => $person, 'company_id' => $company, 'position_id' => $position, 'area_id' => $area, 'function_id' => $function, 'starts_at' => now()->subDay()]);
    }
    $this->post('/cambios', $this->change)->assertValid()->assertRedirect();
    $id = DB::table('change_requests')->sole()->id;
    $this->post("/cambios/$id/decisiones", ['version' => 1, 'decision' => 'rechazar', 'reason' => 'Falta revisión'])->assertValid();
    DB::table('assignments')->where('person_id', $person)->update(['ends_at' => now()]);
    $event = DB::table('audit_events')->where('event', 'changes.decision')->sole();
    expect(json_decode($event->changes, true))->toMatchArray(['positions' => [['id' => $this->position, 'name' => 'Coordinación']]]);
});

it('conserva la página del listado al revisar el mismo registro', function (string $path, string $input, string $table) {
    $this->post($path, $this->{$input})->assertValid();
    $id = DB::table($table)->sole()->id;
    $this->from("$path?page=4&id=$id&extra=descartar")->post("$path/$id/versiones", ['version' => 1] + $this->{$input})
        ->assertValid()->assertRedirect("$path?page=4&id=$id");
})->with([
    ['/continuidad', 'bia', 'business_analyses'],
    ['/cambios', 'change', 'change_requests'],
    ['/privacidad', 'activity', 'processing_activities'],
]);

it('descarta el contexto de otra ficha, ruta, origen o página inválida', function (string $source) {
    $this->post('/continuidad', $this->bia)->assertValid();
    $id = DB::table('business_analyses')->sole()->id;
    $this->from(str_replace('{id}', (string) $id, $source))->post("/continuidad/$id/planes", $this->plan)
        ->assertValid()->assertRedirect("/continuidad?id=$id");
})->with([
    '/continuidad?id=999999&page=4', '/cambios?id={id}&page=4', 'https://otro.invalid/continuidad?id={id}&page=4',
    '/continuidad?id={id}&page=1000001', '/continuidad?id={id}&page[]=4',
]);

it('RBAC separa planes, simulacros, análisis y descargas por registro y empresa', function () {
    $this->post('/continuidad', $this->bia)->assertValid()->assertRedirect();
    $id = DB::table('business_analyses')->sole()->id;
    foreach (['continuity.view', 'continuity.plan'] as $key) {
        rbacGrant($this->reader, $key, $this->company, $id);
    }
    $this->actingAs($this->reader)->get("/continuidad?id=$id")->assertInertia(fn (Page $p) => $p
        ->where('abilities.plan', true)->where('abilities.schedule', false)->where('manage', false)->has('companies', 0));
    $this->post("/continuidad/$id/planes", $this->plan + ['evidence' => extensionProof()])->assertValid()->assertRedirect();
    $plan = DB::table('recovery_plans')->sole()->id;
    $this->post("/continuidad/$id/simulacros", ['plan_id' => $plan, 'scenario' => 'Corte', 'scheduled_on' => today()->toDateString()])->assertForbidden();
    $url = "/continuidad/$id/planes/$plan/anexo";
    $this->get($url)->assertForbidden();
    rbacGrant($this->reader, 'continuity.file', $this->company, $id);
    $this->get($url)->assertDownload();
    $this->travel(1)->day();
    $this->get($url)->assertForbidden();
});

it('RBAC limita la ejecución del cambio al registro autorizado y separa votos, respaldo y revisión', function () {
    $this->post('/cambios', $this->change)->assertValid();
    $id = DB::table('change_requests')->sole()->id;
    $url = "/cambios/$id";
    $vote = ['version' => 1, 'decision' => 'aprobar', 'reason' => 'Aprobación del alcance'];
    $this->post("$url/decisiones", $vote)->assertValid();
    foreach (['changes.view', 'changes.execute'] as $key) {
        rbacGrant($this->reader, $key, $this->company, $id);
    }
    $this->actingAs($this->reader)->get("/cambios?id=$id")->assertInertia(fn (Page $p) => $p
        ->where('detail.approve', false)->where('abilities.execute', true)->where('abilities.review', false));
    $this->post("$url/decisiones", $vote)->assertForbidden();
    $this->post("$url/pasos", ['version' => 1, 'kind' => 'ejecución', 'step' => 1, 'result' => 'Según el plan', 'evidence' => extensionProof()])->assertValid()->assertRedirect();
    $step = DB::table('change_events')->where('kind', 'ejecución')->sole()->id;
    $this->get("$url/pasos/$step/evidencia")->assertForbidden();
    $this->post("$url/cierre", ['version' => 1])->assertForbidden();
});

it('RBAC permite registrar conservación sin revelar expedientes y exige permisos sobre todos los tratamientos', function () {
    $this->post('/privacidad', $this->activity)->assertValid();
    $this->post('/privacidad', ['name' => 'Otro tratamiento'] + $this->activity)->assertValid();
    [$id, $other] = DB::table('processing_activities')->orderBy('id')->pluck('id');
    $url = "/privacidad/$id";
    $this->post("$url/derechos", ['reference' => 'REF-100', 'right' => 'Acceso', 'received_on' => '2024-01-15',
        'due_on' => '2024-02-15', 'owner_position_id' => $this->position, 'activities' => [$id, $other]])->assertValid();
    $case = DB::table('subject_requests')->sole()->id;
    rbacGrant($this->reader, 'privacy.view', $this->company);
    rbacGrant($this->reader, 'privacy.retain', $this->company, $id);
    $this->actingAs($this->reader)->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p
        ->missing('detail.requests')->where('abilities.retain', true)->where('abilities.dispose', false));
    $this->post("$url/conservacion", ['version' => 1, 'category' => 'Correo', 'starts_on' => '2020-01-01',
        'due_on' => '2021-01-01', 'disposition' => 'Eliminar'])->assertValid()->assertRedirect();
    rbacGrant($this->reader, 'privacy_cases.view', $this->company, $id);
    rbacGrant($this->reader, 'privacy_cases.respond', $this->company, $id);
    $reply = ['resolution' => 'Entregar copia', 'reason' => 'Revisión completa', 'delivered_on' => '2024-02-17', 'evidence' => extensionProof()];
    $this->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p->has('detail.requests', 0))->assertDontSee('REF-100');
    $this->post("$url/derechos/$case", $reply)->assertForbidden();
    rbacGrant($this->reader, 'privacy_cases.view', $this->company, $other);
    $this->get("/privacidad?id=$id")->assertInertia(fn (Page $p) => $p->where('detail.requests.0.respond', false));
    rbacGrant($this->reader, 'privacy_cases.respond', $this->company, $other);
    $this->post("$url/derechos/$case", $reply)->assertValid()->assertRedirect();
    $this->get("$url/derechos/$case/evidencia")->assertForbidden();
    rbacGrant($this->reader, 'privacy_cases.file', $this->company);
    $this->get("$url/derechos/$case/evidencia")->assertForbidden();
    rbacGrant($this->reader, 'privacy_cases.view', $this->company);
    $this->get("$url/derechos/$case/evidencia")->assertDownload();
});

it('RBAC separa la asistencia de la calificación, la descarga y la validación de certificados', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Participante de prueba']);
    DB::table('assignments')->insert(['person_id' => $person, 'company_id' => $this->company, 'position_id' => $this->position,
        'starts_at' => now()->subDay(), 'area_id' => DB::table('areas')->insertGetId(['name' => 'Centro']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Planificar'])]);
    $this->post('/capacitacion', $this->base + ['starts_on' => '2024-02-01', 'due_on' => '2024-03-01',
        'objective' => 'Repasar', 'material' => 'Manual inicial', 'attendance_required' => true])->assertValid()->assertRedirect();
    $id = DB::table('training_campaigns')->sole()->id;
    $entry = DB::table('training_assignments')->sole()->id;
    $url = "/capacitacion/$id/asignaciones/$entry";
    foreach (['training.view', 'training.attendance'] as $key) {
        rbacGrant($this->reader, $key, $this->company, $id);
    }
    $this->actingAs($this->reader)->get("/capacitacion?id=$id")->assertInertia(fn (Page $p) => $p
        ->where('abilities.attendance', true)->where('abilities.assess', false)->where('abilities.material', false));
    $this->post("$url/asistencia", ['version' => 1, 'evidence' => extensionProof()])->assertValid()->assertRedirect();
    $this->post("$url/intentos", ['version' => 1, 'score' => 90, 'evidence' => extensionProof()])->assertForbidden();
    $this->get("$url/asistencia")->assertForbidden();
    $this->get("$url/certificado")->assertForbidden();
    rbacGrant($this->reader, 'training.certificate', $this->company, $id);
    $this->get("$url/certificado")->assertDownload();
});
