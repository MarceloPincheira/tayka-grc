<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
});

it('admite fichas sin catálogo y permite completar solo sus cargos sin inventar un nombre legal', function () {
    $this->post('/inventario/suppliers', ['name' => 'Proveedor anterior'])->assertValid()->assertRedirect();
    $id = DB::table('suppliers')->sole()->id;
    $this->get('/inventario?tab=suppliers')->assertInertia(fn (Page $page) => $page
        ->where('rows.suppliers.0.owner_position_id', null)->where('rows.suppliers.0.custodian_position_id', null));
    $position = DB::table('positions')->insertGetId(['name' => 'Supervisión de prueba']);
    $this->get('/inventario?tab=suppliers')->assertInertia(fn (Page $page) => $page
        ->has('companies', 0)->where('positions.0.id', $position));
    $custodian = DB::table('positions')->insertGetId(['name' => 'Custodia de prueba']);
    $both = ['owner_position_id' => $position, 'custodian_position_id' => $custodian];
    $this->patch("/inventario/proveedores/$id", ['revision' => 1] + $both)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('suppliers', ['id' => $id, 'revision' => 2, 'name' => 'Proveedor anterior',
        'legal_name' => null, 'trade_name' => null] + $both);
    $this->patchJson("/inventario/proveedores/$id", ['revision' => 2])->assertInvalid('legal_name');
    $this->patchJson("/inventario/proveedores/$id", ['revision' => 2, 'legal_name' => null, 'trade_name' => null,
        'owner_position_id' => $position])->assertInvalid('legal_name');
    $this->assertDatabaseHas('suppliers', ['id' => $id, 'revision' => 2] + $both);
});

it('guarda ambos cargos, mantiene los omitidos y registra las sustituciones y bajas sin tocar servicios o contratos', function () {
    $owner = DB::table('positions')->insertGetId(['name' => 'Supervisión de prueba']);
    $custodian = DB::table('positions')->insertGetId(['name' => 'Operación de prueba']);
    $initial = ['legal_name' => 'Entidad de ensayo', 'trade_name' => 'Marca inicial',
        'owner_position_id' => $owner, 'custodian_position_id' => $custodian];
    $this->post('/inventario/suppliers', $initial)->assertValid()->assertRedirect();
    $id = DB::table('suppliers')->sole()->id;
    $url = "/inventario/proveedores/$id";
    $this->get('/inventario?tab=suppliers')->assertInertia(fn (Page $page) => $page
        ->where('rows.suppliers.0.owner_position_id', $owner)->where('rows.suppliers.0.custodian_position_id', $custodian)
        ->where("nodes.suppliers:$id.owner_position_id", $owner)->where("nodes.suppliers:$id.custodian_position_id", $custodian));
    $created = DB::table('audit_events')->where('event', 'inventory.created')->where('object_type', 'suppliers')->sole();
    expect(json_decode($created->changes, true, flags: JSON_THROW_ON_ERROR))
        ->toMatchArray(['owner_position_id' => $owner, 'custodian_position_id' => $custodian]);

    $company = DB::table('companies')->insertGetId(['name' => 'Empresa de prueba', 'country' => 'CL']);
    $service = ['company_id' => $company, 'supplier_id' => $id, 'owner_position_id' => $owner, 'service' => 'Soporte'];
    DB::table('supplier_services')->insert($service);
    DB::table('contracts')->insert($service + ['criticality' => 'Alta', 'starts_on' => '2026-01-01', 'evaluation' => 'Revisión']);
    $this->patch($url, ['revision' => 1, 'trade_name' => 'Marca actual'])->assertValid()->assertRedirect();
    $before = ['revision' => 2, 'trade_name' => 'Marca actual'] + $initial;
    $this->assertDatabaseHas('suppliers', ['id' => $id] + $before);
    $replacement = DB::table('positions')->insertGetId(['name' => 'Dirección de prueba']);
    $this->patch($url, ['revision' => 2, 'owner_position_id' => $replacement])->assertValid()->assertRedirect();
    $after = ['revision' => 3, 'owner_position_id' => $replacement] + $before;
    $event = DB::table('audit_events')->where('event', 'supplier.identity.updated')->latest('id')->first();
    expect($event->user_id)->toBe($this->officer->id)
        ->and(json_decode($event->changes, true, flags: JSON_THROW_ON_ERROR))->toEqual(['before' => $before, 'after' => $after]);
    $this->patch($url, ['revision' => 3, 'custodian_position_id' => null])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('suppliers', ['id' => $id, 'revision' => 4, 'custodian_position_id' => null] + $after);
    $this->patch($url, ['revision' => 4, 'owner_position_id' => '', 'custodian_position_id' => $owner])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('suppliers', ['id' => $id, 'revision' => 5, 'owner_position_id' => null, 'custodian_position_id' => $owner]);
    $this->assertDatabaseHas('supplier_services', $service);
    $this->assertDatabaseHas('contracts', $service);
});

