<?php

use App\Identity\Actions\Account;
use App\Identity\Actions\PermissionProfiles;
use App\Identity\Actions\Privilege;
use App\Identity\Data\PrivilegeData;
use App\Identity\Models\PrivilegeRequest;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->candidate = User::factory()->create();
    $this->actingAs($this->officer);
    $this->template = ['name' => 'Revisión de planes', 'description' => 'Preparar acciones', 'permissions' => ['actions.view']];
    $this->request = ['user_id' => $this->candidate->id, 'resource' => 'profile', 'action' => 'grant', 'scope_kind' => 'G', 'group_confirmed' => true,
        'starts_at' => now()->toDateTimeString(), 'indefinite' => true, 'reason' => 'Relevo operativo'];
});

it('expone seis perfiles al OSI e instala plantillas una sola vez sin conceder privilegios', function () {
    $this->get('/accesos')->assertInertia(fn (Page $page) => $page->has('profiles', 6)->where('profiles.0.code', 'P01')->where('profiles.5.code', 'P06')->has('myAccess', 1));
    PermissionProfiles::install();
    $this->assertDatabaseCount('permission_profiles', 4);
    $this->assertDatabaseCount('permission_profile_versions', 4);
    $this->assertDatabaseCount('privilege_requests', 0);
    foreach (DB::table('permission_profiles')->get() as $profile) {
        $version = DB::table('permission_profile_versions')->where('profile_id', $profile->id)->sole();
        expect(DB::table('permission_profile_items')->where('profile_version_id', $version->id)->pluck('code')->all())
            ->toEqualCanonicalizing(Catalog::profiles()[$profile->code]['permissions']);
    }
});

it('deniega al técnico y al comité la gestión por petición directa', function (string $role) {
    $this->actingAs($this->candidate->assignRole($role))->get('/accesos')->assertInertia(fn (Page $page) => $page->where('admin', false)->has('profiles', 0)->has('users', 1));
    $this->post('/accesos/perfiles', $this->template)->assertForbidden();
    $this->post('/accesos/perfiles/1/publicar', ['revision' => 1])->assertForbidden();
    $this->post('/accesos/perfiles/1/retirar')->assertForbidden();
    $this->post('/accesos/anticipar', $this->request)->assertForbidden();
    $this->post('/accesos', ['user_id' => $this->officer->id] + $this->request)->assertForbidden();
})->with(['tecnico', 'comite']);

it('valida reserva, dependencias, revisión y versión exacta de una concesión', function () {
    $this->postJson('/accesos/perfiles', ['name' => ' Ósi '] + $this->template)->assertInvalid('name');
    $this->postJson('/accesos/perfiles', ['permissions' => ['profiles.publish']] + $this->template)->assertInvalid('permissions');
    $this->post('/accesos/perfiles', ['permissions' => ['actions.progress']] + $this->template)->assertValid()->assertRedirect();
    $version = DB::table('permission_profile_versions')->where('status', 'draft')->sole();
    $this->postJson("/accesos/perfiles/$version->id/publicar", ['revision' => 1])->assertInvalid('permissions');
    $edit = ['version_id' => $version->id, 'profile_id' => $version->profile_id, 'revision' => 1] + $this->template;
    $this->post('/accesos/perfiles', $edit)->assertRedirect()->assertValid();
    $this->postJson('/accesos/perfiles', $edit)->assertInvalid('revision');
    $grant = ['profile_version_id' => $version->id] + $this->request;
    $this->postJson('/accesos', $grant)->assertInvalid('profile_version_id');
    $this->post("/accesos/perfiles/$version->id/publicar", ['revision' => 2])->assertRedirect()->assertValid();
    $this->postJson('/accesos/anticipar', $grant)->assertOk()->assertJsonPath('new.0', 'actions.view');
    $this->post('/accesos', $grant)->assertRedirect()->assertValid();
    $id = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$id/aprobar")->assertValid()->assertRedirect();
    $this->postJson('/accesos', $grant)->assertUnprocessable();
    $this->post("/accesos/perfiles/$version->profile_id/retirar")->assertRedirect()->assertValid();
    $this->postJson('/accesos', $grant)->assertInvalid('profile_version_id');
    $this->assertDatabaseHas('privilege_requests', ['id' => $id, 'status' => 'granted', 'profile_version_id' => $version->id]);
});

