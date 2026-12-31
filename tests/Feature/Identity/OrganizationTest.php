<?php

use App\Identity\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('permite dejar la empresa contratante sin indicar y rechaza una razón social ajena al catálogo', function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->post('/organizacion/personas', ['name' => 'Isabel', 'company_id' => null])->assertSessionHasNoErrors();
    $this->post('/organizacion/personas', ['name' => 'Pedro'])->assertSessionHasNoErrors();
    $this->postJson('/organizacion/personas', ['name' => 'Laura', 'company_id' => 9999])
        ->assertUnprocessable()->assertJsonValidationErrors('company_id');
    $this->assertDatabaseCount('people', 2);
    $this->assertDatabaseCount('employments', 0);
    $this->assertDatabaseCount('assignments', 0);
});

it('permite una ficha sin sesión y conserva la misma cuenta y rol al trasladarla', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($officer)->post('/organizacion/empresas', ['name' => 'Tayka Chile', 'country' => 'Chile'])->assertRedirect();
    $first = DB::table('companies')->value('id');
    $second = DB::table('companies')->insertGetId(['name' => 'Tayka Perú', 'country' => 'Perú']);
    $this->post('/organizacion/personas', ['name' => 'Ana Pérez', 'company_id' => $first])->assertRedirect();
    $person = DB::table('people')->value('id');
    $this->assertDatabaseMissing('users', ['person_id' => $person]);
    $account = ['email' => 'operaciones@example.test', 'password' => 'Cadena-inicial-147'];
    $this->postJson("/organizacion/personas/$person/cuenta", $account + ['role' => 'oficial'])->assertInvalid('role');
    $this->post("/organizacion/personas/$person/cuenta", $account)->assertRedirect()->assertValid();
    $user = User::where('person_id', $person)->firstOrFail();
    expect($user->hasRole('oficial'))->toBeFalse();
    $user->assignRole('comite');
    $this->travel(2)->days();
    $this->post("/organizacion/personas/$person/trasladar", ['company_id' => $second])->assertRedirect();
    expect($user->fresh()->hasRole('comite'))->toBeTrue();
    expect(DB::table('employments')->where('company_id', $first)->value('ends_at'))->not->toBeNull();
    $this->assertDatabaseHas('employments', ['person_id' => $person, 'company_id' => $second, 'ends_at' => null]);
    $this->get('/organizacion')->assertInertia(fn (Assert $page) => $page->has('employments', 2));
});

it('sustituye al titular de una asignación sin perder vigencias anteriores', function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    foreach (['areas' => 'Operaciones', 'positions' => 'Jefatura', 'functions' => 'Revisión'] as $type => $name) {
        $this->post('/organizacion/catalogos', compact('type', 'name'))->assertRedirect();
    }
    $first = DB::table('people')->insertGetId(['name' => 'Daniel']);
    $next = DB::table('people')->insertGetId(['name' => 'Patricia']);
    $company = DB::table('companies')->insertGetId(['name' => 'Tayka Perú', 'country' => 'Perú']);
    $fields = ['company_id' => $company, 'area_id' => DB::table('areas')->value('id'), 'position_id' => DB::table('positions')->value('id'), 'function_id' => DB::table('functions')->value('id')];
    $this->post('/organizacion/asignaciones', $fields + ['person_id' => $first])->assertRedirect();
    $oldId = DB::table('assignments')->value('id');
    $this->travel(2)->days();
    $this->post('/organizacion/asignaciones', $fields + ['person_id' => $next, 'replaces_id' => $oldId])->assertRedirect();
    $this->assertDatabaseHas('assignments', $fields + ['person_id' => $next, 'ends_at' => null]);
    expect(DB::table('assignments')->where('id', $oldId)->value('ends_at'))->not->toBeNull();
});

