<?php

use App\Identity\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
});

it('crea y edita las funciones de cada entrada con la autoría de la sesión y el historial de revisiones', function (string $type) {
    $other = User::factory()->create();
    $initial = ['name' => 'Coordinación', 'description' => "Revisar solicitudes.\nInformar avances.", 'revision' => 1];
    if ($type === 'positions') {
        $initial['duties'] = null;
    }
    $this->post('/organizacion/catalogos', [
        'type' => $type, 'name' => ' Coordinación ', 'description' => "  {$initial['description']}  ", 'user_id' => $other->id,
    ])->assertRedirect()->assertValid();
    $id = DB::table($type)->sole()->id;
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page
        ->hasFlash('created_catalog_entry_id', $id)->where("catalogs.$type", [['id' => $id] + $initial]));

    $url = "/organizacion/catalogos/$type/$id";
    $updated = ['description' => "Revisar solicitudes.\nDocumentar acuerdos.", 'revision' => 2] + $initial;
    $this->patch($url, [
        'name' => $updated['name'], 'description' => $updated['description'], 'revision' => 1, 'user_id' => $other->id,
    ])->assertRedirect()->assertValid();
    $this->patchJson($url, ['name' => 'Cambio desfasado', 'revision' => 1])->assertInvalid('revision');
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page
        ->missingFlash('created_catalog_entry_id')->where("catalogs.$type", [['id' => $id] + $updated]));

    foreach (['catalog.created' => [null, $initial], 'catalog.updated' => [$initial, $updated]] as $event => [$before, $after]) {
        $log = DB::table('audit_events')->where('event', $event)->sole();
        expect($log->user_id)->toBe($this->officer->id)
            ->and($log->object_type)->toBe($type)->and($log->object_id)->toBe((string) $id)
            ->and(json_decode($log->changes, true))->toEqual(['before' => $before, 'after' => $after]);
    }
})->with(['areas', 'positions', 'functions']);

it('admite el alta de un cargo desde la SoA y distingue entre omitir y borrar su descripción', function () {
    $this->from('/controles')->post('/organizacion/catalogos', ['type' => 'positions', 'name' => 'Analista'])
        ->assertRedirect('/controles')->assertValid();
    $id = DB::table('positions')->sole()->id;
    $this->assertDatabaseHas('positions', ['id' => $id, 'description' => null, 'revision' => 1]);
    $url = "/organizacion/catalogos/positions/$id";
    $this->patch($url, ['name' => 'Analista', 'description' => 'Revisar accesos.', 'revision' => 1])->assertValid();
    $this->patch($url, ['name' => ' Analista de seguridad ', 'revision' => 2])->assertValid();
    $this->assertDatabaseHas('positions', ['id' => $id, 'name' => 'Analista de seguridad', 'description' => 'Revisar accesos.', 'revision' => 3]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('positions', [['id' => $id, 'name' => 'Analista de seguridad']]));
    $this->patch($url, ['name' => 'Analista de seguridad', 'description' => null, 'revision' => 3])->assertValid();
    $this->assertDatabaseHas('positions', ['id' => $id, 'description' => null, 'revision' => 4]);
});

it('mantiene independientes los catálogos y rechaza duplicados solo dentro del mismo tipo', function () {
    foreach (['areas', 'positions', 'functions'] as $type) {
        $this->post('/organizacion/catalogos', ['type' => $type, 'name' => 'Supervisión'])->assertRedirect()->assertValid();
        $this->postJson('/organizacion/catalogos', ['type' => $type, 'name' => ' Supervisión '])->assertInvalid('name');
    }
    $id = DB::table('functions')->insertGetId(['name' => 'Revisión']);
    $url = "/organizacion/catalogos/functions/$id";
    $this->patchJson($url, ['name' => ' Supervisión ', 'revision' => 1])->assertInvalid('name');
    $this->patchJson($url, ['type' => 'areas', 'id' => $id + 1, 'name' => 'Inventario', 'revision' => 1])->assertInvalid(['type', 'id']);
    $this->postJson('/organizacion/catalogos', ['type' => 'companies', 'name' => 'Inventario'])->assertInvalid('type');
    $this->patchJson("/organizacion/catalogos/companies/$id", ['name' => 'Inventario', 'revision' => 1])->assertNotFound();
    $this->patchJson('/organizacion/catalogos/functions/999999', ['name' => 'Inventario', 'revision' => 1])->assertNotFound();
    $this->assertDatabaseHas('functions', ['id' => $id, 'name' => 'Revisión', 'revision' => 1]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'catalog.updated']);
});

