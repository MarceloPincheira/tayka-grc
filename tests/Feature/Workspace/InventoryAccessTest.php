<?php

use App\Models\User;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Norte', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->custodianPosition = DB::table('positions')->insertGetId(['name' => 'CTO']);
    $this->base = ['company_id' => $this->company, 'owner_position_id' => $this->position];
    $this->request = ['user_id' => $this->reader->id, 'action' => 'view', 'resource' => 'inventory',
        'company_id' => $this->company, 'reason' => 'Revisión de un registro individual', 'ends_at' => now()->addHour()->toDateTimeString()];
});

it('restringe la lectura al tipo, empresa y registro y oculta nombres, responsables y vínculos ajenos', function () {
    $asset = DB::table('assets')->insertGetId($this->base + ['name' => 'Información de pagos', 'kind' => 'Información', 'custodian_position_id' => $this->custodianPosition]);
    $private = DB::table('positions')->insertGetId(['name' => 'CFO']);
    DB::table('services')->insert(['id' => $asset, 'company_id' => $this->company, 'name' => 'Servicio ajeno', 'owner_position_id' => $private]);
    DB::table('processes')->insert(['id' => $asset, 'company_id' => $this->other, 'name' => 'Proceso ajeno']);
    DB::table('assets')->insert($this->base + ['name' => 'Otro activo']);
    $link = ['source' => "assets:$asset", 'target' => "services:$asset", 'reason' => 'Depende del servicio ajeno'];
    $this->post('/inventario/dependencias', $link)->assertValid();
    $grant = ['resource_id' => $asset] + $this->request;
    $request = ['resource' => 'permission', 'permission_code' => 'assets.view', 'scope_kind' => 'R',
        'action' => 'grant', 'starts_at' => now()->toDateTimeString()] + $grant;
    $this->postJson('/accesos', $request)->assertInvalid('resource_id');
    $this->postJson('/accesos', ['scope_type' => 'assets', 'company_id' => $this->other] + $request)->assertInvalid('resource_id');
    $this->postJson('/accesos', ['inventory_type' => 'assets', 'action' => 'manage'] + $grant)->assertInvalid('action');
    // La compatibilidad histórica requiere mantener también las concesiones por tipo de inventario.
    $id = DB::table('privilege_requests')->insertGetId(['inventory_type' => 'assets', 'status' => 'granted',
        'starts_at' => now(), 'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + $grant);
    $this->actingAs($this->reader)->get("/inventario?impact=assets:$asset")->assertInertia(fn (Page $p) => $p
        ->has('rows.assets', 1)->has('rows.processes', 0)->has('rows.services', 0)->has('companies', 1)
        ->missing('actors')->missing('eligible')->has('positions', 2)->where('positions.0.name', 'CTO')->where('positions.1.name', 'OSI')
        ->where("nodes.assets:$asset.owner_position_id", $this->position)->where("nodes.assets:$asset.custodian_position_id", $this->custodianPosition)
        ->where('staffed', [])->where('manageable', [])->where('edges', [])->where('impact', []));
    $this->get("/inventario?impact=services:$asset")->assertNotFound();
    $this->post('/inventario/dependencias', $link)->assertForbidden();
    $this->get('/accesos')->assertInertia(fn (Page $p) => $p->has('companies', 1)->where('companies.0.name', 'Norte')
        ->where('requests.0.inventory_type', 'assets')->missing('requests.0.requested_by'));
    expect($this->reader->allows('view', 'inventory', $asset, $this->company))->toBeTrue()
        ->and($this->reader->allows('view', 'inventory', null, $this->company))->toBeFalse()
        ->and(InventoryQuery::visible($this->reader, 'services')->exists())->toBeFalse();
    DB::table('privilege_requests')->where('id', $id)->update(['inventory_type' => null]);
    $this->get('/inventario')->assertForbidden();
    expect($this->reader->allows('view', 'inventory', $asset, $this->company))->toBeFalse();
    DB::table('privilege_requests')->where('id', $id)->update(['inventory_type' => 'services']);
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('rows.assets', 0)->has('rows.services', 1));
    $this->travel(61)->minutes();
    $this->get('/inventario')->assertForbidden();
});

it('conserva cada evaluación por filial y recorre el contrato al servicio y proceso con responsable y vigencia', function () {
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor común']);
    $service = DB::table('services')->insertGetId($this->base + ['name' => 'Atención']);
    $process = DB::table('processes')->insertGetId($this->base + ['name' => 'Soporte']);
    $this->post('/inventario/dependencias', ['source' => "services:$service", 'target' => "processes:$process", 'reason' => 'Recibe llamadas'])->assertValid();
    $contract = ['supplier_id' => $supplier, 'service' => 'Telefonía', 'starts_on' => '2025-01-01', 'criticality' => 'Alta'];
    $other = ['company_id' => $this->other, 'owner_position_id' => $this->custodianPosition, 'evaluation' => 'Requiere seguimiento'] + $contract;
    $this->postJson('/inventario/contracts', $other + ['service_id' => $service])->assertInvalid('service_id');
    $this->post('/inventario/contracts', $this->base + $contract + ['service_id' => $service, 'evaluation' => 'Aprobado'])->assertValid();
    $id = DB::table('contracts')->sole()->id;
    $this->post('/inventario/contracts', $other)->assertValid();
    $this->post("/contratos/$id/terminar", ['ends_on' => '2025-02-01'])->assertValid();
    $this->assertDatabaseHas('contracts', $other + ['ends_on' => null]);
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + $this->request);
    $this->actingAs($this->reader)->get("/inventario?impact=suppliers:$supplier")->assertInertia(fn (Page $p) => $p
        ->has('rows.contracts', 1)->where('rows.contracts.0.evaluation', 'Aprobado')
        ->where("nodes.contracts:$id.owner_position_id", $this->position)
        ->where("nodes.services:$service.owner_position_id", $this->position)->has('impact', 3)
        ->where('impact.2.name', 'Soporte')->where('impact.2.path.1', 'Telefonía · Servicio del contrato finalizado'));
    $this->post("/contratos/$id/terminar", ['ends_on' => '2025-01-02'])->assertForbidden();
    $this->post("/contratos/$id/evidencias", ['version_id' => 1])->assertForbidden();
    $this->post("/inventario/contracts/$id/reasignar", [
        'field' => 'owner_position_id', 'previous_id' => $this->position, 'new_id' => $this->custodianPosition,
    ])->assertForbidden();
});