it('revoca todos los accesos de una baja y conserva la identidad y la autoría', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $person = DB::table('people')->insertGetId(['name' => 'Pedro']);
    $user = User::factory()->create(['person_id' => $person])->assignRole('comite');
    DB::table('sessions')->insert(['id' => 'prueba', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $this->actingAs($officer)->post('/accesos', ['user_id' => $user->id, 'resource' => 'permission', 'action' => 'grant', 'starts_at' => now()->toDateTimeString(), 'permission_code' => 'document.view', 'scope_kind' => 'G', 'group_confirmed' => true, 'ends_at' => now()->addDay()->toDateTimeString(), 'reason' => 'Revisión limitada']);
    $this->post('/accesos/'.DB::table('privilege_requests')->value('id').'/aprobar')->assertRedirect();
    expect($user->allows('view', 'document'))->toBeTrue();
    $this->post("/organizacion/personas/$person/baja", ['reason' => 'Término de contrato'])->assertRedirect()
        ->assertSessionHas('success', 'Baja registrada en todas las empresas. Se revocaron las sesiones y los permisos.');
    expect($user->refresh()->active)->toBeFalse()
        ->and($user->roles)->toHaveCount(0)
        ->and($user->allows('view', 'document'))->toBeFalse();
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $this->assertDatabaseHas('privilege_requests', ['user_id' => $user->id, 'status' => 'revoked']);
    $this->assertDatabaseHas('audit_events', ['user_id' => $officer->id, 'event' => 'person.terminated']);
    $this->assertDatabaseHas('people', ['id' => $person]);
});

it('asocia las cuatro responsabilidades de RACI a una actividad del proveedor', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Red']);
    $activity = ['activity' => 'Validar servicio', 'type' => 'suppliers', 'resource_id' => $supplier];
    foreach (['responsible_position_id', 'accountable_position_id', 'consulted_position_id', 'informed_position_id'] as $key) {
        $activity[$key] = DB::table('positions')->insertGetId(['name' => 'Cargo '.$key]);
    }
    $this->actingAs($officer)->post('/organizacion/raci', $activity)->assertRedirect();
    $this->assertDatabaseHas('raci', $activity);
    $this->get('/organizacion')->assertInertia(fn (Assert $page) => $page->has('raci', 1)->where('raci.0.accountable_position_id', $activity['accountable_position_id']));
});

it('retira las rutas de alta y relevo de guardias incluso para el oficial', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $company = DB::table('companies')->insertGetId(['name' => 'Grupo', 'country' => 'Chile']);
    $service = DB::table('services')->insertGetId(['name' => 'Mesa', 'company_id' => $company]);
    $contacts = ['primary_id' => $officer->id, 'substitute_id' => User::factory()->create()->id, 'escalation_id' => User::factory()->create()->id];
    $shift = $contacts + ['service_id' => $service, 'severity' => 'alta',
        'starts_at' => now()->subHour()->toDateTimeString(), 'ends_at' => now()->addHour()->toDateTimeString()];

    $this->actingAs($officer)->postJson('/organizacion/guardias', $shift)->assertNotFound();
    $this->assertDatabaseCount('duties', 0);

    $id = DB::table('duties')->insertGetId($shift);
    $this->postJson("/organizacion/guardias/$id/relevar", ['primary_id' => User::factory()->create()->id] + $contacts)->assertNotFound();
    $this->assertDatabaseCount('duties', 1);
    $this->assertDatabaseHas('duties', ['id' => $id] + $shift);
    $this->assertDatabaseMissing('audit_events', ['event' => 'duty.created']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'duty.reassigned']);
});

