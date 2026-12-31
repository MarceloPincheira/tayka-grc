<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-07-15 12:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Dirección de prueba']);
    $this->custodianPosition = DB::table('positions')->insertGetId(['name' => 'Operaciones de prueba']);
});

it('incluye activos con ambos cargos, con uno o sin ellos sin convertir cuentas en cargos', function () {
    $asset = ['company_id' => $this->company, 'owner_position_id' => $this->position, 'custodian_position_id' => $this->custodianPosition];
    $complete = DB::table('assets')->insertGetId(['name' => 'Archivo', 'sensitivity' => 'Reservada'] + $asset);
    $partial = DB::table('assets')->insertGetId(['name' => 'Equipo', 'custodian_position_id' => null] + $asset);
    $empty = DB::table('assets')->insertGetId(['name' => 'Terminal', 'company_id' => $this->company,
        'owner_id' => $this->officer->id, 'custodian_id' => $this->officer->id]);

    $extra = [
        'consulted_position_id' => null, 'informed_position_id' => null, 'inform_all_others' => false,
        'consulted_position_ids' => [], 'informed_position_ids' => [], 'excluded_position_ids' => [],
    ];
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where('resources.assets', [
            ['id' => $complete, 'name' => 'Archivo'] + $asset + $extra,
            ['id' => $partial, 'name' => 'Equipo', 'custodian_position_id' => null] + $asset + $extra,
            ['id' => $empty, 'name' => 'Terminal', 'company_id' => $this->company, 'owner_position_id' => null, 'custodian_position_id' => null] + $extra,
        ])->where('raci', []));
    $this->assertDatabaseCount('raci', 0);
});

it('refleja la reasignación del inventario sin crear ni modificar las versiones manuales', function () {
    $id = DB::table('assets')->insertGetId(['name' => 'Servidor de prueba', 'company_id' => $this->company,
        'owner_position_id' => $this->position, 'custodian_position_id' => $this->position]);
    $activity = ['type' => 'assets', 'resource_id' => $id, 'activity' => 'Validar disponibilidad',
        'responsible_position_id' => $this->position, 'accountable_position_id' => $this->custodianPosition,
        'consulted_position_id' => $this->custodianPosition, 'informed_position_id' => $this->position];
    $this->post('/organizacion/raci', $activity)->assertValid()->assertRedirect();
    $this->travel(1)->minute();
    $this->post('/organizacion/raci', ['previous_id' => DB::table('raci')->sole()->id, 'consulted_position_id' => $this->position] + $activity)->assertValid()->assertRedirect();
    $history = DB::table('raci')->orderBy('id')->get();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where('resources.assets.0.owner_position_id', $this->position)
        ->where('resources.assets.0.custodian_position_id', $this->position));

    $this->post("/inventario/assets/$id/reasignar", [
        'field' => 'custodian_position_id', 'previous_id' => $this->position, 'new_id' => $this->custodianPosition,
    ])->assertValid()->assertRedirect();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->has('resources.assets', 1)->where('resources.assets.0.custodian_position_id', $this->custodianPosition)
        ->has('raci', 2)->where('raci.0.responsible_position_id', $this->position)->where('raci.0.ends_at', null));
    expect(DB::table('raci')->orderBy('id')->get())->toEqual($history);
});

it('incluye una vez cada proveedor con cargos propios independientes de servicios y contratos', function () {
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Empresa de soporte']);
    $other = DB::table('suppliers')->insertGetId(['name' => 'Proveedor sin asignar']);
    $service = ['supplier_id' => $supplier, 'company_id' => $this->company, 'service' => 'Soporte',
        'owner_position_id' => $this->position, 'evaluation' => 'Evaluación interna'];
    DB::table('supplier_services')->insert($service);
    DB::table('contracts')->insert(['service' => 'Respaldo', 'criticality' => 'Alta', 'starts_on' => '2026-07-15'] + $service);
    $extra = [
        'owner_position_id' => null, 'custodian_position_id' => null,
        'consulted_position_id' => null, 'informed_position_id' => null, 'inform_all_others' => false,
        'consulted_position_ids' => [], 'informed_position_ids' => [], 'excluded_position_ids' => [],
    ];
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where('resources.suppliers', [
            ['id' => $supplier, 'name' => 'Empresa de soporte'] + $extra,
            ['id' => $other, 'name' => 'Proveedor sin asignar'] + $extra,
        ]));

    $this->patch("/inventario/proveedores/$supplier", ['revision' => 1,
        'owner_position_id' => $this->custodianPosition, 'custodian_position_id' => $this->position,
    ])->assertValid()->assertRedirect();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->has('resources.suppliers', 2)
        ->where('resources.suppliers.0.owner_position_id', $this->custodianPosition)
        ->where('resources.suppliers.0.custodian_position_id', $this->position)
        ->where('raci', []));
    $this->assertDatabaseCount('raci', 0);
});