it('muestra la integración aprobada sin publicar el servicio ni las demás integraciones del cliente', function () {
    $client = DB::table('clients')->insertGetId(['name' => 'Cliente común']);
    $service = DB::table('services')->insertGetId($this->base + ['name' => 'Servicio confidencial']);
    $data = ['company_id' => $this->company, 'client_id' => $client, 'service_id' => $service,
        'api' => 'Informes', 'permissions' => 'Lectura restringida', 'operations' => 'Listar', 'data' => 'Cifras de actividad'];
    $this->post('/inventario/integrations', ['environment' => 'Piloto'] + $data)->assertValid();
    $id = DB::table('integrations')->sole()->id;
    $this->post('/inventario/integrations', ['environment' => 'Producción'] + $data)->assertValid();
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + ['inventory_type' => 'integrations', 'resource_id' => $id] + $this->request);
    $this->actingAs($this->reader)->get("/inventario?impact=clients:$client")->assertInertia(fn (Page $p) => $p
        ->has('rows.integrations', 1)->where('rows.integrations.0.environment', 'Piloto')->where('rows.integrations.0.data', 'Cifras de actividad')
        ->where('rows.integrations.0.operations', 'Listar')->where('rows.integrations.0.permissions', 'Lectura restringida')
        ->where('rows.integrations.0.service_id', null)->has('impact', 1)->has('rows.services', 0)->has('positions', 0)->missing('actors'));
    expect(DB::table('audit_events')->where('event', 'inventory.created')->get()->toJson())->not->toContain('Cifras de actividad', 'Lectura restringida');
});

it('exige cargos del catálogo para propiedad y custodia incluso si se envían cuentas válidas', function () {
    $data = ['company_id' => $this->company, 'name' => 'Pagos', 'kind' => 'Sistema', 'sensitivity' => 'Interna', 'criticality' => 'Alta'];
    $positions = ['owner_position_id' => $this->position, 'custodian_position_id' => $this->custodianPosition];
    $accounts = ['owner_id' => $this->officer->id, 'custodian_id' => $this->reader->id];
    $this->postJson('/inventario/assets', $data + $accounts)->assertInvalid(['owner_position_id', 'custodian_position_id', 'owner_id', 'custodian_id']);
    $this->postJson('/inventario/assets', $data + $positions + $accounts)->assertInvalid(['owner_id', 'custodian_id']);
    foreach (array_keys($positions) as $field) {
        $this->postJson('/inventario/assets', [$field => 999999] + $data + $positions)->assertInvalid($field);
    }
    $this->assertDatabaseCount('assets', 0);
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('positions', 2)->where('staffed', [])->missing('actors'));
    $this->post('/inventario/assets', $data + $positions)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('assets', $data + $positions + ['owner_id' => null, 'custodian_id' => null]);
    $event = DB::table('audit_events')->where('event', 'inventory.created')->sole();
    expect(json_decode($event->changes, true))->toMatchArray($positions);
    $this->actingAs($this->reader)->get('/inventario')->assertForbidden();
});

