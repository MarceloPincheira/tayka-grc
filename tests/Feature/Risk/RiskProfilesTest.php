<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Support\RiskCycleFixture;
use Tests\Support\RiskEvidence;

function assignRiskProfile(User $user, RiskCycleFixture $f, string $code, ?int $action = null): int
{
    $version = DB::table('permission_profile_versions as v')->join('permission_profiles as p', 'p.id', 'v.profile_id')
        ->where('p.code', $code)->where('v.status', 'published')->value('v.id');

    return DB::table('privilege_requests')->insertGetId([
        'user_id' => $user->id, 'resource' => 'profile', 'action' => 'grant', 'profile_version_id' => $version,
        'company_id' => $f->company, 'scope_kind' => $action ? 'R' : 'E', 'scope_type' => $action ? 'actions' : null,
        'resource_id' => $action, 'requested_by' => $f->actor->id, 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Ensayo de perfil',
    ]);
}

function riskOperation(User $user, RiskCycleFixture $f, string $code): void
{
    DB::table('privilege_requests')->insert([
        'user_id' => $user->id, 'resource' => 'permission', 'action' => 'grant', 'permission_code' => $code,
        'company_id' => $f->company, 'scope_kind' => 'E', 'requested_by' => $f->actor->id,
        'status' => 'granted', 'starts_at' => now(), 'reason' => 'Ensayo de operación',
    ]);
}

it('P04 evalúa, simula, prepara tratamientos y propone excepciones sin aceptar ni administrar el ciclo', function () {
    $f = new RiskCycleFixture;
    $path = $f->start();
    $user = User::factory()->create();
    assignRiskProfile($user, $f, 'P04');
    $this->actingAs($user)->get("/riesgos?id=$f->id")->assertOk()->assertInertia(fn (Page $p) => $p
        ->where('records.0.manage', true)->where('records.0.can.assess', true)->where('records.0.can.accept', false)
        ->where('records.0.can.exception', true)->where('records.0.asset', null));
    $this->post('/riesgos', $f->scenario)->assertForbidden();
    $this->post("/riesgos/$f->id/titulo", ['previous_name' => $f->scenario['name'], 'name' => 'Interrupción del enlace'])->assertRedirect()->assertValid();
    $inherent = $f->assess('inherente');
    $residual = $f->assess('residual');
    $f->assess('simulacion');
    $review = ['strategy' => 'reduce', 'justification' => 'Añadir capacidad', 'inherent_id' => $inherent, 'residual_id' => $residual];
    $this->post("$path/revisar/$f->id", ['strategy' => 'accept'] + $review)->assertForbidden();
    $this->post("$path/revisar/$f->id", $review)->assertRedirect()->assertValid();
    $this->post("$path/cerrar")->assertForbidden();
    $this->post('/riesgos/ciclos', $f->cycle)->assertForbidden();
    $decision = ['conditions' => 'Ensayo', 'limits' => 'Entorno aislado', 'review_on' => today()->addDay()->toDateString(), 'compensation' => 'Prueba diaria'];
    $this->post("/riesgos/$f->id/decisiones", ['kind' => 'aceptacion'] + $decision)->assertForbidden();
    $this->post("/riesgos/$f->id/decisiones", ['kind' => 'excepcion'] + $decision)->assertRedirect()->assertValid();
    $this->assertDatabaseCount('risk_decisions', 1);
    $this->assertDatabaseHas('risk_decisions', ['kind' => 'excepcion', 'status' => 'pendiente', 'user_id' => $user->id]);
    $this->get('/comite')->assertForbidden();
});

it('P05 actualiza hasta 99 en una acción concreta y rechaza de forma atómica cambios de fecha, responsable, cierre y enlaces', function () {
    $f = new RiskCycleFixture;
    $due = today()->addWeek()->toDateString();
    $data = ['name' => 'Actualizar enlace', 'company_id' => $f->company, 'owner_position_id' => $f->position, 'due_on' => $due];
    $this->post('/acciones', $data)->assertValid();
    $id = DB::table('actions')->soleValue('id');
    $this->post('/acciones', ['name' => 'Sin acceso'] + $data)->assertValid();
    $other = DB::table('actions')->max('id');
    $replacement = DB::table('positions')->insertGetId(['name' => 'Suplente']);
    $actor = User::factory()->create();
    $grant = assignRiskProfile($actor, $f, 'P05', $id);
    $this->actingAs($actor)->get('/acciones')->assertInertia(fn (Page $p) => $p
        ->has('companies', 0)->has('records', 1)->where('records.0.manage', true)
        ->where('records.0.can.progress', true)->where('records.0.can.update', false)
        ->where('records.0.can.close', false)->where('records.0.can.link', false));
    $payload = ['previous_owner_position_id' => $f->position, 'owner_position_id' => $f->position, 'due_on' => $due, 'progress' => 99];
    $this->post("/acciones/$id/avance", $payload)->assertRedirect()->assertValid();
    $this->post('/acciones', $data)->assertForbidden();
    $this->post("/acciones/$id/titulo", ['previous_name' => $data['name'], 'name' => 'Otro título'])->assertForbidden();
    $this->post("/acciones/$id/vinculos", ['origin_type' => 'risk', 'origin_id' => $f->id])->assertForbidden();
    $this->post("/acciones/$other/avance", $payload)->assertForbidden();
    foreach ([['progress' => 100, 'versions' => [999]], ['owner_position_id' => $replacement], ['due_on' => today()->toDateString()]] as $change) {
        $this->post("/acciones/$id/avance", $change + ['progress' => 44] + $payload)->assertForbidden();
    }
    $this->assertDatabaseHas('actions', ['id' => $id, 'progress' => 99] + $data);
    DB::table('privilege_requests')->where('id', $grant)->update(['status' => 'revoked']);
    $this->post("/acciones/$id/avance", $payload)->assertForbidden();
});