it('conserva los cargos y el alcance de los permisos al cambiar de contratante y los revoca en la baja global', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $first = DB::table('companies')->insertGetId(['name' => 'Norte', 'country' => 'Chile']);
    $second = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'Chile']);
    $this->actingAs($officer)->post('/organizacion/personas', ['name' => 'Ana', 'company_id' => $first])->assertSessionHasNoErrors();
    $person = DB::table('people')->value('id');
    $owner = User::factory()->create(['person_id' => $person]);
    $fields = ['person_id' => $person, 'area_id' => DB::table('areas')->insertGetId(['name' => 'Ventas']),
        'position_id' => DB::table('positions')->insertGetId(['name' => 'Jefatura']), 'function_id' => DB::table('functions')->insertGetId(['name' => 'Operación'])];
    $this->postJson('/organizacion/asignaciones', $fields)->assertUnprocessable();
    $this->post('/organizacion/asignaciones', $fields + ['company_id' => $first])->assertSessionHasNoErrors();
    $this->post('/organizacion/asignaciones', $fields + ['company_id' => $second])->assertSessionHasNoErrors();
    $future = DB::table('positions')->insertGetId(['name' => 'CTO']);
    $this->post('/organizacion/asignaciones', [
        ...$fields, 'company_id' => $first, 'position_id' => $future, 'starts_at' => now()->addDays(7)->toDateTimeString(),
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('employments', ['person_id' => $person, 'company_id' => $first, 'ends_at' => null]);
    expect(Position::holders($second, $fields['position_id']))->toBe([$owner->id])
        ->and($owner->allows('view', 'actions', null, $first))->toBeFalse()
        ->and($owner->allows('view', 'actions', null, $second))->toBeFalse();
    $this->post('/accesos', [
        'user_id' => $owner->id, 'resource' => 'permission', 'action' => 'grant', 'starts_at' => now()->toDateTimeString(), 'permission_code' => 'actions.view', 'scope_kind' => 'E', 'indefinite' => true,
        'company_id' => $first, 'reason' => 'Revisión de acciones de Norte',
    ])->assertSessionHasNoErrors();
    $this->post('/accesos/'.DB::table('privilege_requests')->value('id').'/aprobar')->assertSessionHasNoErrors();
    $this->post("/organizacion/cuentas/$owner->id/revisar", ['reason' => 'Revisión inicial'])->assertSessionHasNoErrors();
    expect($owner->refresh()->review_due_since)->toBeNull()
        ->and($owner->allows('view', 'actions', null, $first))->toBeTrue();

    $this->post("/organizacion/personas/$person/trasladar", ['company_id' => $second])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('employments', ['person_id' => $person, 'company_id' => $second, 'ends_at' => null]);
    expect($owner->refresh()->review_due_since)->not->toBeNull()
        ->and(Position::holders($first, $fields['position_id']))->toBe([$owner->id])
        ->and(Position::holders($second, $fields['position_id']))->toBe([$owner->id])
        ->and(Position::holders($first, $future))->toBe([])
        ->and(DB::table('assignments')->whereNull('ends_at')->count())->toBe(3)
        ->and($owner->allows('view', 'actions', null, $first))->toBeTrue()
        ->and($owner->allows('view', 'actions', null, $second))->toBeFalse();
    $review = DB::table('inbox_messages')->where('key', 'like', "person.review.$person.%")->latest('id')->firstOrFail();
    expect($review->url)->toBe("/accesos?cuenta=$owner->id");
    DB::table('inbox_messages')->where('id', $review->id)->update(['url' => '/accesos']);
    $this->post("/bandeja/$review->id/abrir")->assertRedirect("/accesos?cuenta=$owner->id");
    $this->post("/organizacion/cuentas/$owner->id/revisar", ['reason' => 'Mantener accesos'])->assertRedirect();
    expect($owner->refresh()->review_due_since)->toBeNull();
    $this->post("/bandeja/$review->id/abrir")->assertRedirect('/bandeja');
    DB::table('actions')->insert(['name' => 'Revisar contratos', 'company_id' => $second, 'owner_id' => $owner->id, 'due_on' => today()]);
    DB::table('substitutions')->insert(['holder_id' => $officer->id, 'delegate_id' => $owner->id, 'starts_at' => now(), 'ends_at' => now()->addDay(), 'permissions' => '["risks"]', 'approved_at' => now()]);
    expect($owner->allows('manage', 'risks'))->toBeTrue();
    $this->post("/organizacion/personas/$person/baja", ['reason' => 'Término de contrato'])->assertRedirect();
    $notice = DB::table('inbox_messages')->where('key', "person.terminated.$person")->sole();
    $destination = "/organizacion?tab=personas&persona=$person";
    expect($notice->url)->toBe($destination);
    DB::table('inbox_messages')->where('id', $notice->id)->update(['url' => '/organizacion']);
    $this->post("/bandeja/$notice->id/abrir")->assertRedirect($destination);
    expect(DB::table('substitutions')->value('revoked_at'))->not->toBeNull()
        ->and(DB::table('assignments')->whereNull('ends_at')->count())->toBe(0)
        ->and($owner->refresh()->allows('view', 'actions', null, $first))->toBeFalse();
    $this->get('/organizacion')->assertInertia(fn (Assert $page) => $page->where('pending.0.name', 'Revisar contratos'));
    $this->postJson("/organizacion/personas/$person/trasladar", ['company_id' => $first])->assertUnprocessable();
});