it('limita los cargos con titular a la empresa gestionable y conserva la propiedad al cambiar el titular', function () {
    $assignment = ['person_id' => DB::table('people')->insertGetId(['name' => 'Titular anterior']),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Dirección']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Gestión']), 'starts_at' => now()->subDay()];
    DB::table('assignments')->insert(['company_id' => $this->company, 'position_id' => $this->position] + $assignment);
    DB::table('assignments')->insert(['company_id' => $this->other, 'position_id' => $this->custodianPosition] + $assignment);
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + ['action' => 'manage'] + $this->request);
    $this->actingAs($this->reader)->post('/inventario/services', $this->base + ['name' => 'Telefonía'])->assertValid()->assertRedirect();
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('staffed', 1)
        ->where("staffed.$this->company", [$this->position])->missing("staffed.$this->other"));
    DB::table('assignments')->where('company_id', $this->company)->update(['ends_at' => now()]);
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->where('staffed', [])->where('rows.services.0.owner_position_id', $this->position));
    DB::table('assignments')->insert(['company_id' => $this->company, 'position_id' => $this->position, 'starts_at' => now(),
        'person_id' => DB::table('people')->insertGetId(['name' => 'Nueva titular'])] + $assignment);
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->where("staffed.$this->company", [$this->position])
        ->where('rows.services.0.owner_position_id', $this->position)->missing('rows.services.0.owner_id'));
});

it('retira la referencia y el título de la evidencia contractual al caducar el permiso documental', function (bool $expires) {
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de datos']);
    $doc = DB::table('documents')->insertGetId(['company_id' => $this->company, 'title' => 'Informe', 'kind' => 'procedure']);
    $version = DB::table('document_versions')->insertGetId([
        'document_id' => $doc, 'company_id' => $this->company, 'number' => 1, 'title' => 'Informe reservado',
        'author_id' => $this->officer->id, 'created_at' => now(), 'confirmed_at' => now(), 'published_at' => now(),
        'object_key' => 'referencia-de-prueba', 'sha256' => str_repeat('0', 64), 'bytes' => 1, 'mime' => 'application/pdf',
        'status' => 'published', 'valid_from' => today(), 'valid_until' => $expires ? today()->addWeek() : null,
    ]);
    $contract = ['supplier_id' => $supplier, 'service' => 'Procesamiento', 'starts_on' => '2025-01-01',
        'evaluation' => 'Aprobado', 'criticality' => 'Alta', 'document_version_id' => $version] + $this->base;
    $this->post('/inventario/contracts', $contract)->assertValid()->assertRedirect();
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + ['inventory_type' => 'contracts', 'resource_id' => DB::table('contracts')->sole()->id] + $this->request);
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + ['resource' => 'document', 'resource_id' => $doc, 'ends_at' => now()->addMinute()->toDateTimeString()] + $this->request);
    $this->actingAs($this->reader)->get('/inventario')->assertInertia(fn (Page $p) => $p
        ->has('versions', 1)->where('versions.0.name', 'Informe reservado · v1')->missing('versions.0.object_key')
        ->where('rows.contracts.0.document_version_id', $version));
    $this->travel(2)->minutes();
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->where('versions', [])->where('rows.contracts.0.document_version_id', null));
    $this->assertDatabaseHas('contracts', $contract);
})->with(['con vencimiento' => [true], 'sin vencimiento' => [false]]);

