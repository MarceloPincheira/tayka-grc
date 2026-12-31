<?php

use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Queries\RelationshipQuery;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad celeste', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Unidad violeta', 'country' => 'CL']);
    $this->officer = User::factory()->create();
    $this->officer->assignRole(Role::findOrCreate('oficial'));
    $this->actingAs($this->officer);
});

it('prioriza por perfil y limita el alcance de las opciones', function () {
    $this->get('/?perspective=osi&company='.$this->company)->assertInertia(fn (Page $p) => $p
        ->where('perspective', 'osi')->where('partial', false)->where('filter.company', (string) $this->company));
    $this->actingAs(User::factory()->create())->get('/?perspective=osi')->assertForbidden();
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('perspective', 'responsable')->missing('records'));
});

it('revalida favoritos, recientes y vistas privadas al vencer la concesión', function () {
    $id = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Estación celeste']);
    $reader = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'resource' => 'inventory', 'company_id' => $this->company,
        'status' => 'granted', 'action' => 'view', 'reason' => 'Temporal', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
    ]);
    $ref = "assets:$id:$this->company";
    $this->actingAs($reader)->postJson('/espacio/registro', ['ref' => $ref, 'favorite' => true])->assertOk();
    $this->postJson('/espacio/registro', ['ref' => $ref])->assertOk();
    $view = ['name' => 'Lista', 'module' => 'assets', 'options' => ['company' => $this->company, 'sort' => 'asc', 'detail' => false, 'search' => 'Estación']];
    $this->postJson('/espacio/vista', $view)->assertOk();
    $this->getJson('/espacio')->assertJsonCount(1, 'records')->assertJsonPath('records.0.favorite', true)
        ->assertJsonPath('records.0.name', 'Estación celeste')->assertJsonPath('views.0.options.sort', 'asc');
    $this->actingAs($this->officer)->getJson('/espacio')->assertJsonCount(0, 'records')->assertJsonCount(0, 'views');
    $this->travel(2)->hours();
    $this->actingAs($reader)->getJson('/espacio')->assertJsonCount(0, 'records')->assertJsonPath('views.0.blocked', true)->assertDontSee('Estación');
    $this->postJson('/espacio/registro', ['ref' => $ref])->assertNotFound();
});

it('conserva la columna y el sentido de las vistas de inventario y rechaza criterios desconocidos', function () {
    $view = ['name' => 'Empresas', 'module' => 'assets', 'options' => ['sort' => 'company:desc', 'detail' => true]];
    $this->postJson('/espacio/vista', $view)->assertOk()->assertJsonPath('views.0.options.sort', 'company:desc');
    $this->getJson('/espacio')->assertJsonPath('views.0.options.sort', 'company:desc');

    foreach (['unknown:asc', 'contact:other'] as $sort) {
        $view['options']['sort'] = $sort;
        $this->postJson('/espacio/vista', $view)->assertUnprocessable()->assertInvalid('options.sort');
    }
});

it('comprueba versión, campos permitidos y privacidad al recuperar un borrador', function () {
    $id = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Estación']);
    $url = "/espacio/borrador/$id";
    $version = $this->get('/inventario')->inertiaProps('rows.assets.0.edit_version');
    $draft = ['version' => $version, 'fields' => ['name' => 'Cambio provisional']];
    $this->postJson($url, ['fields' => ['password' => 'excluido']] + $draft)->assertUnprocessable();
    $this->postJson($url, $draft)->assertOk();
    $this->getJson($url)->assertJsonPath('fields.name', 'Cambio provisional');
    DB::table('assets')->where('id', $id)->update(['name' => 'Cambio externo']);
    $this->getJson($url)->assertStatus(409);
    $this->postJson($url, $draft)->assertStatus(409);
    $this->deleteJson($url)->assertOk();
    $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
});

it('previsualiza, reasigna solo elementos sin cambios y evita reiterar el lote', function () {
    $owner = DB::table('positions')->insertGetId(['name' => 'Encargado']);
    $ids = collect(['A', 'B'])->map(fn ($name) => DB::table('assets')->insertGetId(['name' => $name, 'company_id' => $this->company]));
    $batch = $this->postJson('/espacio/lote', ['ids' => $ids->all(), 'position' => $owner])->assertOk()->assertJsonCount(2, 'items')->json('token');
    expect(DB::table('assets')->whereNotNull('owner_position_id')->count())->toBe(0);
    DB::table('assets')->where('id', $ids[0])->update(['name' => 'Edición concurrente']);
    $this->postJson('/espacio/confirmar', ['token' => $batch])->assertOk()->assertJsonPath('results.0.updated', false)->assertJsonPath('results.1.updated', true);
    expect(DB::table('assets')->where('owner_position_id', $owner)->pluck('id')->all())->toBe([$ids[1]]);
    $this->postJson('/espacio/confirmar', ['token' => $batch])->assertStatus(409);
    $this->getJson('/espacio/historial/assets/'.$ids[1].'/'.$this->company)->assertOk()->assertJsonPath('events.0.event', 'inventory.reassigned');
    $this->actingAs(User::factory()->create())->getJson('/espacio/historial/assets/'.$ids[1].'/'.$this->company)->assertNotFound();
});

