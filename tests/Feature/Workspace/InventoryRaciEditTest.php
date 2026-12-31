<?php

use App\Identity\Queries\PositionVacancies;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Empresa de ensayo', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Dirección de ensayo']);
    $this->custodianPosition = DB::table('positions')->insertGetId(['name' => 'Operación de ensayo']);
    $this->base = ['owner_position_id' => $this->position, 'custodian_position_id' => $this->custodianPosition];
    $this->previousPositions = ['previous_owner_position_id' => $this->position, 'previous_custodian_position_id' => $this->custodianPosition];
    $this->emptyPositions = ['previous_owner_position_id' => null, 'previous_custodian_position_id' => null];
});

it('asigna e intercambia los dos cargos desde la matriz sin modificar la ficha restante ni las actividades', function (string $type) {
    $record = ['name' => 'Ficha de prueba'] + ($type === 'suppliers' ? ['trade_name' => 'Marca de prueba'] : ['company_id' => $this->company]);
    $id = DB::table($type)->insertGetId($record);
    $activity = ['type' => $type, 'resource_id' => $id, 'activity' => 'Revisar respaldo',
        'responsible_position_id' => $this->custodianPosition, 'accountable_position_id' => $this->position,
        'consulted_position_id' => $this->position, 'informed_position_id' => $this->custodianPosition];
    $this->post('/organizacion/raci', $activity)->assertValid()->assertRedirect();
    $history = DB::table('raci')->sole();
    $url = "/organizacion/raci/inventario/$type/$id";
    $this->from('/organizacion?tab=raci')->patch($url, $this->base + $this->emptyPositions + [
        'name' => 'Cambio no solicitado', 'trade_name' => 'Otra marca', 'user_id' => 999999,
    ])->assertValid()->assertRedirect('/organizacion?tab=raci')->assertSessionHas('success');
    $this->assertDatabaseHas($type, ['id' => $id] + $record + $this->base);
    $swapped = ['owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position];
    $this->patch($url, $swapped + $this->previousPositions)->assertValid()->assertRedirect();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->has("resources.$type", 1)->where("resources.$type.0.owner_position_id", $this->custodianPosition)
        ->where("resources.$type.0.custodian_position_id", $this->position));
    $this->get("/inventario?tab=$type")->assertInertia(fn (Page $page) => $page
        ->where("rows.$type.0.owner_position_id", $this->custodianPosition)->where("rows.$type.0.custodian_position_id", $this->position));
    expect(DB::table('raci')->sole())->toEqual($history);
    $events = DB::table('audit_events')->where(['object_type' => $type, 'object_id' => (string) $id, 'user_id' => $this->officer->id]);
    expect($events->where('event', $type === 'suppliers' ? 'supplier.identity.updated' : 'inventory.reassigned')->count())
        ->toBe($type === 'suppliers' ? 2 : 4);
})->with(['assets', 'processes', 'suppliers']);

it('permite retirar solo las asignaciones opcionales y conserva las prestaciones del proveedor', function () {
    $record = ['name' => 'Ficha de ensayo', 'company_id' => $this->company] + $this->base;
    $asset = DB::table('assets')->insertGetId($record);
    $process = DB::table('processes')->insertGetId($record);
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de ensayo', 'revision' => 6] + $this->base);
    $service = ['supplier_id' => $supplier, 'company_id' => $this->company, 'service' => 'Soporte', 'owner_position_id' => $this->position];
    DB::table('supplier_services')->insert($service);
    DB::table('contracts')->insert($service + ['criticality' => 'Alta', 'starts_on' => '2026-01-01', 'evaluation' => 'Pendiente']);
    $clear = ['owner_position_id' => null, 'custodian_position_id' => null] + $this->previousPositions;
    $this->patchJson("/organizacion/raci/inventario/assets/$asset", $clear)->assertInvalid(['owner_position_id', 'custodian_position_id']);
    $this->patchJson("/organizacion/raci/inventario/processes/$process", $clear)->assertInvalid('owner_position_id');
    $this->patch("/organizacion/raci/inventario/processes/$process", ['owner_position_id' => $this->position] + $clear)->assertValid()->assertRedirect();
    $this->patch("/organizacion/raci/inventario/suppliers/$supplier", $clear)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('assets', $record)
        ->assertDatabaseHas('processes', ['custodian_position_id' => null] + $record)
        ->assertDatabaseHas('suppliers', ['id' => $supplier, 'owner_position_id' => null, 'custodian_position_id' => null, 'revision' => 7])
        ->assertDatabaseHas('supplier_services', $service)->assertDatabaseHas('contracts', $service);
});