it('oculta las cuentas históricas hasta asignar un cargo explícito y detecta cambios simultáneos', function () {
    $prior = User::factory()->create(['name' => 'Cuenta histórica']);
    $records = [];
    foreach (['assets', 'services', 'processes'] as $type) {
        $records[$type] = DB::table($type)->insertGetId(['company_id' => $this->company, 'owner_id' => $prior->id, 'name' => 'Sede']
            + ($type === 'assets' ? ['custodian_id' => $prior->id] : []));
    }
    $records['contracts'] = DB::table('contracts')->insertGetId(['company_id' => $this->company, 'owner_id' => $prior->id,
        'service' => 'Soporte', 'criticality' => 'Alta', 'evaluation' => 'Conforme', 'starts_on' => today(),
        'supplier_id' => DB::table('suppliers')->insertGetId(['name' => 'Prestador'])]);
    $this->get('/inventario')->assertDontSee('Cuenta histórica')->assertInertia(fn (Page $p) => $p
        ->missing('actors')->missing('rows.assets.0.owner_id')->missing('rows.assets.0.custodian_id')
        ->missing('rows.services.0.owner_id')->missing('rows.processes.0.owner_id')->missing('rows.contracts.0.owner_id')
        ->where('rows.assets.0.owner_position_id', null)->where('rows.assets.0.custodian_position_id', null)
        ->missing('nodes.assets:'.$records['assets'].'.owner_id')->missing('nodes.assets:'.$records['assets'].'.custodian_id'));
    $change = ['field' => 'owner_position_id', 'previous_id' => null, 'new_id' => $this->position, 'actor_id' => $this->reader->id];
    foreach ($records as $type => $id) {
        $url = "/inventario/$type/$id/reasignar";
        $this->postJson($url, ['field' => 'owner_id'] + $change)->assertInvalid('field');
        $this->post($url, $change)->assertValid()->assertRedirect();
        $this->assertDatabaseHas($type, ['id' => $id, 'owner_id' => null, 'owner_position_id' => $this->position]);
        $this->postJson($url, ['new_id' => $this->custodianPosition] + $change)->assertInvalid('previous_id');
    }
    $this->assertDatabaseHas('assets', ['custodian_id' => $prior->id]);
    $this->post('/inventario/assets/'.$records['assets'].'/reasignar', ['field' => 'custodian_position_id', 'new_id' => $this->custodianPosition] + $change)->assertValid();
    $this->assertDatabaseHas('assets', ['owner_position_id' => $this->position, 'custodian_position_id' => $this->custodianPosition, 'custodian_id' => null]);
    $events = DB::table('audit_events')->where('event', 'inventory.reassigned')->orderBy('id')->get();
    expect($events)->toHaveCount(5)->and($events->pluck('user_id')->unique()->all())->toBe([$this->officer->id]);
    expect(json_decode($events->first()->changes, true))->toMatchArray(['field' => 'owner_position_id', 'previous_id' => null,
        'new_id' => $this->position, 'legacy_assignment_removed' => true]);
});

it('deniega gestión ajena, cargos inexistentes, cambios vencidos y campos de custodia en servicios', function () {
    $asset = DB::table('assets')->insertGetId($this->base + ['name' => 'Cuenta corriente']);
    $other = DB::table('assets')->insertGetId(['company_id' => $this->other, 'owner_id' => $this->officer->id, 'name' => 'Ahorro']);
    $service = DB::table('services')->insertGetId($this->base + ['name' => 'Soporte']);
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + ['action' => 'manage', 'ends_at' => now()->addHour()->toDateTimeString()] + $this->request);
    $target = "/inventario/assets/$asset/reasignar";
    $change = ['field' => 'owner_position_id', 'previous_id' => $this->position, 'new_id' => $this->custodianPosition];
    $this->actingAs($this->reader)->post("/inventario/assets/$other/reasignar", $change)->assertNotFound();
    $this->postJson("/inventario/services/$service/reasignar", ['field' => 'custodian_position_id'] + $change)->assertInvalid('field');
    $this->postJson($target, ['new_id' => 999999] + $change)->assertInvalid('new_id');
    $this->postJson($target, ['field' => 'company_id'] + $change)->assertInvalid('field');
    $this->postJson($target, ['field' => 'owner_position_id', 'new_id' => $this->custodianPosition])->assertInvalid('previous_id');
    $this->travel(61)->minutes();
    $this->post($target, $change)->assertNotFound();
    $this->assertDatabaseHas('assets', ['id' => $asset, 'owner_position_id' => $this->position]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'inventory.reassigned']);
});