it('autoriza la reasignación en lote con su permiso propio y lo revalida al confirmar', function () {
    $operator = User::factory()->create();
    $grant = fn (string $code) => DB::table('privilege_requests')->insertGetId([
        'user_id' => $operator->id, 'requested_by' => $this->officer->id, 'resource' => 'permission',
        'action' => 'grant', 'scope_kind' => 'E', 'company_id' => $this->company,
        'permission_code' => $code, 'status' => 'granted', 'reason' => 'Ensayo de lote', 'starts_at' => now(),
    ]);
    $grant('assets.view');
    $right = $grant('assets.reassign');
    $asset = DB::table('assets')->insertGetId(['name' => 'Estación de ensayo', 'company_id' => $this->company]);
    $owner = DB::table('positions')->insertGetId(['name' => 'Custodia de ensayo']);
    $permissions = $this->actingAs($operator)->get('/inventario')->assertInertia(fn (Page $page) => $page
        ->missing('rows.assets.0.edit_version'))->inertiaProps('inventoryPermissions');
    expect($permissions['assets.reassign'])->toBe([$this->company]);
    $payload = ['ids' => [$asset], 'position' => $owner];
    $token = $this->postJson('/espacio/lote', $payload)->assertOk()->json('token');
    $this->postJson('/espacio/confirmar', ['token' => $token])->assertOk()->assertJsonPath('results.0.updated', true);
    $payload['position'] = DB::table('positions')->insertGetId(['name' => 'Nuevo cargo de ensayo']);
    $token = $this->postJson('/espacio/lote', $payload)->assertOk()->json('token');
    DB::table('privilege_requests')->where('id', $right)->update(['status' => 'revoked']);
    $grant('assets.update');
    $this->postJson('/espacio/confirmar', ['token' => $token])->assertOk()->assertJsonPath('results.0.updated', false);
    $this->postJson('/espacio/lote', $payload)->assertForbidden();
    $this->assertDatabaseHas('assets', ['id' => $asset, 'owner_position_id' => $owner]);
});

it('no escala automáticamente y conserva una sola notificación por decisión explícita', function () {
    $recipient = User::factory()->create()->assignRole('oficial');
    $action = DB::table('actions')->insertGetId(['company_id' => $this->company, 'name' => 'Obligación', 'owner_position_id' => DB::table('positions')->insertGetId(['name' => 'Responsable']), 'due_on' => today()->subWeek()]);
    $this->getJson("/operaciones/contexto/acciones/$action")->assertOk()->assertJsonPath('overdue.0.id', $action);
    $this->assertDatabaseCount('notice_outbox', 0);
    $data = ['recipient' => $recipient->id, 'reason' => 'Gestión anterior sin respuesta', 'escalate' => true];
    $this->postJson("/operaciones/escalar/$action", $data)->assertOk();
    $this->postJson("/operaciones/escalar/$action", $data)->assertOk();
    $this->assertDatabaseCount('notice_outbox', 1);
    $this->postJson("/operaciones/escalar/$action", ['recipient' => User::factory()->create()->id] + $data)->assertNotFound();
});

it('recertifica la concesión sin autorrevisión ni confirmar una baja solo solicitada', function () {
    $person = User::factory()->create();
    $grant = DB::table('privilege_requests')->insertGetId(['user_id' => $person->id, 'requested_by' => $this->officer->id, 'resource' => 'inventory', 'company_id' => $this->company, 'status' => 'granted', 'action' => 'view', 'reason' => 'Lectura', 'starts_at' => now()->subDay()]);
    $own = DB::table('privilege_requests')->insertGetId(['user_id' => $this->officer->id, 'requested_by' => $person->id, 'resource' => 'inventory', 'company_id' => $this->company, 'status' => 'granted', 'action' => 'view', 'reason' => 'Lectura', 'starts_at' => now()->subDay()]);
    $campaign = $this->postJson('/operaciones/campanas', ['name' => 'Trimestre', 'next' => today()->addMonths(3)->toDateString()])->assertOk()->json('id');
    $review = ['reason' => 'Fin del encargo', 'decision' => 'revoke'];
    $this->postJson("/operaciones/campanas/$campaign/$own", $review)->assertForbidden();
    $this->postJson("/operaciones/campanas/$campaign/$grant", $review)->assertOk();
    $this->postJson("/operaciones/campanas/$campaign/$grant/comprobar")->assertConflict();
    DB::table('privilege_requests')->where('id', $grant)->update(['status' => 'revoked']);
    $other = DB::table('privilege_requests')->insertGetId([
        'user_id' => $person->id, 'requested_by' => $this->officer->id,
        'resource' => 'inventory', 'company_id' => $this->company, 'status' => 'granted',
        'action' => 'manage', 'reason' => 'Administración temporal', 'starts_at' => now()->subDay(),
    ]);
    $this->postJson("/operaciones/campanas/$campaign/$grant/comprobar")->assertConflict();
    DB::table('privilege_requests')->where('id', $other)->update(['status' => 'revoked']);
    $this->postJson("/operaciones/campanas/$campaign/$grant/comprobar")->assertOk();
    $this->getJson("/operaciones/contexto/campanas/$campaign")->assertOk()->assertJsonPath('campaigns.0.items.0.decision', 'revoke')->assertJsonStructure(['campaigns' => [['items' => [['checked_at']]]]]);
});

