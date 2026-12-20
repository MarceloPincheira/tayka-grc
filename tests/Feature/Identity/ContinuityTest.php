<?php

use App\Identity\Duty;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-12-20 12:00:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->tech = User::factory()->create()->assignRole('tecnico');
    $this->company = DB::table('companies')->insertGetId(['name' => 'Sede', 'country' => 'CL']);
    $this->person = DB::table('people')->insertGetId(['name' => 'Titular']);
    $this->holder = User::factory()->create(['person_id' => $this->person]);
    $this->actingAs($this->officer);
});

it('cierra un cargo y cancela una asignación futura conservando la cuenta y los demás roles', function () {
    $this->holder->assignRole('comite');
    $base = ['company_id' => $this->company, 'person_id' => $this->person,
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Compras']),
        'position_id' => DB::table('positions')->insertGetId(['name' => 'Jefatura']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Aprobación'])];
    $this->post('/organizacion/asignaciones', $base + ['starts_at' => now()->subMonth()->toDateTimeString()])->assertValid();
    $id = DB::table('assignments')->sole()->id;
    $newPosition = DB::table('positions')->insertGetId(['name' => 'Dirección']);
    $this->post('/organizacion/asignaciones', ['position_id' => $newPosition, 'starts_at' => now()->addDay()->toDateTimeString()] + $base)->assertValid();
    $next = DB::table('assignments')->max('id');
    $this->actingAs($this->tech)->post("/organizacion/asignaciones/$id/finalizar")->assertForbidden();
    $this->actingAs($this->officer)->post("/organizacion/asignaciones/$id/finalizar")->assertValid();
    $this->assertDatabaseHas('assignments', ['id' => $id, 'ends_at' => now()]);
    $this->assertDatabaseHas('assignments', ['id' => $next, 'ends_at' => null]);
    $this->post("/organizacion/asignaciones/$next/finalizar")->assertValid();
    $this->postJson("/organizacion/asignaciones/$id/finalizar")->assertInvalid('assignment');
    $this->assertDatabaseHas('assignments', ['id' => $next, 'ends_at' => now()->addDay()]);
    $this->post('/organizacion/asignaciones', ['position_id' => $newPosition] + $base)->assertValid();
    $this->assertDatabaseHas('assignments', ['person_id' => $this->person, 'position_id' => $newPosition, 'ends_at' => null]);
    $other = DB::table('people')->insertGetId(['name' => 'Siguiente']);
    $this->postJson('/organizacion/asignaciones', ['person_id' => $other, 'replaces_id' => $id, 'starts_at' => now()->subWeek()->toDateTimeString()] + $base)
        ->assertInvalid('replaces_id');
    expect($this->holder->refresh()->enabled())->toBeTrue()->and($this->holder->hasRole('comite'))->toBeTrue()
        ->and($this->holder->review_due_since)->not->toBeNull();
    $this->assertDatabaseHas('audit_events', ['event' => 'assignment.ended', 'user_id' => $this->officer->id]);
});

it('identifica responsabilidades pendientes después de la baja y releva la guardia sin reescribir el pasado', function () {
    $base = ['company_id' => $this->company, 'owner_id' => $this->holder->id];
    $service = DB::table('services')->insertGetId($base + ['name' => 'Banca']);
    $contact = User::factory()->create();
    $replacement = User::factory()->create();
    $shift = ['service_id' => $service, 'severity' => 'critica', 'starts_at' => now()->subHours(2)->toDateTimeString(),
        'ends_at' => now()->addHours(2)->toDateTimeString(), 'primary_id' => $this->holder->id,
        'substitute_id' => $contact->id, 'escalation_id' => $this->officer->id];
    $this->post('/organizacion/guardias', $shift)->assertValid();
    $id = Duty::sole()->id;
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Soporte de redes']);
    DB::table('contracts')->insert($base + ['supplier_id' => $supplier, 'service' => 'Revisión de permisos',
        'criticality' => 'Alta', 'starts_on' => today(), 'evaluation' => 'Conforme']);
    DB::table('assets')->insert($base + ['custodian_id' => $this->holder->id, 'name' => 'Firewall']);
    $questionnaire = DB::table('diligence_questionnaires')->insertGetId(['company_id' => $this->company,
        'title' => 'Certificación', 'direction' => 'recibido', 'recipient' => 'Cliente', 'scope' => 'Local',
        'period_from' => today(), 'period_until' => today()->addWeek(), 'author_id' => $this->officer->id]);
    DB::table('diligence_answers')->insert(['questionnaire_id' => $questionnaire, 'code' => 'C-1', 'question' => 'Pregunta',
        'comparison' => 'nueva', 'owner_id' => $this->holder->id, 'due_on' => today()->addDay()]);
    $this->post("/organizacion/personas/$this->person/baja", ['reason' => 'Salida del grupo'])->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->has('pending', 6)
        ->where('pending', fn ($rows) => collect($rows)->pluck('kind')->sort()->values()->all() === [
            'Activo', 'Contrato', 'Custodia', 'Guardia · Titular', 'Pregunta', 'Servicio',
        ]));
    $url = "/organizacion/guardias/$id/relevar";
    $change = ['primary_id' => $replacement->id] + $shift;
    $this->actingAs($this->tech)->post($url, $change)->assertForbidden();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->has('pending', 0)->has('eligibleContacts', 0));
    $this->actingAs($this->officer)->postJson($url, ['primary_id' => $contact->id] + $change)->assertInvalid('primary_id');
    $this->post($url, $change)->assertValid();
    expect(Duty::at($service, 'critica', now()->subSecond())?->primary_id)->toBe($this->holder->id)
        ->and(Duty::at($service, 'critica', now())?->primary_id)->toBe($replacement->id)
        ->and(Duty::at($service, 'critica', now()->addHours(2)))->toBeNull();
    $this->postJson($url, $change)->assertInvalid('primary_id');
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->has('pending', 5));
    $this->assertDatabaseHas('audit_events', ['event' => 'duty.reassigned']);
});