it('rechaza cargos inexistentes, ediciones obsoletas y la reasignación de empresa', function () {
    $position = DB::table('positions')->insertGetId(['name' => 'Supervisión de prueba']);
    $id = DB::table('suppliers')->insertGetId(['name' => 'Prestador anterior']);
    $url = "/inventario/proveedores/$id";
    foreach (['owner_position_id', 'custodian_position_id'] as $field) {
        $this->postJson('/inventario/suppliers', ['name' => 'Alta inválida', $field => 999999])->assertInvalid($field);
        $this->patchJson($url, ['revision' => 1, 'trade_name' => 'Otro', $field => 999999])->assertInvalid($field);
    }
    $this->patchJson($url, ['revision' => 2, 'trade_name' => 'Otro', 'owner_position_id' => $position])->assertInvalid('revision');
    $this->post("/inventario/suppliers/$id/reasignar", [
        'field' => 'owner_position_id', 'previous_id' => null, 'new_id' => $position,
    ])->assertNotFound();
    $this->assertDatabaseCount('suppliers', 1)->assertDatabaseHas('suppliers', ['id' => $id, 'revision' => 1,
        'owner_position_id' => null, 'custodian_position_id' => null]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'supplier.identity.updated']);
});

it('limita los cargos al proveedor visible y exige autorización corporativa para crear o editar', function () {
    $company = DB::table('companies')->insertGetId(['name' => 'Empresa de prueba', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'Custodia de prueba']);
    $serviceOwner = DB::table('positions')->insertGetId(['name' => 'Supervisión del servicio']);
    $hidden = DB::table('positions')->insertGetId(['name' => 'Cargo ajeno']);
    $id = DB::table('suppliers')->insertGetId(['name' => 'Proveedor visible']);
    $other = DB::table('suppliers')->insertGetId(['name' => 'Proveedor ajeno']);
    $this->patch("/inventario/proveedores/$id", ['revision' => 1, 'custodian_position_id' => $position])->assertValid();
    $this->patch("/inventario/proveedores/$other", ['revision' => 1, 'owner_position_id' => $hidden])->assertValid();
    DB::table('supplier_services')->insert(['supplier_id' => $id, 'company_id' => $company,
        'service' => 'Soporte', 'owner_position_id' => $serviceOwner]);
    $reader = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'action' => 'view', 'resource' => 'inventory',
        'company_id' => $company, 'status' => 'granted', 'reason' => 'Lectura de ejercicio', 'starts_at' => now()->subDay(),
    ]);
    $this->actingAs($reader)->get('/inventario?tab=suppliers')->assertInertia(fn (Page $page) => $page
        ->has('rows.suppliers', 1)->where('rows.suppliers.0.custodian_position_id', $position)
        ->has('positions', 2)->where('positions.0.id', $position)->where('positions.1.id', $serviceOwner));
    $this->post('/inventario/suppliers', ['name' => 'Alta prohibida', 'owner_position_id' => $position])->assertForbidden();
    $this->patch("/inventario/proveedores/$id", ['revision' => 2, 'custodian_position_id' => null])->assertForbidden();
    $this->assertDatabaseCount('suppliers', 2)->assertDatabaseHas('suppliers', ['id' => $id, 'revision' => 2, 'custodian_position_id' => $position]);
});