it('limita el mapa a las acciones de la empresa concedida y conserva su historial real', function () {
    $person = User::factory()->create();
    $owner = DB::table('positions')->insertGetId(['name' => 'Responsable de operaciones']);
    $newAction = fn (int $company) => DB::table('actions')->insertGetId([
        'company_id' => $company, 'name' => 'Revisar procedimiento', 'owner_position_id' => $owner, 'due_on' => today(),
    ]);
    $visible = $newAction($this->company);
    $hidden = $newAction($this->other);
    DB::table('privilege_requests')->insert([
        'user_id' => $person->id, 'requested_by' => $this->officer->id, 'resource' => 'actions',
        'company_id' => $this->company, 'status' => 'granted', 'action' => 'view', 'reason' => 'Revisión', 'starts_at' => now()->subDay(),
    ]);
    Audit::record('accion.creada', 'actions', $visible);
    $map = app(RelationshipQuery::class)->read($person, []);
    expect($map['nodes'])->toHaveKey('actions:'.$visible);
    expect($map['nodes'])->not->toHaveKey('actions:'.$hidden);
    $this->actingAs($person)->getJson('/espacio/historial/actions/'.$visible.'/'.$this->company)
        ->assertOk()->assertJsonPath('events.0.event', 'accion.creada');
});

it('excluye las bajas de rol y verifica el reemplazo de una concesión con el acceso del mismo titular', function () {
    $target = User::factory()->create();
    $base = ['user_id' => $target->id, 'requested_by' => $this->officer->id, 'resource' => 'actions',
        'company_id' => $this->company, 'status' => 'granted', 'action' => 'manage', 'reason' => 'Administración', 'starts_at' => now()->subDay()];
    $old = DB::table('privilege_requests')->insertGetId($base);
    DB::table('privilege_requests')->insert(['action' => 'remove', 'resource' => 'comite', 'company_id' => null] + $base);
    $campaign = $this->postJson('/operaciones/campanas', [
        'name' => 'Control semestral', 'next' => today()->addMonths(6)->toDateString(),
    ])->assertOk()->json('id');
    $this->assertDatabaseCount('access_checks', 1);
    $path = "/operaciones/campanas/$campaign/$old";
    $this->postJson($path, ['reason' => 'Pasa a solo lectura', 'decision' => 'change'])->assertOk();
    DB::table('privilege_requests')->where('id', $old)->update(['status' => 'revoked']);
    $otherwise = ['action' => 'view', 'granted_at' => now()] + $base;
    $other = DB::table('privilege_requests')->insertGetId(['user_id' => $this->officer->id] + $otherwise);
    $this->postJson("$path/comprobar", ['replacement' => $other])->assertConflict();
    $new = DB::table('privilege_requests')->insertGetId($otherwise);
    $this->postJson("$path/comprobar", ['replacement' => $new])->assertOk();
    $this->assertDatabaseHas('access_checks', ['grant_id' => $old, 'checked_by' => $this->officer->id]);
});

it('aplica una lección previa y al perder el acceso esconde sus referencias y el origen', function () {
    $position = DB::table('positions')->insertGetId(['name' => 'Gestión de procesos']);
    $new = fn (string $name) => DB::table('actions')->insertGetId([
        'company_id' => $this->company, 'name' => $name,
        'owner_position_id' => $position, 'due_on' => today()->addWeek(),
    ]);
    $first = $new('Primera corrección');
    $second = $new('Segunda corrección');
    $data = ['origin' => 'actions', 'cause' => 'Plazo', 'result' => 'Verificado',
        'recommendation' => 'Avisar con anticipación'];
    $this->postJson("/operaciones/leccion/$first", $data + ['action' => $first])->assertOk();
    $previous = DB::table('operational_events')->soleValue('id');
    $this->postJson("/operaciones/leccion/$second", $data + ['action' => $second, 'prior' => $previous])->assertOk();
    $this->getJson("/operaciones/contexto/acciones/$second")->assertOk()->assertJsonCount(1, 'lessons')
        ->assertJsonPath('lessons.0.prior', $previous)->assertJsonPath('lessons.0.responsible', 'Gestión de procesos');
    $reader = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'resource' => 'actions',
        'resource_id' => $second, 'company_id' => $this->company,
        'action' => 'manage', 'reason' => 'Seguimiento', 'status' => 'granted', 'starts_at' => now(),
    ]);
    $this->actingAs($reader)->getJson("/operaciones/contexto/acciones/$second")->assertOk()->assertJsonCount(1, 'lessons')
        ->assertJsonMissingPath('lessons.0.prior');
    $this->getJson("/operaciones/contexto/acciones/$first")->assertNotFound();
    $this->postJson("/operaciones/leccion/$second", $data + ['action' => $second, 'prior' => $previous])->assertNotFound();
});
