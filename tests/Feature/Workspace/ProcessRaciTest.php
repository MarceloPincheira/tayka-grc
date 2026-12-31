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
        'consulted_position_id' => null, 'informed_position_id' => null, 'inform_all_others' => false,
        'consulted_position_ids' => [], 'informed_position_ids' => [], 'excluded_position_ids' => [],
    ]));
});

it('mantiene la RACI registrada al asignar custodia a un proceso anterior', function () {
    ['record' => $record, 'owner' => $owner, 'custodian' => $custodian] = processRaciFixture();
    $id = DB::table('processes')->insertGetId($record);
    $activity = [
        'type' => 'processes', 'resource_id' => $id, 'activity' => 'Verificar el proceso',
        'responsible_position_id' => $custodian, 'accountable_position_id' => $owner,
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

it('retira la custodia del proceso solo por solicitud explícita y refleja el cambio en la matriz', function () {
    ['record' => $record, 'owner' => $owner, 'custodian' => $custodian] = processRaciFixture();
    $id = DB::table('processes')->insertGetId($record + ['custodian_position_id' => $custodian]);
    $remove = ['field' => 'custodian_position_id', 'previous_id' => $custodian, 'new_id' => null];

    $this->post("/inventario/processes/$id/reasignar", $remove)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('processes', $record + ['id' => $id, 'custodian_position_id' => null]);
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where('resources.processes.0.owner_position_id', $owner)
        ->where('resources.processes.0.custodian_position_id', null));
    $event = DB::table('audit_events')->where([
        'event' => 'inventory.reassigned', 'object_type' => 'processes', 'object_id' => (string) $id,
    ])->sole();
    expect(json_decode($event->changes, true))->toMatchArray($remove);
});

it('rechaza omisiones, valores anteriores obsoletos, bajas obligatorias y retiradas sin permiso', function () {
    ['record' => $record, 'owner' => $owner, 'custodian' => $custodian] = processRaciFixture();
    $initial = $record + ['custodian_position_id' => $custodian];
    $id = DB::table('processes')->insertGetId($initial);
    $asset = DB::table('assets')->insertGetId($initial);
    $url = "/inventario/processes/$id/reasignar";
    $change = ['field' => 'custodian_position_id', 'previous_id' => $custodian];
    $remove = $change + ['new_id' => null];

    $this->postJson($url, $change)->assertInvalid('new_id');
    $this->postJson($url, ['previous_id' => $owner] + $remove)->assertInvalid('previous_id');
    $this->postJson($url, ['field' => 'owner_position_id', 'previous_id' => $owner, 'new_id' => null])->assertInvalid('new_id');
    $this->postJson("/inventario/assets/$asset/reasignar", $remove)->assertInvalid('new_id');
    $this->actingAs(User::factory()->create())->post($url, $remove)->assertNotFound();
    $this->assertDatabaseHas('processes', $initial);
    $this->assertDatabaseHas('assets', $initial);
    $this->assertDatabaseMissing('audit_events', ['event' => 'inventory.reassigned']);
});