it('reemplaza cada actividad RACI y detecta la baja de una ficha sin cuenta', function (string $type) {
    $person = DB::table('people')->insertGetId(['name' => 'Persona sin cuenta']);
    $new = DB::table('people')->insertGetId(['name' => 'Nueva titular']);
    $item = DB::table($type)->insertGetId(['name' => 'Ficha'] + ($type === 'assets' ? ['company_id' => $this->company] : []));
    $fields = ['type' => $type, 'resource_id' => $item, 'activity' => 'Revisar', 'responsible_id' => $person,
        'accountable_id' => $new, 'consulted_id' => $this->person, 'informed_id' => $this->person];
    $this->actingAs($this->tech)->post('/organizacion/raci', $fields)->assertForbidden();
    $this->actingAs($this->officer)->post('/organizacion/raci', $fields)->assertValid();
    $this->post("/organizacion/personas/$person/baja", ['reason' => 'Término de contrato'])->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->where('pending.0.kind', 'RACI · R')->where('pending.0.owner_id', null));
    $this->postJson('/organizacion/raci', $fields)->assertInvalid('person_id');
    $this->travel(1)->hour();
    $this->post('/organizacion/raci', ['responsible_id' => $new] + $fields)->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->where('raci.0.responsible_id', $new)
        ->where('raci.1.responsible_id', $person)->where('raci.1.ends_at', fn ($end) => $end !== null)->has('pending', 0));
})->with(['suppliers', 'assets', 'clients']);

it('revalida la elegibilidad de una suplencia incluso dentro de su vigencia', function () {
    DB::table('substitutions')->insert(['holder_id' => $this->officer->id, 'delegate_id' => $this->holder->id,
        'starts_at' => now(), 'ends_at' => now()->addWeek(), 'permissions' => '["risks"]', 'approved_at' => now()]);
    expect($this->holder->allows('manage', 'risks'))->toBeTrue();
    $this->holder->assignRole('tecnico');
    expect($this->holder->refresh()->allows('manage', 'risks'))->toBeFalse();
});

it('descarta acciones y alcances sin efecto operativo antes de crear una solicitud', function () {
    $data = ['user_id' => $this->holder->id, 'company_id' => $this->company, 'reason' => 'Solicitud interna'];
    $this->postJson('/accesos', $data + ['resource' => 'actions', 'action' => 'upload'])->assertInvalid('action');
    $this->postJson('/accesos', $data + ['resource' => 'audit_events', 'action' => 'view'])->assertInvalid('company_id');
    $this->postJson('/accesos', $data + ['resource' => 'dashboard', 'action' => 'view', 'resource_id' => 1])->assertInvalid('resource_id');
    $this->assertDatabaseCount('privilege_requests', 0);
});