it('contrasta los dos valores anteriores y rechaza datos incompletos o inválidos sin cambios parciales', function (string $type) {
    $record = ['name' => 'Ficha de prueba'] + $this->base + ($type === 'suppliers' ? ['revision' => 1] : ['company_id' => $this->company]);
    $id = DB::table($type)->insertGetId($record);
    $url = "/organizacion/raci/inventario/$type/$id";
    $other = DB::table('positions')->insertGetId(['name' => 'Otro cargo']);
    foreach (['owner_position_id', 'custodian_position_id'] as $field) {
        $opposite = $field === 'owner_position_id' ? 'custodian_position_id' : 'owner_position_id';
        $payload = [$opposite => $other] + $this->base + $this->previousPositions;
        $this->patchJson($url, ["previous_$field" => null] + $payload)->assertInvalid("previous_$field");
        $this->patchJson($url, [$field => 999999] + $payload)->assertInvalid($field);
        unset($payload["previous_$field"]);
        $this->patchJson($url, $payload)->assertInvalid("previous_$field");
    }
    $this->patchJson($url, ['custodian_position_id' => $this->position] + $this->base + $this->previousPositions)
        ->assertInvalid('custodian_position_id')->assertSee('cargos distintos');
    $this->assertDatabaseHas($type, $record)->assertDatabaseMissing('audit_events', ['event' => 'inventory.reassigned'])
        ->assertDatabaseMissing('audit_events', ['event' => 'supplier.identity.updated']);
})->with(['assets', 'processes', 'suppliers']);

it('exige al OSI aunque haya permisos de inventario y rechaza recursos ajenos a la matriz', function () {
    $id = DB::table('assets')->insertGetId(['name' => 'Ficha de ensayo', 'company_id' => $this->company]);
    $payload = $this->base + $this->emptyPositions + ['user_id' => $this->officer->id,
        'consulted_position_id' => $this->position, 'previous_consulted_position_id' => null];
    $this->patchJson("/organizacion/raci/inventario/services/$id", $payload)->assertNotFound();
    $this->patchJson('/organizacion/raci/inventario/suppliers/999999', $payload)->assertNotFound();
    $tech = User::factory()->create()->assignRole('tecnico');
    rbacGrant($tech, 'assets.reassign', $this->company);
    $this->actingAs($tech)->patchJson("/organizacion/raci/inventario/assets/$id", $payload)->assertForbidden();
    $this->actingAs(User::factory()->create())->patchJson("/organizacion/raci/inventario/assets/$id", $payload)->assertForbidden();
    $this->assertDatabaseHas('assets', ['id' => $id, 'owner_position_id' => null, 'custodian_position_id' => null]);
});