it('bloquea la recuperación por consola y el arranque si hay un OSI habilitado', function () {
    $this->artisan('tayka:crear-oficial', ['email' => 'siguiente@example.test'])->assertFailed();
    $bootstrap = User::factory()->create()->assignRole('arranque');
    $this->actingAs($bootstrap)->post('/accesos', ['user_id' => $this->candidate->id, 'action' => 'grant', 'resource' => 'oficial', 'reason' => 'Otra cuenta'])->assertForbidden();
});

it('rechaza ámbitos incompletos, duplicados y permisos individuales sin requisitos durante toda la vigencia', function () {
    $grant = ['resource' => 'permission', 'permission_code' => 'actions.view'] + $this->request;
    foreach ([['group_confirmed' => false], ['scope_kind' => null], ['scope_kind' => 'R'], ['scope_kind' => 'E'], ['indefinite' => false], ['permission_code' => 'actions.progress'], ['permission_code' => 'profiles.publish']] as $bad) {
        $this->postJson('/accesos', $bad + $grant)->assertUnprocessable();
    }
    $this->post('/accesos', $grant)->assertRedirect()->assertValid();
    $id = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$id/aprobar")->assertRedirect()->assertValid();
    $this->postJson('/accesos', $grant)->assertUnprocessable();
    $this->post('/accesos', ['permission_code' => 'actions.progress'] + $grant)->assertRedirect()->assertValid();
    $pending = DB::table('privilege_requests')->max('id');
    $this->post("/accesos/$id/revocar", ['reason' => 'Final del plazo'])->assertRedirect()->assertValid();
    $this->postJson("/accesos/$pending/aprobar")->assertUnprocessable();
    $this->assertDatabaseMissing('privilege_requests', ['status' => 'granted']);
});

it('excluye el voto del beneficiario y exige relevo del último oficial', function () {
    $this->officer->assignRole('comite');
    $member = User::factory()->create()->assignRole('comite');
    $role = ['user_id' => $this->officer->id, 'resource' => 'oficial', 'action' => 'remove', 'reason' => 'Relevo de oficial', 'group_confirmed' => true];
    $this->postJson('/accesos', $role)->assertUnprocessable();
    $this->post('/accesos', ['resource' => 'tecnico', 'action' => 'grant'] + $role)->assertRedirect()->assertValid();
    $topic = DB::table('privilege_requests')->sole()->committee_id;
    $this->actingAs($member)->post("/comite/asuntos/$topic/abrir", ['quorum' => 1, 'majority' => 51, 'deadline' => now()->addDay()->toDateTimeString()])->assertRedirect()->assertValid();
    $this->actingAs($this->officer)->post("/comite/asuntos/$topic/votar", ['vote' => 'si'])->assertForbidden();
    $this->actingAs($member)->post("/comite/asuntos/$topic/votar", ['vote' => 'si'])->assertRedirect()->assertValid();
    expect($this->officer->refresh()->hasRole('tecnico'))->toBeTrue();
});

it('conserva la versión anterior hasta el reemplazo autorizado y no la revive al revocar la nueva', function () {
    $this->freezeSecond();
    $this->post('/accesos/perfiles', $this->template)->assertRedirect()->assertValid();
    $first = DB::table('permission_profile_versions')->where('status', 'draft')->sole();
    $this->post("/accesos/perfiles/$first->id/publicar", ['revision' => 1])->assertRedirect()->assertValid();
    $this->post('/accesos', ['profile_version_id' => $first->id] + $this->request)->assertRedirect()->assertValid();
    $old = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$old/aprobar")->assertRedirect()->assertValid();
    $this->post('/accesos/perfiles', ['profile_id' => $first->profile_id, 'permissions' => ['actions.view', 'actions.update']] + $this->template)->assertRedirect()->assertValid();
    $second = DB::table('permission_profile_versions')->where('status', 'draft')->sole();
    $this->post("/accesos/perfiles/$second->id/publicar", ['revision' => 1])->assertRedirect()->assertValid();
    $this->post('/accesos', ['profile_version_id' => $second->id, 'supersedes_id' => $old, 'starts_at' => now()->addHour()->toDateTimeString()] + $this->request)->assertRedirect()->assertValid();
    $new = DB::table('privilege_requests')->max('id');
    $this->post("/accesos/$new/aprobar")->assertRedirect()->assertValid();
    $effective = fn () => PrivilegeRequest::query()->activeFor([$this->candidate->id])->pluck('id')->all();
    expect($effective())->toBe([$old]);
    $this->travel(60)->minutes();
    expect($effective())->toBe([$new]);
    $this->post("/accesos/$new/revocar", ['reason' => 'Tarea completada'])->assertRedirect()->assertValid();
    expect($effective())->toBe([]);
});