it('adjunta respaldos contractuales posteriores y filtra por empresa, vigencia y permisos en cada consulta', function () {
    $this->travelTo('2026-12-20 12:00:00');
    $createVersion = function (int $company, string $name, array $override = []): int {
        $document = DB::table('documents')->insertGetId(['company_id' => $company, 'title' => $name, 'kind' => 'procedure']);

        return DB::table('document_versions')->insertGetId($override + [
            'document_id' => $document, 'company_id' => $company, 'number' => 1, 'title' => $name,
            'author_id' => $this->officer->id, 'created_at' => now(), 'confirmed_at' => now(), 'published_at' => now(),
            'object_key' => 'archivo-'.$document, 'sha256' => str_repeat('0', 64), 'bytes' => 1, 'mime' => 'application/pdf',
            'status' => 'published', 'valid_from' => today()->subWeek(), 'valid_until' => today()->addWeek(),
        ]);
    };
    $initial = $createVersion($this->company, 'Inicial');
    $next = $createVersion($this->company, 'Adicional');
    $later = $createVersion($this->company, 'Dictamen');
    $expired = $createVersion($this->company, 'Vencido', ['valid_until' => today()->subDay()]);
    $damaged = $createVersion($this->company, 'Dañado', ['damaged_at' => now()]);
    $foreign = $createVersion($this->other, 'Otra entidad');
    $contract = DB::table('contracts')->insertGetId($this->base + ['supplier_id' => DB::table('suppliers')->insertGetId(['name' => 'Sistemas']),
        'service' => 'Servicios', 'starts_on' => today()->subWeek(), 'criticality' => 'Alta', 'evaluation' => 'Aprobado', 'document_version_id' => $initial]);
    $url = "/contratos/$contract/evidencias";
    foreach ([$foreign, $expired, $damaged] as $invalid) {
        $this->post($url, ['version_id' => $invalid])->assertForbidden();
    }
    $this->postJson($url, ['version_id' => $initial])->assertInvalid('version_id');
    $this->post($url, ['version_id' => $next, 'created_by' => $this->reader->id])->assertValid()->assertRedirect();
    $this->postJson($url, ['version_id' => $next])->assertInvalid('version_id');
    $this->assertDatabaseHas('contract_evidence', ['contract_id' => $contract, 'version_id' => $next, 'created_by' => $this->officer->id]);
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + ['action' => 'manage', 'ends_at' => now()->addHour()->toDateTimeString()] + $this->request);
    $this->actingAs($this->reader)->post($url, ['version_id' => $later])->assertForbidden();
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('versions', 0)
        ->where('rows.contracts.0.document_version_id', null)->where('rows.contracts.0.evidence_ids', []));
    $this->actingAs($this->officer);
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + ['resource' => 'document', 'ends_at' => now()->addMinute()->toDateTimeString()] + $this->request);
    $this->actingAs($this->reader)->post($url, ['version_id' => $later])->assertValid()->assertRedirect();
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('versions', 3)
        ->has('rows.contracts.0.evidence_ids', 3)->missing('versions.0.object_key')->missing('versions.0.sha256'));
    DB::table('document_versions')->where('id', $next)->update(['obsolete_at' => now()]);
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('versions', 2)->where('rows.contracts.0.evidence_ids',
        fn ($ids) => $ids->sort()->values()->all() === [$initial, $later]));
    $this->travel(2)->minutes();
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('versions', 0)->where('rows.contracts.0.evidence_ids', []));
    $this->post($url, ['version_id' => $later])->assertForbidden();
    $this->assertDatabaseCount('contract_evidence', 2);
    $this->assertDatabaseHas('contracts', ['id' => $contract, 'document_version_id' => $initial]);
    $this->actingAs($this->officer)->post("/contratos/$contract/terminar", ['ends_on' => today()->subDay()->toDateString()])->assertValid();
    $this->postJson($url, ['version_id' => $later])->assertInvalid('contract');
    $this->postJson("/inventario/contracts/$contract/reasignar", ['field' => 'owner_position_id', 'previous_id' => $this->position, 'new_id' => $this->custodianPosition])->assertInvalid('contract');
});

it('limita las categorías de navegación y el acceso a indicadores al alcance vigente', function () {
    $this->get('/')->assertInertia(fn (Page $p) => $p
        ->where('auth.nav', fn ($nav) => $nav->contains('/?view=indicadores'))
        ->where('auth.inventoryTypes', fn ($types) => $types->contains('contracts') && $types->contains('assets')));

    $asset = DB::table('assets')->insertGetId($this->base + ['name' => 'Archivo de prueba']);
    $this->post('/accesos', ['resource' => 'permission', 'permission_code' => 'assets.view', 'scope_kind' => 'R', 'action' => 'grant',
        'starts_at' => now()->toDateTimeString(), 'scope_type' => 'assets', 'resource_id' => $asset] + $this->request)->assertValid();
    $id = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$id/aprobar")->assertValid();
    $this->actingAs($this->reader)->get('/?view=indicadores')->assertInertia(fn (Page $p) => $p
        ->missing('indicators')
        ->where('auth.nav', fn ($nav) => ! $nav->contains('/?view=indicadores'))
        ->where('auth.inventoryTypes', ['assets']));
    $this->travel(61)->minutes();
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('auth.inventoryTypes', []));
    $this->get('/inventario?tab=contracts')->assertForbidden();
});