it('P05 registra causa y ejecución y solo un verificador independiente con cierre puede completar la corrección', function () {
    $f = new RiskCycleFixture;
    [, $version] = RiskEvidence::create($f->company, $f->actor);
    $decision = DB::table('control_decisions')->soleValue('id');
    $measure = DB::table('control_measures')->insertGetId(['name' => 'Validar respaldo', 'procedure' => 'Contrastar',
        'steps' => '["Validar"]', 'owner_position_id' => $f->position, 'interval_days' => 30, 'first_due_on' => today(), 'created_at' => now()]);
    DB::table('control_measure_decisions')->insert(['measure_id' => $measure, 'decision_id' => $decision]);
    $run = DB::table('control_measure_runs')->insertGetId(['measure_id' => $measure, 'decision_id' => $decision,
        'version_id' => $version, 'performed_on' => today(), 'author_id' => $f->actor->id, 'results' => '["fail"]',
        'notes' => 'Prueba', 'created_at' => now(), 'approved' => true, 'reviewed_at' => now(), 'reviewer_id' => User::factory()->create()->id]);
    $id = $this->postJson("/operaciones/corregir/$run", ['name' => 'Ensayo', 'position' => $f->position, 'due' => today()->addDay()->toDateString()])->assertOk()->json('id');
    [$actor, $verifier] = User::factory()->count(2)->create();
    assignRiskProfile($actor, $f, 'P05', $id);
    foreach ([$actor, $verifier] as $user) {
        DB::table('privilege_requests')->insert(['user_id' => $user->id, 'requested_by' => $f->actor->id, 'company_id' => $f->company,
            'resource' => 'evidence', 'action' => 'view', 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Acceso independiente al respaldo']);
    }
    $proof = ['version' => $version, 'reason' => 'Prueba aprobada'];
    $this->actingAs($actor)->postJson("/operaciones/causa/$id", $proof + ['method' => 'why', 'causes' => [['question' => '¿Por qué?', 'answer' => 'Capacidad']]])->assertOk();
    $this->postJson("/operaciones/ejecutar/$id", $proof)->assertOk();
    $check = $proof + ['criterion' => 'Repetición completa', 'effective' => true];
    $this->postJson("/operaciones/verificar/$id", $check)->assertForbidden();
    foreach (['actions.view', 'actions.file', 'actions.verify'] as $code) {
        riskOperation($verifier, $f, $code);
    }
    $this->actingAs($verifier)->postJson("/operaciones/verificar/$id", $check)->assertForbidden();
    $this->assertDatabaseHas('actions', ['id' => $id, 'progress' => 99]);
    riskOperation($verifier, $f, 'actions.close');
    $this->postJson("/operaciones/verificar/$id", $check)->assertOk();
    $this->assertDatabaseHas('actions', ['id' => $id, 'progress' => 100]);
});

it('distingue seguimiento y cierre de incidentes sin aplicar parcialmente una vinculación no autorizada', function () {
    $f = new RiskCycleFixture;
    $service = DB::table('services')->insertGetId(['name' => 'Reservas', 'company_id' => $f->company]);
    $this->post('/incidentes', ['company_id' => $f->company, 'name' => 'Demora', 'severity' => 'media',
        'service_id' => $service, 'occurred_at' => now()->subMinute()->toDateTimeString(), 'measures' => 'Inicial'])->assertValid();
    $id = DB::table('incidents')->soleValue('id');
    $user = User::factory()->create();
    riskOperation($user, $f, 'incidents.view');
    riskOperation($user, $f, 'incidents.update');
    $data = ['status' => 'en_proceso', 'measures' => 'Seguimiento registrado'];
    $this->actingAs($user)->post("/incidentes/$id/seguimiento", $data)->assertRedirect()->assertValid();
    $this->post("/incidentes/$id/seguimiento", ['status' => 'cerrado', 'measures' => 'Cierre'])->assertForbidden();
    $this->post("/incidentes/$id/seguimiento", ['risks' => [$f->id], 'measures' => 'Cruce'] + $data)->assertForbidden();
    $this->assertDatabaseHas('incidents', ['id' => $id] + $data);
});