it('repite la migración sin perder identificadores antiguos y protege las nuevas concesiones al revertir', function () {
    $migration = require database_path('migrations/2026_12_30_000001_create_permission_profiles.php');
    $grant = ['user_id' => $this->candidate->id, 'resource' => 'inventory', 'action' => 'manage', 'reason' => 'Permiso anterior',
        'status' => 'granted', 'starts_at' => now(), 'requested_by' => $this->officer->id];
    $id = DB::table('privilege_requests')->insertGetId($grant);
    foreach ([1, 2] as $iteration) {
        $migration->down();
        $migration->up();
        $this->assertDatabaseCount('permission_profiles', 4);
        $this->assertDatabaseHas('privilege_requests', ['id' => $id, 'resource' => 'inventory', 'action' => 'manage', 'status' => 'granted']);
    }
    $this->post('/accesos', ['resource' => 'permission', 'permission_code' => 'actions.view'] + $this->request)->assertRedirect()->assertValid();
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('privilege_requests', 2);
});

it('recertifica una versión sin dar por eliminada una facultad vigente por otra vía', function () {
    $version = DB::table('permission_profile_versions as v')->join('permission_profiles as p', 'v.profile_id', 'p.id')->where('p.code', 'P05')->value('v.id');
    $this->post('/accesos', ['profile_version_id' => $version] + $this->request)->assertRedirect()->assertValid();
    $grant = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$grant/aprobar")->assertRedirect()->assertValid();
    $this->post('/accesos', ['resource' => 'permission', 'permission_code' => 'actions.view'] + $this->request)->assertRedirect()->assertValid();
    $other = DB::table('privilege_requests')->max('id');
    $this->post("/accesos/$other/aprobar")->assertRedirect()->assertValid();
    $campaign = $this->postJson('/operaciones/campanas', ['name' => 'Control', 'next' => today()->addMonth()->toDateString()])->assertOk()->json('id');
    $path = "/operaciones/campanas/$campaign/$grant";
    $this->postJson($path, ['decision' => 'revoke', 'reason' => 'Tarea completada'])->assertOk();
    $snapshot = json_decode(DB::table('access_checks')->where('grant_id', $grant)->value('snapshot'), true);
    expect($snapshot['profile_version_id'])->toBe($version)->and($snapshot['permissions'])->toContain('actions.view');
    $this->post("/accesos/$grant/revocar", ['reason' => 'Fin del período'])->assertRedirect()->assertValid();
    $this->postJson("$path/comprobar")->assertConflict();
    $this->getJson("/operaciones/contexto/campanas/$campaign")->assertOk()->assertJsonPath('campaigns.0.items.0.remaining', [$other]);
    $this->post("/accesos/$other/revocar", ['reason' => 'Fin del período'])->assertRedirect()->assertValid();
    $this->postJson("$path/comprobar")->assertOk();
});