it('guarda consulta e información por ficha y permite retirarlas sin alterar el resto del reparto', function (string $type) {
    $scope = $type === 'suppliers' ? ['revision' => 1, 'trade_name' => 'Marca reservada'] : ['company_id' => $this->company];
    $id = DB::table($type)->insertGetId(['name' => 'Ficha de ensayo'] + $scope + $this->base);
    $url = "/organizacion/raci/inventario/$type/$id";
    $consulted = DB::table('positions')->insertGetId(['name' => 'Consulta técnica']);
    $informed = DB::table('positions')->insertGetId(['name' => 'Comunicaciones']);
    $additional = ['consulted_position_id' => $consulted, 'informed_position_id' => $informed];
    $initial = ['previous_consulted_position_id' => null, 'previous_informed_position_id' => null];
    $this->patch($url, $this->base + $this->previousPositions + $additional + $initial)->assertRedirect()->assertValid();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->has("resources.$type", 1)->where("resources.$type.0.consulted_position_id", $consulted)
        ->where("resources.$type.0.informed_position_id", $informed)->where('raci', []));
    foreach ($additional as $position) {
        $vacancy = PositionVacancies::get()->where('position_id', $position)->sole();
        expect($vacancy->company_id)->toBe($scope['company_id'] ?? null);
    }
    $events = DB::table('audit_events')->where(['object_type' => $type, 'object_id' => (string) $id, 'user_id' => $this->officer->id]);
    if ($type === 'suppliers') {
        $this->assertDatabaseHas($type, ['id' => $id, 'revision' => 2]);
        $changes = json_decode($events->where('event', 'supplier.identity.updated')->sole()->changes, true, flags: JSON_THROW_ON_ERROR);
        expect($changes['before'])->toMatchArray(['consulted_position_id' => null, 'informed_position_id' => null])
            ->and($changes['after'])->toMatchArray($additional);
        foreach (['before', 'after'] as $state) {
            $this->assertArrayNotHasKey('legal_name', $changes[$state]);
            $this->assertArrayNotHasKey('trade_name', $changes[$state]);
        }
    } else {
        $changes = $events->where('event', 'inventory.reassigned')->pluck('changes')
            ->map(fn ($entry) => json_decode($entry, true, flags: JSON_THROW_ON_ERROR))->keyBy('field');
        foreach ($additional as $field => $value) {
            expect($changes[$field])->toMatchArray(['previous_id' => null, 'new_id' => $value]);
        }
    }
    $swap = ['owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position];
    $this->patch($url, $swap + $this->previousPositions)->assertRedirect()->assertValid();
    $this->assertDatabaseHas($type, ['id' => $id] + $swap + $additional);
    $current = $swap + ['previous_owner_position_id' => $this->custodianPosition, 'previous_custodian_position_id' => $this->position];
    $this->patch($url, $current + ['consulted_position_id' => null, 'previous_consulted_position_id' => $consulted])
        ->assertRedirect()->assertValid();
    $this->assertDatabaseHas($type, ['id' => $id, 'consulted_position_id' => null, 'informed_position_id' => $informed] + $swap);
    $this->patch($url, $current + ['informed_position_id' => null, 'previous_informed_position_id' => $informed])
        ->assertRedirect()->assertValid();
    $this->assertDatabaseHas($type, ['id' => $id, 'consulted_position_id' => null, 'informed_position_id' => null] + $swap);
    $this->assertDatabaseCount('raci', 0);
})->with(['assets', 'processes', 'suppliers']);

