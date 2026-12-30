<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $activity = DB::table('functions')->insertGetId(['name' => 'Verificar firmas']);
    $other = DB::table('functions')->insertGetId(['name' => 'Revisar registros']);
    $this->base = ['type' => 'positions', 'name' => 'Analista', 'function_ids' => [$activity, $other]];
});

it('conserva las funciones del puesto como texto libre, sin crear actividades ni asignaciones', function () {
    $text = "• Revisar solicitudes.\n• Revisar importes < 500.\n\nSegunda sección\n  1. Informar resultados.";
    $this->post('/organizacion/catalogos', [
        'type' => 'positions', 'name' => 'Analista', 'description' => 'Perfil operativo', 'duties' => $text,
    ])->assertRedirect()->assertValid();
    $id = DB::table('positions')->sole()->id;
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page
        ->where('catalogs.positions.0.description', 'Perfil operativo')
        ->where('catalogs.positions.0.duties', $text)
        ->missing('catalogs.functions.0.duties')->where('positionFunctions', []));
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('positions', [['id' => $id, 'name' => 'Analista']]));
    $log = DB::table('audit_events')->where('event', 'catalog.created')->sole();
    expect(json_decode($log->changes, true)['after']['duties'])->toBe($text);
    $this->assertDatabaseCount('functions', 2)->assertDatabaseCount('assignments', 0);
});

it('omite, cambia o borra el texto con revisión y bitácora sin tocar vínculos ni titulares', function () {
    $this->post('/organizacion/catalogos', [
        'duties' => 'Función inicial', 'description' => 'Resumen del puesto',
    ] + $this->base)->assertValid();
    $id = DB::table('positions')->sole()->id;
    DB::table('assignments')->insert([
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Empresa de ensayo', 'country' => 'CL']),
        'person_id' => DB::table('people')->insertGetId(['name' => 'Titular anterior']),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Operaciones']),
        'position_id' => $id, 'function_id' => $this->base['function_ids'][0], 'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay(),
    ]);
    $history = DB::table('assignments')->get();
    $links = DB::table('position_functions')->orderBy('function_id')->get();
    $url = "/organizacion/catalogos/positions/$id";
    $name = ['name' => 'Analista de operaciones'];
    $this->patch($url, ['revision' => 1] + $name)->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->where('catalogs.positions.0.duties', 'Función inicial'));
    $text = str_repeat('ó', 12000);
    $this->patch($url, ['revision' => 2, 'duties' => $text] + $name)->assertValid();
    $this->patchJson($url, ['revision' => 2, 'duties' => 'Antiguo', 'function_ids' => []] + $name)->assertInvalid('revision');
    $this->patchJson($url, ['revision' => 3, 'duties' => $text.'X', 'function_ids' => []] + $name)->assertInvalid('duties');
    $this->assertDatabaseHas('positions', ['id' => $id, 'revision' => 3, 'duties' => $text]);
    $this->patch($url, ['revision' => 3, 'duties' => ''] + $name)->assertValid();
    $this->assertDatabaseHas('positions', ['id' => $id, 'description' => 'Resumen del puesto', 'revision' => 4, 'duties' => null]);
    $events = DB::table('audit_events')->where('event', 'catalog.updated')->orderBy('id')->get();
    $cleared = json_decode($events->last()->changes, true);
    expect($events)->toHaveCount(3)
        ->and($events->last()->user_id)->toBe($this->officer->id)
        ->and($cleared['before']['duties'])->toBe($text)
        ->and($cleared['after'])->toHaveKey('duties', null)
        ->and(DB::table('assignments')->get())->toEqual($history)
        ->and(DB::table('position_functions')->orderBy('function_id')->get())->toEqual($links);
});

it('solo admite texto de funciones en cargos', function () {
    foreach (['areas', 'functions'] as $type) {
        $this->postJson('/organizacion/catalogos', [
            'type' => $type, 'name' => 'Ensayo', 'duties' => 'Tarea de ejemplo',
        ])->assertInvalid('duties');
    }
    $this->postJson('/organizacion/catalogos', ['duties' => ['Actividad']] + $this->base)->assertInvalid('duties');
    $this->assertDatabaseCount('positions', 0)->assertDatabaseCount('areas', 0)
        ->assertDatabaseCount('functions', 2)->assertDatabaseMissing('audit_events', ['event' => 'catalog.created']);
});