it('protege catálogos, asignaciones y restablecimientos privilegiados ante el administrador técnico', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $tech = User::factory()->create()->assignRole('tecnico');
    $this->actingAs($tech)->get('/organizacion')->assertInertia(fn (Assert $page) => $page->where('functional', false)->where('resources', [])->where('raci', []));
    $this->post('/organizacion/asignaciones')->assertForbidden();
    $this->post("/organizacion/cuentas/$officer->id/restablecer", ['reason' => 'Cambio de teléfono'])->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/organizacion')->assertForbidden();
});

it('reserva al oficial el restablecimiento de cuentas con permisos sin rol, suplencias y auditorías externas', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $tech = User::factory()->create()->assignRole('tecnico');
    $company = DB::table('companies')->insertGetId(['name' => 'Norte', 'country' => 'Chile']);
    [$grantee, $delegate, $auditor, $reader, $assignee] = User::factory()->count(5)->create();
    $this->actingAs($officer)->post('/accesos', [
        'user_id' => $grantee->id, 'resource' => 'permission', 'action' => 'grant', 'starts_at' => now()->toDateTimeString(), 'permission_code' => 'actions.view', 'scope_kind' => 'E', 'indefinite' => true,
        'company_id' => $company, 'reason' => 'Revisar pendientes',
    ])->assertSessionHasNoErrors();
    $this->post('/accesos/'.DB::table('privilege_requests')->value('id').'/aprobar')->assertSessionHasNoErrors();
    DB::table('substitutions')->insert([
        'holder_id' => $officer->id, 'delegate_id' => $delegate->id, 'starts_at' => now()->addDay(),
        'ends_at' => now()->addWeek(), 'permissions' => '["risks"]', 'approved_at' => now(),
    ]);
    $audit = DB::table('audits')->insertGetId([
        'company_id' => $company, 'name' => 'Certificación', 'starts_on' => today(), 'ends_on' => today()->addDay(), 'versions' => '[]',
    ]);
    DB::table('audit_readers')->insert(['audit_id' => $audit, 'user_id' => $auditor->id]);
    $document = DB::table('documents')->insertGetId(['company_id' => $company, 'title' => 'Política', 'kind' => 'policy']);
    DB::table('document_readers')->insert(['document_id' => $document, 'user_id' => $reader->id, 'granted_at' => now()]);
    DB::table('evidence_schedules')->insert([
        'owner_id' => $assignee->id, 'title' => 'Informe', 'decision_ids' => '[]', 'interval_days' => 30,
        'next_start' => today()->addMonth(), 'period_from' => today(), 'period_until' => today()->addWeek(), 'due_on' => today()->addDays(10),
    ]);
    $this->actingAs($tech)->get('/organizacion')->assertInertia(fn (Assert $page) => $page->has('users', 7)
        ->where('users', fn ($users) => $users->every(fn ($u) => ! $u['can_reset'])));
    $reason = ['reason' => 'Teléfono perdido'];
    foreach ([$grantee, $delegate, $auditor, $reader, $assignee] as $user) {
        $this->post("/organizacion/cuentas/$user->id/restablecer", $reason)->assertForbidden();
        expect($user->refresh()->two_factor_confirmed_at)->not->toBeNull()->and($user->session_version)->toBe(0);
    }
    $this->assertDatabaseMissing('audit_events', ['event' => 'mfa.reset']);
    $this->actingAs($officer)->post("/organizacion/cuentas/$grantee->id/restablecer", $reason)->assertRedirect();
    expect($grantee->refresh()->two_factor_confirmed_at)->toBeNull();
    DB::table('audit_readers')->where('user_id', $auditor->id)->update(['revoked_at' => now()]);
    $this->actingAs($tech)->post("/organizacion/cuentas/$auditor->id/restablecer", $reason)->assertRedirect();
    expect($auditor->refresh()->two_factor_confirmed_at)->toBeNull();
});