it('rechaza la edición parcial, desactualizada o inválida de consulta e información de forma atómica', function (string $type) {
    $record = ['name' => 'Ficha de prueba'] + $this->base + ($type === 'suppliers' ? ['revision' => 1] : ['company_id' => $this->company]);
    $id = DB::table($type)->insertGetId($record);
    $url = "/organizacion/raci/inventario/$type/$id";
    $swap = ['owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position] + $this->previousPositions;
    foreach (['consulted_position_id', 'informed_position_id'] as $field) {
        $previous = "previous_$field";
        $this->patchJson($url, $swap + [$field => null])->assertInvalid($previous);
        $this->patchJson($url, $swap + [$previous => null])->assertInvalid($field);
        $this->patchJson($url, $swap + [$field => 999999, $previous => null])->assertInvalid($field);
        $this->patchJson($url, $swap + [$field => null, $previous => $this->position])->assertInvalid($previous);
    }
    $this->assertDatabaseHas($type, $record)->assertDatabaseMissing('audit_events', ['event' => 'inventory.reassigned'])
        ->assertDatabaseMissing('audit_events', ['event' => 'supplier.identity.updated']);
})->with(['assets', 'processes', 'suppliers']);

it('activa y retira la información general sin asignar un cargo ficticio ni crear vacantes o actividades', function (string $type) {
    $scope = $type === 'suppliers' ? ['revision' => 1] : ['company_id' => $this->company];
    $id = DB::table($type)->insertGetId(['name' => 'Ficha de ensayo'] + $scope + $this->base);
    $other = DB::table('positions')->insertGetId(['name' => 'Cargo adicional']);
    $url = "/organizacion/raci/inventario/$type/$id";
    $single = ['informed_position_id' => null, 'previous_informed_position_id' => null];
    $all = ['inform_all_others' => true, 'previous_inform_all_others' => false];
    $base = $this->base + $this->previousPositions;
    $this->patch($url, $all + $single + $base)->assertRedirect()->assertValid();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.inform_all_others", true)->where("resources.$type.0.informed_position_id", null)
        ->has("resources.$type", 1)->where('raci', []));
    expect(PositionVacancies::get()->where('position_id', $other))->toBeEmpty();
    $events = DB::table('audit_events')->where(['object_type' => $type, 'object_id' => (string) $id, 'user_id' => $this->officer->id]);
    $audit = json_decode($events->sole()->changes, true, flags: JSON_THROW_ON_ERROR);
    if ($type === 'suppliers') {
        expect($audit['before']['inform_all_others'])->toBeFalse()->and($audit['after']['inform_all_others'])->toBeTrue();
        $this->assertDatabaseHas($type, ['id' => $id, 'revision' => 2]);
    } else {
        expect($audit)->toMatchArray(['field' => 'inform_all_others', 'before' => false, 'after' => true]);
    }
    $this->patch($url, $base)->assertValid();
    $this->patch($url, ['previous_inform_all_others' => true] + $all + $single + $base)->assertValid();
    expect($events->count())->toBe(1);
    $this->assertDatabaseHas($type, ['id' => $id, 'inform_all_others' => true]);
    $this->patch($url, ['inform_all_others' => false, 'previous_inform_all_others' => true] + $single + $base)->assertValid()->assertRedirect();
    $this->assertDatabaseHas($type, ['id' => $id, 'inform_all_others' => false, 'informed_position_id' => null]);
    expect($events->count())->toBe(2);
    $this->patch($url, ['informed_position_id' => $other] + $single + $base)->assertValid();
    $this->patch($url, ['previous_informed_position_id' => $other] + $all + $single + $base)->assertValid();
    $this->assertDatabaseHas($type, ['id' => $id, 'inform_all_others' => true, 'informed_position_id' => null]);
    $this->patch($url, ['inform_all_others' => false, 'previous_inform_all_others' => true,
        'informed_position_id' => $other] + $single + $base)->assertValid();
    $this->assertDatabaseHas($type, ['id' => $id, 'inform_all_others' => false, 'informed_position_id' => $other]);
})->with(['assets', 'processes', 'suppliers']);

it('protege la información general frente a ediciones simultáneas, incompletas o sin autorización', function (string $type) {
    $scope = $type === 'suppliers' ? ['revision' => 1] : ['company_id' => $this->company];
    $id = DB::table($type)->insertGetId(['name' => 'Ficha de ensayo'] + $scope + $this->base);
    $url = "/organizacion/raci/inventario/$type/$id";
    $swap = ['owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position] + $this->previousPositions;
    $payload = ['inform_all_others' => true, 'previous_inform_all_others' => false,
        'informed_position_id' => null, 'previous_informed_position_id' => null];
    foreach (array_keys($payload) as $key) {
        $this->patchJson($url, $swap + array_diff_key($payload, [$key => true]))->assertInvalid($key);
    }
    $this->patchJson($url, $swap + ['inform_all_others' => 'all'] + $payload)->assertInvalid('inform_all_others');
    $this->patchJson($url, $swap + ['informed_position_id' => $this->position] + $payload)->assertInvalid('informed_position_id');
    $this->patch($url, $payload + $this->base + $this->previousPositions)->assertValid();
    $this->patchJson($url, $swap + ['inform_all_others' => false] + $payload)->assertInvalid('previous_inform_all_others');
    $this->patchJson($url, $swap + ['informed_position_id' => $this->position, 'previous_informed_position_id' => null])
        ->assertInvalid('previous_inform_all_others');
    $this->actingAs(User::factory()->create()->assignRole('tecnico'))->patchJson($url, $swap + [
        'inform_all_others' => false, 'previous_inform_all_others' => true,
    ] + $payload)->assertForbidden();
    $this->assertDatabaseHas($type, ['id' => $id, 'inform_all_others' => true, 'informed_position_id' => null] + $this->base);
})->with(['assets', 'processes', 'suppliers']);