it('reserva la campaña al OSI y manda al comité únicamente la propuesta sobre otro OSI', function () {
    $member = User::factory()->create()->assignRole('comite');
    $this->candidate->assignRole('oficial');
    $id = DB::table('privilege_requests')->insertGetId(['user_id' => $this->candidate->id, 'requested_by' => $this->officer->id, 'resource' => 'oficial',
        'status' => 'granted', 'action' => 'grant', 'reason' => 'Relevo inicial', 'starts_at' => now()->subDay()]);
    $campaign = $this->postJson('/operaciones/campanas', ['name' => 'Control', 'next' => today()->addMonth()->toDateString()])->assertOk()->json('id');
    $path = "/operaciones/campanas/$campaign/$id";
    $data = ['decision' => 'keep', 'reason' => 'Sin cambios'];
    $this->actingAs($member)->postJson($path, $data)->assertForbidden();
    $this->getJson("/operaciones/contexto/campanas/$campaign")->assertForbidden();
    $this->actingAs($this->candidate)->postJson($path, $data)->assertForbidden();
    $this->actingAs($this->officer)->postJson($path, $data)->assertOk();
    $check = DB::table('access_checks')->sole();
    expect($check->decision)->toBeNull()->and($check->committee_id)->not->toBeNull();
    $topic = $check->committee_id;
    $this->actingAs($member)->post("/comite/asuntos/$topic/abrir", ['quorum' => 1, 'majority' => 51, 'deadline' => now()->addDay()->toDateTimeString()])->assertRedirect()->assertValid();
    $this->post("/comite/asuntos/$topic/votar", ['vote' => 'si'])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('access_checks', ['grant_id' => $id, 'decision' => 'keep']);
});

it('mantiene una copia independiente y cierra solicitudes pendientes al publicar una nueva versión', function () {
    $source = DB::table('permission_profile_versions as v')->join('permission_profiles as p', 'v.profile_id', 'p.id')->where('p.code', 'P04')->value('v.id');
    $this->post('/accesos/perfiles', ['copy_id' => $source] + $this->template)->assertRedirect()->assertValid();
    $version = DB::table('permission_profile_versions')->where('status', 'draft')->sole();
    $items = fn (int $id) => DB::table('permission_profile_items')->where('profile_version_id', $id)->pluck('code')->all();
    expect($items($version->id))->toEqualCanonicalizing($items($source));
    $this->postJson('/accesos/perfiles', ['name' => ' revision   de PLANES '] + $this->template)->assertInvalid('name');
    $this->post("/accesos/perfiles/$version->id/publicar", ['revision' => 1])->assertRedirect()->assertValid();
    $this->post('/accesos', ['profile_version_id' => $version->id] + $this->request)->assertRedirect()->assertValid();
    $pending = DB::table('privilege_requests')->sole()->id;
    $this->post('/accesos/perfiles', ['profile_id' => $version->profile_id] + $this->template)->assertRedirect()->assertValid();
    $next = DB::table('permission_profile_versions')->where('status', 'draft')->sole();
    $this->post("/accesos/perfiles/$next->id/publicar", ['revision' => 1])->assertRedirect()->assertValid();
    PermissionProfiles::install();
    $this->assertDatabaseHas('privilege_requests', ['id' => $pending, 'status' => 'review']);
    $this->post("/accesos/$pending/aprobar")->assertForbidden();
    expect($items($version->id))->toEqualCanonicalizing($items($source))->and($items($next->id))->toBe(['actions.view']);
});

it('rechaza la selección de roles al dar de alta una cuenta desde soporte', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Cuenta de soporte']);
    $technical = User::factory()->create()->assignRole('tecnico');
    $this->actingAs($technical)->postJson("/organizacion/personas/$person/cuenta", [
        'email' => 'demo@example.test', 'password' => 'Temporal-solamente-2027', 'role' => 'oficial',
    ])->assertInvalid('role');
    $this->assertDatabaseMissing('users', ['person_id' => $person]);
});

it('no permite aprobar con la autoridad perdida o después de alterar la propuesta', function () {
    $this->post('/accesos', ['resource' => 'permission', 'permission_code' => 'document.view'] + $this->request)->assertRedirect()->assertValid();
    $id = DB::table('privilege_requests')->sole()->id;
    $this->postJson("/accesos/$id/aprobar", ['scope_kind' => 'E'])->assertUnprocessable();
    DB::table('privilege_requests')->where('id', $id)->update(['permission_code' => 'risks.view']);
    $this->postJson("/accesos/$id/aprobar")->assertUnprocessable();
    $this->officer->removeRole('oficial');
    $this->postJson("/accesos/$id/aprobar")->assertForbidden();
    $this->assertDatabaseMissing('privilege_requests', ['status' => 'granted']);
});

