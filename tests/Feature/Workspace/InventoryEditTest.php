<?php

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** @return Collection<int, stdClass> */
function inventoryEdges(): Collection
{
    /** @var list<stdClass> $edges */
    $edges = test()->get('/inventario')->viewData('page')['props']['edges'];

    return collect($edges);
}

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Centro', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Gestor']);
    $owner = ['company_id' => $this->company, 'owner_position_id' => $this->position];
    $this->base = [
        'assets' => DB::table('assets')->insertGetId($owner + ['name' => 'Servidor', 'kind' => 'Sistema',
            'sensitivity' => 'Interna', 'criticality' => 'Media', 'custodian_position_id' => $this->position]),
        'processes' => DB::table('processes')->insertGetId($owner + ['name' => 'Proceso']),
        'services' => DB::table('services')->insertGetId($owner + ['name' => 'Servicio']),
        'clients' => DB::table('clients')->insertGetId(['name' => 'Cliente sintético']),
        'suppliers' => DB::table('suppliers')->insertGetId(['name' => 'Proveedor sintético']),
    ];
    $this->base['contracts'] = DB::table('contracts')->insertGetId($owner + [
        'supplier_id' => $this->base['suppliers'], 'service_id' => $this->base['services'], 'service' => 'Tránsito',
        'criticality' => 'Alta', 'evaluation' => 'Conforme', 'starts_on' => today()->subMonth(),
    ]);
    $this->base['integrations'] = DB::table('integrations')->insertGetId([
        'client_id' => $this->base['clients'], 'company_id' => $this->company, 'service_id' => $this->base['services'],
        'api' => 'Consulta', 'environment' => 'Pruebas', 'operations' => 'Listar', 'permissions' => 'Lectura', 'data' => 'Cantidad',
    ]);
    $this->base['dependencias'] = DB::table('dependencies')->insertGetId([
        'source' => 'assets:'.$this->base['assets'], 'target' => 'services:'.$this->base['services'], 'reason' => 'Alojamiento',
    ]);
    $this->request = [
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'action' => 'manage', 'resource' => 'inventory',
        'company_id' => $this->company, 'reason' => 'Gestión temporal', 'status' => 'granted', 'starts_at' => now(),
    ];
});

it('corrige registros sin reemplazar sus relaciones y conserva los datos de integración fuera de bitácora', function () {
    $props = $this->get('/inventario')->assertOk()->viewData('page')['props'];
    $changes = [
        'assets' => ['name' => 'Servidor principal', 'sensitivity' => 'Restringida', 'criticality' => 'Alta'],
        'services' => ['name' => 'Soporte'],
        'processes' => ['name' => 'Admisión'],
        'clients' => ['name' => 'Nuevo nombre'],
        'contracts' => ['service' => 'Tránsito dedicado', 'criticality' => 'Media', 'evaluation' => 'Revisado'],
        'integrations' => ['api' => 'Consulta v2', 'data' => 'Listado reservado', 'permissions' => 'Lectura limitada'],
    ];
    foreach ($changes as $type => $fields) {
        $id = $this->base[$type];
        $version = $props['rows'][$type][0]->edit_version;
        $this->patch("/inventario/$type/$id", ['edit_version' => $version, 'fields' => $fields, 'user_id' => $this->reader->id])
            ->assertRedirect()->assertValid();
        $this->assertDatabaseHas($type, ['id' => $id] + $fields)->assertDatabaseCount($type, 1);
        $this->assertDatabaseHas('audit_events', ['event' => 'inventory.updated', 'object_type' => $type,
            'object_id' => (string) $id, 'user_id' => $this->officer->id]);
        $this->patchJson("/inventario/$type/$id", ['edit_version' => $version, 'fields' => $fields])->assertInvalid('edit_version');
    }
    $this->assertDatabaseHas('assets', ['company_id' => $this->company, 'owner_position_id' => $this->position, 'custodian_position_id' => $this->position]);
    $this->assertDatabaseHas('contracts', ['supplier_id' => $this->base['suppliers'], 'service_id' => $this->base['services']]);
    $this->assertDatabaseHas('integrations', ['client_id' => $this->base['clients'], 'service_id' => $this->base['services']]);
    expect(DB::table('audit_events')->where('event', 'inventory.updated')->get()->toJson())->not->toContain('Listado reservado', 'Lectura limitada');
});

it('valida campos por categoría y conserva los flujos de cargo, ámbito, evidencia y término', function () {
    $rows = $this->get('/inventario')->viewData('page')['props']['rows'];
    DB::table('assets')->insert(['company_id' => $this->company, 'name' => 'En uso']);
    foreach (['assets' => ['kind' => 'Inexistente', 'name' => 'En uso', 'company_id' => $this->other, 'owner_position_id' => 9],
        'integrations' => ['service_id' => 99, 'client_id' => 99],
        'contracts' => ['document_version_id' => 99, 'ends_on' => '2099-01-01', 'supplier_id' => 99]] as $type => $invalid) {
        foreach ($invalid as $field => $value) {
            $this->patchJson("/inventario/$type/".$this->base[$type], [
                'edit_version' => $rows[$type][0]->edit_version, 'fields' => [$field => $value],
            ])->assertUnprocessable();
        }
    }
    $this->assertDatabaseMissing('audit_events', ['event' => 'inventory.updated']);
});

