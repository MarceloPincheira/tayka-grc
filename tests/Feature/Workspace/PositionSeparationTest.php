<?php

use App\Models\User;
use App\Workspace\Actions\InventoryRegistration;
use App\Workspace\Data\InventoryReassignmentData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Filial de ensayo', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Dirección de ensayo']);
    $this->custodianPosition = DB::table('positions')->insertGetId(['name' => 'Operaciones de ensayo']);
});

it('rechaza la creación con un único cargo que asuma propiedad y custodia', function (string $type) {
    $input = ['name' => 'Ficha de prueba', 'company_id' => $this->company, 'owner_position_id' => $this->position,
        'custodian_position_id' => (string) $this->position, 'kind' => 'Sistema', 'sensitivity' => 'Interna', 'criticality' => 'Alta'];
    $this->postJson("/inventario/$type", $input)->assertInvalid('custodian_position_id')->assertSee('cargos distintos');
    $this->assertDatabaseCount($type, 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'inventory.created', 'object_type' => $type]);
})->with(['assets', 'processes', 'suppliers']);

it('contrasta cada reasignación con el otro cargo y permite corregir conflictos anteriores', function (string $type) {
    $initial = ['company_id' => $this->company, 'name' => 'Ficha de ensayo',
        'owner_position_id' => $this->position, 'custodian_position_id' => $this->custodianPosition];
    $id = DB::table($type)->insertGetId($initial);
    $url = "/inventario/$type/$id/reasignar";
    $ownerChange = ['field' => 'owner_position_id', 'previous_id' => $this->position, 'new_id' => $this->custodianPosition];
    $custodyChange = ['field' => 'custodian_position_id', 'previous_id' => $this->custodianPosition, 'new_id' => $this->position];
    foreach ([$ownerChange, $custodyChange] as $change) {
        $this->postJson($url, $change)->assertInvalid('new_id')->assertSee('cargos distintos');
    }
    $this->assertDatabaseHas($type, $initial)->assertDatabaseMissing('audit_events', ['event' => 'inventory.reassigned']);
    DB::table($type)->where('id', $id)->update(['custodian_position_id' => $this->position]);
    $this->post($url, ['field' => 'custodian_position_id'] + $ownerChange)->assertValid()->assertRedirect();
    $this->assertDatabaseHas($type, $initial)->assertDatabaseHas('audit_events', ['event' => 'inventory.reassigned']);
})->with(['assets', 'processes']);

it('impide elegir al custodio como propietario en un lote de activos', function () {
    $base = ['company_id' => $this->company, 'owner_position_id' => $this->position];
    $first = DB::table('assets')->insertGetId(['name' => 'Servidor de ensayo'] + $base);
    $second = DB::table('assets')->insertGetId(['name' => 'Estación de ensayo', 'custodian_position_id' => $this->custodianPosition] + $base);
    $this->postJson('/espacio/lote', ['ids' => [$first, $second], 'position' => $this->custodianPosition])
        ->assertInvalid('position')->assertSee('cargos distintos');
    expect(DB::table('assets')->where($base)->count())->toBe(2);
});

it('valida los dos valores previos y la pareja final antes de actualizar un activo', function () {
    $initial = ['company_id' => $this->company, 'name' => 'Archivo de ensayo',
        'owner_position_id' => $this->position, 'custodian_position_id' => $this->custodianPosition];
    $id = DB::table('assets')->insertGetId($initial);
    $other = DB::table('positions')->insertGetId(['name' => 'Segundo custodio de ensayo']);
    $action = app(InventoryRegistration::class);
    $owner = new InventoryReassignmentData('owner_position_id', $this->position, $other);
    $outdated = new InventoryReassignmentData('custodian_position_id', $other, $this->position);
    $duplicate = new InventoryReassignmentData('custodian_position_id', $this->custodianPosition, $other);
    expect(fn () => $action->reassignPair($this->officer, $id, $owner, $outdated))
        ->toThrow(ValidationException::class, 'La responsabilidad cambió');
    expect(fn () => $action->reassignPair($this->officer, $id, $owner, $duplicate))
        ->toThrow(ValidationException::class, 'cargos distintos');
    $this->assertDatabaseHas('assets', $initial)->assertDatabaseMissing('audit_events', ['event' => 'inventory.reassigned']);

    $action->reassignPair(
        $this->officer, $id,
        new InventoryReassignmentData('owner_position_id', $this->position, $this->custodianPosition),
        new InventoryReassignmentData('custodian_position_id', $this->custodianPosition, $this->position),
    );
    $this->assertDatabaseHas('assets', ['id' => $id, 'owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position]);
    $events = DB::table('audit_events')->where(['event' => 'inventory.reassigned', 'object_type' => 'assets',
        'object_id' => (string) $id, 'user_id' => $this->officer->id])->orderBy('id')->pluck('changes');
    expect($events->map(fn ($value) => json_decode($value, true, flags: JSON_THROW_ON_ERROR))->pluck('new_id', 'field')->all())
        ->toBe(['owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position]);
});

it('valida la pareja resultante incluso con un solo campo y conserva las fichas de proveedor anteriores', function () {
    $initial = ['name' => 'Proveedor de ensayo', 'owner_position_id' => $this->position, 'custodian_position_id' => $this->custodianPosition];
    $id = DB::table('suppliers')->insertGetId($initial);
    $url = "/inventario/proveedores/$id";
    foreach (['owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position] as $field => $value) {
        $this->patchJson($url, ['revision' => 1, $field => $value])->assertInvalid($field)->assertSee('cargos distintos');
    }
    $this->assertDatabaseHas('suppliers', ['revision' => 1] + $initial)
        ->assertDatabaseMissing('audit_events', ['event' => 'supplier.identity.updated']);
    DB::table('suppliers')->where('id', $id)->update(['custodian_position_id' => $this->position]);
    $this->patch($url, ['revision' => 1, 'trade_name' => 'Marca de ensayo'])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('suppliers', ['revision' => 2, 'trade_name' => 'Marca de ensayo',
        'custodian_position_id' => $this->position] + $initial);
    $this->patchJson($url, ['revision' => 2, 'owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->custodianPosition])
        ->assertInvalid('custodian_position_id');
    $this->patch($url, ['revision' => 2, 'custodian_position_id' => null])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('suppliers', ['revision' => 3, 'custodian_position_id' => null] + $initial);
});