it('incluye las vacantes del proveedor en el grupo sin inferir una empresa usuaria', function () {
    $this->post('/inventario/suppliers', ['name' => 'Proveedor de ejercicio', 'owner_position_id' => $this->position,
        'custodian_position_id' => $this->custodianPosition])->assertValid()->assertRedirect();
    $this->get('/organizacion?tab=reasignacion')->assertInertia(fn (Page $page) => $page
        ->has('vacancies', 2)->where('vacancies.0.company_id', null)->where('vacancies.1.company_id', null)
        ->where('vacancies.0.position_id', $this->position)->where('vacancies.1.position_id', $this->custodianPosition));
});

it('reserva las responsabilidades del inventario al oficial incluso desde la pestaña RACI', function () {
    DB::table('assets')->insert(['name' => 'Servidor de prueba', 'company_id' => $this->company, 'owner_position_id' => $this->position]);
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Empresa de soporte']);
    DB::table('supplier_services')->insert(['supplier_id' => $supplier, 'company_id' => $this->company,
        'service' => 'Soporte', 'owner_position_id' => $this->position]);
    $this->actingAs(User::factory()->create()->assignRole('tecnico'))->get('/organizacion?tab=raci')
        ->assertInertia(fn (Page $page) => $page->where('functional', false)->where('resources', [])->where('raci', []));
    $this->actingAs(User::factory()->create())->get('/organizacion?tab=raci')->assertForbidden();
});

it('exige ejecución y propiedad separadas antes de crear una actividad o cerrar su versión vigente', function () {
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Entidad de prueba']);
    $activity = ['type' => 'suppliers', 'resource_id' => $supplier, 'activity' => 'Validar el servicio',
        'accountable_position_id' => $this->position, 'responsible_position_id' => $this->custodianPosition,
        'consulted_position_id' => $this->position, 'informed_position_id' => $this->custodianPosition];
    $invalid = ['accountable_position_id' => $this->custodianPosition] + $activity;
    $this->postJson('/organizacion/raci', $invalid)->assertInvalid('accountable_position_id');
    $this->assertDatabaseCount('raci', 0);
    $this->post('/organizacion/raci', $activity)->assertValid()->assertRedirect();
    $this->travel(1)->minute();
    $this->postJson('/organizacion/raci', $invalid)->assertInvalid('accountable_position_id');
    $this->assertDatabaseCount('raci', 1)->assertDatabaseHas('raci', $activity + ['ends_at' => null]);
    expect(DB::table('audit_events')->where('event', 'raci.created')->count())->toBe(1);
});

it('protege la versión manual de RACI al guardar desde otra pestaña y evita versiones idénticas', function () {
    $id = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de ensayo']);
    $activity = ['type' => 'suppliers', 'resource_id' => $id, 'activity' => 'Controlar entregas',
        'responsible_position_id' => $this->custodianPosition, 'accountable_position_id' => $this->position,
        'consulted_position_id' => $this->position, 'informed_position_id' => $this->custodianPosition];
    $this->post('/organizacion/raci', $activity)->assertValid();
    $previous = DB::table('raci')->sole()->id;
    $this->travel(1)->minute();
    $edit = ['previous_id' => $previous] + $activity;
    $this->post('/organizacion/raci', $edit)->assertValid();
    $this->assertDatabaseCount('raci', 1);
    $this->post('/organizacion/raci', ['consulted_position_id' => $this->custodianPosition] + $edit)->assertValid();
    $this->travel(1)->minute();
    foreach ([$activity, $edit] as $stale) {
        $this->postJson('/organizacion/raci', ['informed_position_id' => $this->position] + $stale)
            ->assertInvalid('previous_id');
    }
    $this->assertDatabaseCount('raci', 2)->assertDatabaseHas('raci', [
        'consulted_position_id' => $this->custodianPosition, 'ends_at' => null,
    ] + $activity);
    expect(DB::table('audit_events')->where('event', 'raci.created')->count())->toBe(2);
});