it('limita la gestión a la empresa real, deniega identidades globales y revalida permisos', function () {
    $rows = $this->get('/inventario')->viewData('page')['props']['rows'];
    $foreign = DB::table('assets')->insertGetId(['name' => 'Otra empresa', 'company_id' => $this->other]);
    $id = DB::table('privilege_requests')->insertGetId($this->request);
    $input = ['edit_version' => $rows['assets'][0]->edit_version, 'fields' => ['name' => 'Copia'], 'company_id' => $this->company];
    $this->actingAs($this->reader)->patchJson("/inventario/assets/$foreign", $input)->assertForbidden();
    $this->patchJson('/inventario/clients/'.$this->base['clients'], $input)->assertForbidden();
    $visible = $this->get('/inventario')->viewData('page')['props'];
    expect((array) $visible['rows']['clients'][0])->not->toHaveKey('edit_version');
    $url = '/inventario/assets/'.$this->base['assets'];
    $this->patchJson($url, $input)->assertRedirect()->assertValid();
    DB::table('privilege_requests')->where('id', $id)->update(['action' => 'view']);
    expect((array) $this->get('/inventario')->viewData('page')['props']['rows']['assets'][0])->not->toHaveKey('edit_version');
    $this->patchJson($url, $input)->assertForbidden();
    $this->assertDatabaseHas('assets', ['id' => $foreign, 'name' => 'Otra empresa']);
});

it('permite corregir solo motivos manuales con permiso en ambos extremos', function () {
    $edges = inventoryEdges();
    $manual = $edges->firstWhere('reason', 'Alojamiento');
    expect($edges->whereNotNull('edit_version'))->toHaveCount(1);
    $url = '/inventario/dependencias/'.$this->base['dependencias'];
    $input = ['edit_version' => $manual->edit_version, 'fields' => ['reason' => 'Ejecución del servicio']];
    $this->patchJson($url, $input)->assertRedirect()->assertValid();
    $this->assertDatabaseHas('dependencies', ['id' => $this->base['dependencias'], 'reason' => 'Ejecución del servicio',
        'source' => 'assets:'.$this->base['assets'], 'target' => 'services:'.$this->base['services']]);
    DB::table('privilege_requests')->insert($this->request);
    DB::table('services')->where('id', $this->base['services'])->update(['company_id' => $this->other]);
    $this->actingAs($this->reader)->patchJson($url, $input)->assertForbidden();
});

it('protege contratos finalizados aunque se haya abierto el formulario antes del cierre', function () {
    $record = $this->get('/inventario')->viewData('page')['props']['rows']['contracts'][0];
    $id = $this->base['contracts'];
    DB::table('contracts')->where('id', $id)->update(['ends_on' => today()->subDay()]);
    expect((array) $this->get('/inventario')->viewData('page')['props']['rows']['contracts'][0])->not->toHaveKey('edit_version');
    $this->patchJson("/inventario/contracts/$id", ['edit_version' => $record->edit_version, 'fields' => ['evaluation' => 'Otro']])
        ->assertInvalid('contract');
    $this->assertDatabaseHas('contracts', ['id' => $id, 'evaluation' => 'Conforme']);
});

it('no entrega identificadores de edición de las dependencias en consulta ni admite alterar los extremos', function () {
    $manual = inventoryEdges()->firstWhere('reason', 'Alojamiento');
    $url = '/inventario/dependencias/'.$manual->id;
    $input = ['edit_version' => $manual->edit_version, 'fields' => ['reason' => 'Nuevo motivo']];
    $this->patchJson($url, ['fields' => ['target' => 'clients:'.$this->base['clients']]] + $input)->assertInvalid('fields');
    DB::table('privilege_requests')->insert(['action' => 'view'] + $this->request);
    $this->actingAs($this->reader);
    $manual = inventoryEdges()->firstWhere('reason', 'Alojamiento');
    expect($manual)->not->toBeNull();
    expect((array) $manual)->not->toHaveKeys(['edit_version', 'id']);
    $this->patchJson($url, $input)->assertForbidden();
    $this->assertDatabaseHas('dependencies', ['reason' => 'Alojamiento']);
});

it('permite el mismo nombre en otra sociedad sin dejar que el cliente elija el ámbito de validación', function () {
    $row = $this->get('/inventario')->viewData('page')['props']['rows']['services'][0];
    DB::table('services')->insert(['company_id' => $this->other, 'name' => 'Conectividad']);
    DB::table('services')->insert(['company_id' => $this->company, 'name' => 'Duplicado']);
    $url = '/inventario/services/'.$row->id;
    $input = ['edit_version' => $row->edit_version, 'company_id' => $this->other];
    $this->patchJson($url, $input + ['fields' => ['name' => 'Duplicado']])->assertInvalid('fields.name');
    $this->patchJson($url, $input + ['fields' => ['name' => 'Conectividad']])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('services', ['id' => $row->id, 'company_id' => $this->company, 'name' => 'Conectividad']);
});