it('valida nombre, descripción y revisión antes de modificar el catálogo', function () {
    $valid = ['name' => str_repeat('á', 255), 'description' => str_repeat('ó', 4000)];
    $this->post('/organizacion/catalogos', ['type' => 'areas'] + $valid)->assertRedirect()->assertValid();
    $id = DB::table('areas')->sole()->id;
    $url = "/organizacion/catalogos/areas/$id";
    $invalid = ['name' => str_repeat('á', 256), 'description' => str_repeat('ó', 4001)];
    $this->postJson('/organizacion/catalogos', ['type' => 'areas'] + $invalid)->assertInvalid(['name', 'description']);
    $this->patchJson($url, $invalid + ['revision' => 1])->assertInvalid(['name', 'description']);
    $this->patchJson($url, ['name' => '   ', 'revision' => 1])->assertInvalid('name');
    $this->patchJson($url, ['name' => 'Nueva área'])->assertInvalid('revision');
    $this->assertDatabaseHas('areas', ['id' => $id, 'revision' => 1] + $valid);
    $this->assertDatabaseMissing('audit_events', ['event' => 'catalog.updated']);
});

it('conserva las asignaciones históricas y vigentes y la responsabilidad sobre activos al renombrar entradas', function () {
    $company = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL']);
    $person = DB::table('people')->insertGetId(['name' => 'Titular']);
    $holder = User::factory()->create(['person_id' => $person]);
    $area = DB::table('areas')->insertGetId(['name' => 'Sistemas']);
    $position = DB::table('positions')->insertGetId(['name' => 'Jefatura']);
    $function = DB::table('functions')->insertGetId(['name' => 'Gestión']);
    $fields = ['company_id' => $company, 'area_id' => $area, 'position_id' => $position, 'function_id' => $function];
    $previous = DB::table('assignments')->insertGetId($fields + [
        'person_id' => DB::table('people')->insertGetId(['name' => 'Titular anterior']),
        'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay(),
    ]);
    DB::table('assignments')->insert($fields + ['person_id' => $person, 'starts_at' => now()->subDay(), 'replaces_id' => $previous]);
    $history = DB::table('assignments')->orderBy('id')->get();
    $asset = ['company_id' => $company, 'name' => 'Servidor', 'owner_position_id' => $position, 'custodian_position_id' => $position];
    DB::table('assets')->insert($asset);

    foreach (['areas' => $area, 'positions' => $position, 'functions' => $function] as $type => $id) {
        $this->patch("/organizacion/catalogos/$type/$id", ['name' => 'Operaciones', 'revision' => 1])->assertRedirect()->assertValid();
        $this->assertDatabaseHas($type, ['id' => $id, 'name' => 'Operaciones', 'revision' => 2]);
    }
    expect(DB::table('assignments')->orderBy('id')->get())->toEqual($history)
        ->and(Position::holders($company, $position))->toBe([$holder->id]);
    $this->assertDatabaseHas('assets', $asset);
});

it('reserva al oficial la consulta, el alta y la edición de los catálogos', function (string $role) {
    $id = DB::table('areas')->insertGetId(['name' => 'Administración', 'description' => 'Preparar balances.']);
    $this->actingAs(User::factory()->create()->assignRole($role));
    if ($role === 'comite') {
        $this->get('/organizacion')->assertForbidden();
    } else {
        $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->where('catalogs', []));
    }
    $data = ['name' => 'Finanzas', 'user_id' => $this->officer->id];
    $this->post('/organizacion/catalogos', ['type' => 'areas'] + $data)->assertForbidden();
    $this->patch("/organizacion/catalogos/areas/$id", ['revision' => 1] + $data)->assertForbidden();
    $this->assertDatabaseCount('areas', 1)->assertDatabaseHas('areas', ['id' => $id, 'name' => 'Administración', 'revision' => 1]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'catalog.created']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'catalog.updated']);
})->with(['tecnico', 'arranque', 'comite']);
