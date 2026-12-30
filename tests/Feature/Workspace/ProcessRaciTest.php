<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

/** @return array{record: array{company_id: int, owner_position_id: int, name: string}, owner: int, custodian: int} */
function processRaciFixture(): array
{
    $company = DB::table('companies')->insertGetId(['name' => 'Filial experimental', 'country' => 'CL']);
    $owner = DB::table('positions')->insertGetId(['name' => 'Dirección de operaciones']);
    $custodian = DB::table('positions')->insertGetId(['name' => 'Operación del proceso']);

    return ['record' => ['company_id' => $company, 'owner_position_id' => $owner, 'name' => 'Proceso de ejercicio'],
        'owner' => $owner, 'custodian' => $custodian];
}

beforeEach(function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
});

it('registra ambos cargos y publica las sugerencias para asignar el proceso en la RACI', function () {
    ['record' => $record, 'owner' => $owner, 'custodian' => $custodian] = processRaciFixture();
    $this->post('/inventario/processes', $record + ['custodian_position_id' => $custodian])->assertValid();
    $id = DB::table('processes')->where('name', $record['name'])->sole()->id;
    $this->get('/inventario?tab=processes')->assertInertia(fn (Page $page) => $page
        ->where('rows.processes.0.owner_position_id', $owner)
        ->where('rows.processes.0.custodian_position_id', $custodian));
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page->where('resources.processes.0', [
        'id' => $id, ...$record, 'custodian_position_id' => $custodian,
    ]));
});

it('mantiene la RACI registrada al asignar custodia a un proceso anterior', function () {
    ['record' => $record, 'owner' => $owner, 'custodian' => $custodian] = processRaciFixture();
    $id = DB::table('processes')->insertGetId($record);
    $activity = [
        'type' => 'processes', 'resource_id' => $id, 'activity' => 'Verificar el proceso',
        'responsible_position_id' => $owner, 'accountable_position_id' => $owner,
        'consulted_position_id' => $custodian, 'informed_position_id' => $owner,
    ];
    $update = ['field' => 'custodian_position_id', 'previous_id' => null, 'new_id' => $custodian];
    $this->post('/organizacion/raci', $activity)->assertValid();
    $this->post("/inventario/processes/$id/reasignar", $update)->assertValid();
    $this->post("/inventario/processes/$id/reasignar", $update)->assertInvalid('previous_id');
    $this->assertDatabaseHas('processes', $record + ['custodian_position_id' => $custodian]);
    $this->assertDatabaseHas('raci', $activity + ['ends_at' => null]);
    $this->assertDatabaseHas('audit_events', ['event' => 'inventory.reassigned', 'object_type' => 'processes', 'object_id' => (string) $id]);

    $reader = User::factory()->create();
    $this->actingAs($reader)->post('/organizacion/raci', $activity)->assertForbidden();
    $this->post("/inventario/processes/$id/reasignar", $update)->assertNotFound();
});