it('comparte funciones, conserva los vínculos omitidos y registra los cambios del cargo en su revisión', function () {
    $this->post('/organizacion/catalogos', $this->base)->assertValid();
    $id = DB::table('positions')->sole()->id;
    $this->get('/organizacion')->assertInertia(fn (Page $page) => $page
        ->where('positionFunctions', [
            ['position_id' => $id, 'function_id' => $this->base['function_ids'][0]],
            ['position_id' => $id, 'function_id' => $this->base['function_ids'][1]],
        ]));
    $this->post('/organizacion/catalogos', ['name' => 'Responsable'] + $this->base)->assertValid();
    $url = "/organizacion/catalogos/positions/$id";
    $this->patch($url, ['name' => 'Analista de procesos', 'revision' => 1])->assertValid();
    $this->assertDatabaseCount('position_functions', 4);
    $this->patchJson($url, ['name' => 'Analista', 'function_ids' => [], 'revision' => 1])->assertInvalid('revision');
    $this->assertDatabaseCount('position_functions', 4);

    DB::table('assignments')->insert([
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Empresa de ensayo', 'country' => 'CL']),
        'person_id' => DB::table('people')->insertGetId(['name' => 'Titular de ensayo']),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Operaciones']),
        'position_id' => $id, 'function_id' => $this->base['function_ids'][0], 'starts_at' => now()->subMonth(),
    ]);
    $history = DB::table('assignments')->get();
    $this->patch($url, ['name' => 'Analista', 'function_ids' => [], 'revision' => 2])->assertValid();
    $this->assertDatabaseCount('position_functions', 2)
        ->assertDatabaseMissing('position_functions', ['position_id' => $id])
        ->assertDatabaseCount('functions', 2);
    $log = DB::table('audit_events')->where('event', 'catalog.updated')->latest('id')->first();
    $changes = json_decode($log->changes, true);
    expect($log->user_id)->toBe($this->officer->id)
        ->and($changes['before']['function_ids'])->toEqual($this->base['function_ids'])
        ->and($changes['after']['function_ids'])->toEqual([])
        ->and(DB::table('assignments')->get())->toEqual($history);
});

it('rechaza vínculos no válidos sin alta parcial ni cambios de revisión', function () {
    $activity = $this->base['function_ids'][0];
    $this->postJson('/organizacion/catalogos', ['function_ids' => [$activity, $activity]] + $this->base)
        ->assertInvalid('function_ids.0');
    $this->postJson('/organizacion/catalogos', ['type' => 'areas'] + $this->base)->assertInvalid('function_ids');
    $this->postJson('/organizacion/catalogos', ['function_ids' => null] + $this->base)->assertInvalid('function_ids');
    $this->assertDatabaseCount('positions', 0)->assertDatabaseCount('areas', 0);
    $id = DB::table('positions')->insertGetId(['name' => 'Inicial']);
    $this->patchJson("/organizacion/catalogos/positions/$id", [
        'name' => 'Actualizado', 'revision' => 1, 'function_ids' => [$activity, 9999999],
    ])->assertInvalid('function_ids.1');
    $this->assertDatabaseHas('positions', ['name' => 'Inicial', 'revision' => 1])
        ->assertDatabaseCount('position_functions', 0)
        ->assertDatabaseMissing('audit_events', ['event' => 'catalog.updated']);
});

it('reserva las relaciones y el texto de funciones al oficial', function (string $role) {
    $this->post('/organizacion/catalogos', ['duties' => 'Controlar registros'] + $this->base)->assertValid();
    $id = DB::table('positions')->sole()->id;
    $this->actingAs(User::factory()->create()->assignRole($role));
    if ($role === 'comite') {
        $this->get('/organizacion')->assertForbidden();
    } else {
        $this->get('/organizacion')->assertInertia(fn (Page $page) => $page->where('catalogs', [])->where('positionFunctions', []));
    }
    $this->patch("/organizacion/catalogos/positions/$id", [
        'name' => 'Alterado', 'duties' => null, 'function_ids' => [], 'revision' => 1,
    ])->assertForbidden();
    $this->assertDatabaseCount('position_functions', 2)
        ->assertDatabaseHas('positions', ['id' => $id, 'duties' => 'Controlar registros', 'revision' => 1]);
})->with(['tecnico', 'arranque', 'comite']);