it('revierte la solicitud y los avisos si falla la bitácora', function () {
    DB::statement("ALTER TABLE audit_events ADD CONSTRAINT no_grant_test CHECK (event <> 'privilege.requested')");
    $data = PrivilegeData::validateAndCreate(['resource' => 'permission', 'permission_code' => 'risks.view'] + $this->request);
    expect(fn () => Privilege::request($this->officer, $data))->toThrow(QueryException::class);
    $this->assertDatabaseCount('privilege_requests', 0);
    $this->assertDatabaseCount('notice_outbox', 0);
    $this->assertDatabaseCount('inbox_messages', 0);
});

it('pide revisión al titular cuando cambia la matriz RACI', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Coordinación interna']);
    $this->candidate->update(['person_id' => $person]);
    $company = DB::table('companies')->insertGetId(['name' => 'Empresa de prueba', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'Coordinación']);
    DB::table('assignments')->insert(['company_id' => $company, 'person_id' => $person, 'position_id' => $position, 'starts_at' => now(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Operaciones']), 'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisión'])]);
    $this->post('/organizacion/raci', ['type' => 'suppliers', 'resource_id' => DB::table('suppliers')->insertGetId(['name' => 'Proveedor']),
        'activity' => 'Recibir equipo', 'responsible_position_id' => $position, 'accountable_position_id' => DB::table('positions')->insertGetId(['name' => 'Dirección de prueba']),
        'consulted_position_id' => $position, 'informed_position_id' => $position])->assertRedirect()->assertValid();
    expect($this->candidate->refresh()->review_due_since)->not->toBeNull();
});

it('impide encargar evidencias mediante un cargo que se solapa con P06 pendiente', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Lectura temporal']);
    $this->candidate->update(['person_id' => $person]);
    $company = DB::table('companies')->insertGetId(['name' => 'Consultoría', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'Titular de evidencias']);
    $audit = DB::table('audits')->insertGetId(['company_id' => $company, 'name' => 'Auditoría', 'starts_on' => today(), 'ends_on' => today()->addWeek(), 'versions' => '[]']);
    $this->post('/accesos', ['resource' => 'auditor', 'scope_kind' => 'R', 'scope_type' => 'audits', 'resource_id' => $audit, 'company_id' => $company,
        'indefinite' => false, 'ends_at' => now()->addDay()->toDateTimeString()] + $this->request)->assertRedirect()->assertValid();
    $control = DB::table('controls')->insertGetId(['code' => 'T.1', 'name' => 'Control de prueba']);
    $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => 'annex', 'edition' => '2022']);
    $scope = DB::table('control_scopes')->insertGetId(['company_id' => $company, 'service' => 'Portal', 'period_from' => today(), 'period_until' => today()->addWeek(), 'processes' => 'Prueba', 'stakeholders' => 'Internos', 'needs' => 'Prueba']);
    $decision = DB::table('control_decisions')->insertGetId(['scope_id' => $scope, 'control_id' => $control, 'edition_id' => $edition, 'author_id' => $this->officer->id, 'applicable' => true, 'created_at' => now(), 'justification' => 'Prueba', 'owner_position_id' => $position]);
    DB::table('evidence_schedules')->insert(['period_from' => today(), 'period_until' => today()->addDay(), 'due_on' => today()->addDay(), 'owner_position_id' => $position, 'title' => 'Respaldo',
        'decision_ids' => json_encode([$decision]), 'interval_days' => 7, 'next_start' => today()->addWeek()]);
    $this->postJson('/organizacion/asignaciones', ['person_id' => $person, 'position_id' => $position, 'company_id' => $company,
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Operaciones']), 'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisión'])])->assertInvalid('person_id');
    $this->assertDatabaseCount('assignments', 0);
});

it('revalida la vigencia de la concesión a reemplazar aunque la solicitud haya comenzado antes', function () {
    $versions = DB::table('permission_profile_versions')->orderBy('id')->pluck('id');
    $this->post('/accesos', ['profile_version_id' => $versions[0], 'indefinite' => false, 'ends_at' => now()->addHour()->toDateTimeString()] + $this->request)->assertRedirect()->assertValid();
    $old = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$old/aprobar")->assertRedirect()->assertValid();
    $this->post('/accesos', ['profile_version_id' => $versions[1], 'supersedes_id' => $old] + $this->request)->assertRedirect()->assertValid();
    $new = DB::table('privilege_requests')->max('id');
    $this->travel(61)->minutes();
    $this->postJson("/accesos/$new/aprobar")->assertInvalid('supersedes_id');
    $this->assertDatabaseHas('privilege_requests', ['id' => $old, 'replaced_at' => null]);
});

it('reserva la baja laboral de un OSI a un segundo OSI y conserva la autoría', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Oficial saliente']);
    $this->officer->forceFill(['person_id' => $person])->save();
    $path = "/organizacion/personas/$person/baja";
    $reason = ['reason' => 'Término de contrato'];
    $this->postJson($path, $reason)->assertForbidden();
    $technical = User::factory()->create()->assignRole('tecnico');
    $this->actingAs($technical)->postJson($path, $reason)->assertForbidden();
    $this->assertDatabaseHas('people', ['id' => $person, 'terminated_at' => null]);
    $other = User::factory()->create()->assignRole('oficial');
    $this->actingAs($other)->post($path, $reason)->assertRedirect()->assertValid();
    expect($this->officer->refresh()->active)->toBeFalse()->and($this->officer->hasRole('oficial'))->toBeFalse()
        ->and($other->refresh()->hasRole('oficial'))->toBeTrue();
    $this->assertDatabaseHas('audit_events', ['event' => 'person.terminated', 'user_id' => $other->id]);
});

