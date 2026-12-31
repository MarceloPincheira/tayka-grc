<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

const INVENTORY_ASSETS_URL = '/inventario?tab=assets';
const LEGACY_INVENTORY_PEOPLE_URL = '/inventario?tab=assets&tipo=personas';

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->person = DB::table('people')->insertGetId(['name' => 'Titular de nómina', 'contact' => 'reservado@example.test']);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Empresa de ejercicio', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Análisis']);
    $this->base = [
        'person_id' => $this->person, 'company_id' => $this->company, 'position_id' => $this->position,
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Área sintética']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Seguimiento']),
        'starts_at' => now()->subDay(),
    ];
    DB::table('assignments')->insert($this->base);
});

it('muestra cargos distintos por persona y empresa incluso sin cuenta y sin copiar su ficha', function () {
    $second = DB::table('companies')->insertGetId(['name' => 'Segunda empresa', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'Revisión']);
    $function = DB::table('functions')->insertGetId(['name' => 'Coordinación']);
    DB::table('assignments')->insert([
        ['position_id' => $position] + $this->base,
        ['function_id' => $function] + $this->base,
        ['company_id' => $second] + $this->base,
    ]);
    DB::table('assets')->insert(['company_id' => $this->company, 'name' => 'Archivo de ejercicio']);
    $this->get('/inventario')->assertInertia(fn (Page $page) => $page
        ->has('peopleAssets', 2)->has('rows.assets', 1)->where('rows.assets.0.name', 'Archivo de ejercicio')
        ->where('peopleAssets.0', ['person_id' => $this->person, 'company_id' => $this->company, 'name' => 'Titular de nómina', 'positions' => ['Análisis', 'Revisión']])
        ->where('peopleAssets.1', ['person_id' => $this->person, 'company_id' => $second, 'name' => 'Titular de nómina', 'positions' => ['Análisis']]));
    $this->assertDatabaseCount('assets', 1);
    $event = DB::table('audit_events')->where('event', 'inventory.view')->where('object_id', 'list')->sole();
    expect($event->user_id)->toBe($this->officer->id)
        ->and(json_decode($event->changes, true))->toBe(['includes_people_assets' => true])
        ->and(json_encode($event))->not->toContain('Titular', 'reservado@example.test');
});

it('refleja cambios de cargo y baja al consultar sin exponer asignaciones futuras ni terminadas', function () {
    $this->freezeSecond();
    $new = DB::table('positions')->insertGetId(['name' => 'Nuevo cargo']);
    DB::table('assignments')->update(['ends_at' => now()->addDay()]);
    DB::table('assignments')->insert(['position_id' => $new, 'starts_at' => now()->addDay()] + $this->base);
    $this->get(INVENTORY_ASSETS_URL)->assertInertia(fn (Page $page) => $page->where('peopleAssets.0.positions', ['Análisis']));
    $this->travel(1)->day();
    DB::table('people')->where('id', $this->person)->update(['name' => 'Nombre corregido']);
    $this->get(INVENTORY_ASSETS_URL)->assertInertia(fn (Page $page) => $page
        ->has('peopleAssets', 1)->where('peopleAssets.0.positions', ['Nuevo cargo'])->where('peopleAssets.0.name', 'Nombre corregido'));
    DB::table('people')->where('id', $this->person)->update(['terminated_at' => now()]);
    $this->get(INVENTORY_ASSETS_URL)->assertInertia(fn (Page $page) => $page->where('peopleAssets', []));
    $this->assertDatabaseHas('people', ['id' => $this->person]);
});

it('deniega la nómina aunque pueda consultar o administrar el inventario', function (string $action, bool $individual) {
    $reader = User::factory()->create();
    $request = ['user_id' => $reader->id, 'action' => $action, 'resource' => 'inventory', 'company_id' => $this->company,
        'reason' => 'Consultar inventario de prueba', 'ends_at' => now()->addHour()->toDateTimeString()];
    if ($individual) {
        $request['inventory_type'] = 'assets';
        $request['resource_id'] = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Registro de prueba']);
    }
    DB::table('privilege_requests')->insert(['status' => 'granted', 'starts_at' => now(),
        'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id] + $request);
    $this->actingAs($reader)->get(INVENTORY_ASSETS_URL)
        ->assertInertia(fn (Page $page) => $page->missing('peopleAssets'));
    $this->followingRedirects()->get(LEGACY_INVENTORY_PEOPLE_URL.'&company='.$this->company)
        ->assertInertia(fn (Page $page) => $page->missing('peopleAssets'));
})->with([
    'lectura de empresa' => ['view', false],
    'administración de empresa' => ['manage', false],
    'lectura de un activo' => ['view', true],
]);

it('redirige la URL anterior al listado común conservando el filtro de empresa', function () {
    $this->get(LEGACY_INVENTORY_PEOPLE_URL.'&company='.$this->company)
        ->assertRedirect(INVENTORY_ASSETS_URL.'&company='.$this->company);
});
