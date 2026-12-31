<?php

use App\Identity\Models\Position;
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

it('conserva el cargo y detecta vacantes por empresa en el instante de cada relevo', function () {
    $otherCompany = DB::table('companies')->insertGetId(['name' => 'Filial', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $fields = ['area_id' => DB::table('areas')->insertGetId(['name' => 'Seguridad']),
        'position_id' => $position, 'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisión'])];
    $asset = ['owner_position_id' => $position, 'custodian_position_id' => $position, 'name' => 'Portal'];
    $assetId = DB::table('assets')->insertGetId($asset + ['company_id' => $this->company]);
    DB::table('assets')->insert(['company_id' => $otherCompany, 'name' => 'Red'] + $asset);
    $next = DB::table('people')->insertGetId(['name' => 'Sucesora']);
    $newUser = User::factory()->create(['person_id' => $next]);
    DB::table('assignments')->insert([
        $fields + ['company_id' => $this->company, 'person_id' => $this->person, 'starts_at' => now()->subMonth(), 'ends_at' => now()->addHour()],
        $fields + ['company_id' => $this->company, 'person_id' => $next, 'starts_at' => now()->addHours(2), 'ends_at' => null],
        $fields + ['company_id' => $otherCompany, 'person_id' => $this->person, 'starts_at' => now()->subDay(), 'ends_at' => null],
    ]);
    expect(Position::holders($this->company, $position))->toBe([$this->holder->id]);
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->has('vacancies', 0));
    $this->travel(1)->hour();
    expect(Position::holds($this->holder, $this->company, $position))->toBeFalse()
        ->and(Position::holds($this->holder, $otherCompany, $position))->toBeTrue()
        ->and(Position::holds($newUser, $this->company, $position))->toBeFalse();
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->has('vacancies', 1)
        ->where('vacancies.0.position', 'OSI')->where('vacancies.0.company_id', $this->company));
    $this->actingAs($this->tech)->get('/organizacion')->assertInertia(fn (Page $page) => $page->has('vacancies', 0));
    $this->travel(1)->hour();
    $this->actingAs($this->officer)->get('/organizacion')->assertInertia(fn (Page $page) => $page->has('vacancies', 0));
    expect(Position::holders($this->company, $position))->toBe([$newUser->id])
        ->and(Position::holds($newUser, $otherCompany, $position))->toBeFalse()
        ->and($newUser->allows('manage', 'inventory'))->toBeFalse();
    $this->assertDatabaseHas('assets', ['id' => $assetId, 'owner_id' => null] + $asset);
    $newUser->forceFill(['active' => false])->save();
    expect(Position::holders($this->company, $position))->toBe([]);
    DB::table('people')->where('id', $next)->update(['terminated_at' => now()]);
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->has('vacancies', 1));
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

it('conserva los pendientes del SGSI tras una baja sin exponer ni alterar las guardias anteriores', function () {
    $base = ['company_id' => $this->company, 'owner_id' => $this->holder->id];
    $service = DB::table('services')->insertGetId($base + ['name' => 'Portal']);
    $shift = ['service_id' => $service, 'severity' => 'critica', 'starts_at' => now()->subHours(2),
        'ends_at' => now()->addHours(2), 'primary_id' => $this->holder->id,
        'substitute_id' => User::factory()->create()->id, 'escalation_id' => $this->officer->id];
    DB::table('duties')->insert($shift);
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
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page
        ->missing('duties')->missing('eligibleContacts')->missing('resources.services')
        ->has('pending', 5)
        ->where('pending', fn ($rows) => $rows->pluck('kind')->sort()->values()->all() === [
            'Activo', 'Contrato', 'Custodia', 'Pregunta', 'Servicio',
        ]));
    $this->actingAs($this->tech)->get('/organizacion')->assertInertia(fn (Page $page) => $page
        ->has('pending', 0)->missing('duties')->missing('eligibleContacts'));
    $this->assertDatabaseHas('duties', $shift);
});

it('reemplaza cada actividad RACI y detecta la baja de una ficha sin cuenta', function (string $type) {
    $person = DB::table('people')->insertGetId(['name' => 'Persona sin cuenta']);
    $new = DB::table('people')->insertGetId(['name' => 'Nueva titular']);
    $item = DB::table($type)->insertGetId(['name' => 'Ficha'] + ($type === 'assets' ? ['company_id' => $this->company] : []));
    $fields = ['type' => $type, 'resource_id' => $item, 'activity' => 'Revisar', 'responsible_id' => $person,
        'accountable_id' => $new, 'consulted_id' => $this->person, 'informed_id' => $this->person];
    $version = DB::table('raci')->insertGetId($fields + ['starts_at' => now()->subDay()]);
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->has('pending', 1)->where('pending.0.kind', 'RACI'));
    $this->post("/organizacion/personas/$person/baja", ['reason' => 'Término de contrato'])->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->where('pending.0.kind', 'RACI')->where('pending.0.owner_id', null));
    $this->postJson('/organizacion/raci', $fields)->assertInvalid('responsible_position_id');
    $this->travel(1)->hour();
    $position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $roles = ['previous_id' => $version, 'type' => $type, 'resource_id' => $item, 'activity' => 'Revisar', 'responsible_position_id' => $position,
        'accountable_position_id' => DB::table('positions')->insertGetId(['name' => 'Dirección de prueba']), 'consulted_position_id' => $position, 'informed_position_id' => $position];
    $this->actingAs($this->tech)->post('/organizacion/raci', $roles)->assertForbidden();
    $this->actingAs($this->officer)->postJson('/organizacion/raci', ['accountable_position_id' => 999999] + $roles)->assertInvalid('accountable_position_id');
    $this->postJson('/organizacion/raci', $fields + $roles)->assertInvalid('responsible_id');
    $this->post('/organizacion/raci', $roles)->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->where('raci.0.responsible_position_id', $position)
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
    $data += ['resource' => 'permission', 'action' => 'grant', 'scope_kind' => 'E', 'starts_at' => now()->toDateTimeString(), 'indefinite' => true];
    $this->postJson('/accesos', ['scope_kind' => 'G', 'permission_code' => 'actions.view'] + $data)->assertInvalid('company_id');
    $this->postJson('/accesos', $data + ['permission_code' => 'dashboard.view', 'resource_id' => 1])->assertInvalid('resource_id');
    $this->assertDatabaseCount('privilege_requests', 0);
});