it('registra la denegación de una decisión antes de revelar datos de la solicitud', function () {
    $this->actingAs($this->candidate)->postJson('/accesos/1/aprobar')->assertForbidden();
    $this->assertDatabaseHas('audit_events', ['user_id' => $this->candidate->id, 'event' => 'privilege.denied']);
});

it('reserva el nombre publicado mientras un cambio de nombre sigue en borrador', function () {
    $this->post('/accesos/perfiles', $this->template)->assertRedirect()->assertValid();
    $first = DB::table('permission_profile_versions')->where('status', 'draft')->sole();
    $this->post("/accesos/perfiles/$first->id/publicar", ['revision' => 1])->assertRedirect()->assertValid();
    $this->post('/accesos/perfiles', ['profile_id' => $first->profile_id, 'name' => 'Otro nombre'] + $this->template)->assertRedirect()->assertValid();
    $this->postJson('/accesos/perfiles', ['name' => 'Revision de planes'] + $this->template)->assertInvalid('name');
});

it('revalida la autoridad de una baja si durante el trámite se deshabilitó al otro OSI', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Oficial en funciones']);
    $this->candidate->forceFill(['person_id' => $person])->save();
    $this->candidate->assignRole('oficial');
    $this->officer->load('roles');
    DB::table('users')->where('id', $this->officer->id)->update(['active' => false]);
    expect(fn () => Account::terminate($person, $this->officer, 'Baja concurrente'))
        ->toThrow(HttpException::class);
    $this->assertDatabaseHas('users', ['id' => $this->candidate->id, 'active' => true]);
});

it('contrasta cada código de un perfil personalizado con todas las facultades configurables', function () {
    $codes = array_keys(array_filter(Catalog::operations(), fn ($row) => $row['type'] === 'Configurable'));
    $this->post('/accesos/perfiles', ['permissions' => $codes] + $this->template)->assertRedirect()->assertValid();
    $version = DB::table('permission_profile_versions')->where('status', 'draft')->sole();
    $this->post("/accesos/perfiles/$version->id/publicar", ['revision' => 1])->assertValid()->assertRedirect();
    $this->post('/accesos', ['profile_version_id' => $version->id] + $this->request)->assertValid()->assertRedirect();
    $id = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$id/aprobar")->assertValid()->assertRedirect();
    foreach (Catalog::operations() as $code => $definition) {
        expect(Permissions::allows($this->candidate, $code))->toBe($definition['type'] === 'Configurable', $code);
    }
    expect($this->candidate->hasRole('oficial'))->toBeFalse();
    $this->actingAs($this->candidate)->post('/accesos/perfiles', $this->template)->assertForbidden();
});
