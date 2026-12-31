<?php

use App\Identity\Queries\PositionVacancies;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
});

function inventoryRaciCase(string $type): stdClass
{
    $case = new stdClass;
    $case->company = DB::table('companies')->insertGetId(['name' => 'Empresa de prueba', 'country' => 'CL']);
    $ids = [];
    foreach (['Dirección', 'Custodia', 'Revisión', 'Consulta', 'Información', 'Comunicación', 'Atención'] as $name) {
        $ids[] = DB::table('positions')->insertGetId(['name' => $name]);
    }
    [$case->a, $case->r, $case->c1, $case->c2, $case->i1, $case->i2, $case->extra] = $ids;
    $case->owners = ['owner_position_id' => $case->a, 'custodian_position_id' => $case->r];
    $case->prior = ['previous_owner_position_id' => $case->a, 'previous_custodian_position_id' => $case->r];
    $case->none = ['consulted_position_ids' => [], 'informed_position_ids' => [], 'excluded_position_ids' => [], 'inform_all_others' => false];
    $case->specific = [
        'consulted_position_ids' => [$case->c1, $case->c2],
        'informed_position_ids' => [$case->i1, $case->i2],
    ] + $case->none;
    $case->general = [
        'consulted_position_ids' => [$case->c1, $case->c2], 'excluded_position_ids' => [$case->extra], 'inform_all_others' => true,
    ] + $case->none;
    $scope = $type === 'suppliers' ? ['trade_name' => 'Marca de prueba', 'revision' => 1] : ['company_id' => $case->company];
    $case->id = DB::table($type)->insertGetId(['name' => 'Ficha de prueba'] + $case->owners + $scope);
    $case->payload = static function (array $next, array $previous) use ($case): array {
        $prior = [];
        foreach ($previous as $key => $value) {
            $prior['previous_'.$key] = $value;
        }

        return $case->owners + $case->prior + $next + $prior;
    };

    return $case;
}

it('guarda y retira las listas sin vacantes implícitas ni versiones por reordenación', function (string $type) {
    $case = inventoryRaciCase($type);
    $id = $case->id;
    $url = "/organizacion/raci/inventario/$type/$id";
    $this->patch($url, ($case->payload)($case->specific, $case->none))->assertValid()->assertRedirect();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.consulted_position_ids", [$case->c1, $case->c2])
        ->where("resources.$type.0.informed_position_ids", [$case->i1, $case->i2])
        ->where("resources.$type.0.excluded_position_ids", []));
    foreach ([$case->c1, $case->c2, $case->i1, $case->i2] as $position) {
        $vacancy = PositionVacancies::get()->where('position_id', $position)->sole();
        expect($vacancy->company_id)->toBe($type === 'suppliers' ? null : $case->company);
    }
    $events = DB::table('audit_events')->where(['object_type' => $type, 'object_id' => (string) $id, 'user_id' => $this->officer->id]);
    $count = $events->count();
    $reordered = ['consulted_position_ids' => [$case->c2, $case->c1], 'informed_position_ids' => [$case->i2, $case->i1]] + $case->specific;
    $this->patch($url, ($case->payload)($reordered, $reordered))->assertValid();
    expect($events->count())->toBe($count);
    $this->patch($url, ($case->payload)($case->general, $reordered))->assertValid();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.inform_all_others", true)
        ->where("resources.$type.0.informed_position_ids", [])
        ->where("resources.$type.0.excluded_position_ids", [$case->extra]));
    expect(PositionVacancies::get()->whereIn('position_id', [$case->extra, $case->i1, $case->i2]))->toBeEmpty();
    $second = ['excluded_position_ids' => [$case->extra, $case->i1]] + $case->general;
    $this->patch($url, ($case->payload)($second, $case->general))->assertValid();
    $event = $events->latest('id')->first();
    $changes = json_decode($event->changes, true, flags: JSON_THROW_ON_ERROR);
    expect($changes['before']['excluded_position_ids'])->toBe([$case->extra])
        ->and($changes['after']['excluded_position_ids'])->toBe([$case->i1, $case->extra])
        ->and($event->changes)->not->toContain('Marca de prueba', 'Ficha de prueba', 'Atención');
    $this->patch($url, ($case->payload)($case->none, $second))->assertValid();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.inform_all_others", false)->where("resources.$type.0.consulted_position_ids", [])
        ->where("resources.$type.0.informed_position_ids", [])->where("resources.$type.0.excluded_position_ids", []));
    if ($type === 'suppliers') {
        $this->assertDatabaseHas('suppliers', ['id' => $id, 'revision' => 5]);
    }
    $this->assertDatabaseCount('raci', 0);
})->with(['assets', 'processes', 'suppliers']);

it('impide perder selecciones por cambios simultáneos o clientes antiguos', function (string $type) {
    $case = inventoryRaciCase($type);
    $id = $case->id;
    $url = "/organizacion/raci/inventario/$type/$id";
    $this->patch($url, ($case->payload)($case->general, $case->none))->assertValid();
    $swap = ['owner_position_id' => $case->r, 'custodian_position_id' => $case->a];
    foreach (['consulted_position_ids', 'excluded_position_ids'] as $field) {
        $stale = [$field => []] + $case->general;
        $this->patchJson($url, $swap + ($case->payload)($case->none, $stale))->assertInvalid("previous_$field");
    }
    $legacy = ['previous_consulted_position_id' => $case->c1, 'consulted_position_id' => null,
        'previous_informed_position_id' => null, 'informed_position_id' => null,
        'previous_inform_all_others' => true, 'inform_all_others' => false];
    $this->patchJson($url, $swap + $case->prior + $legacy)->assertUnprocessable();
    $this->assertDatabaseHas($type, ['id' => $id, 'inform_all_others' => true] + $case->owners);
    $this->patch($url, $swap + $case->prior)->assertValid();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.consulted_position_ids", [$case->c1, $case->c2])
        ->where("resources.$type.0.excluded_position_ids", [$case->extra]));
})->with(['assets', 'processes', 'suppliers']);

it('rechaza listas ambiguas, incompletas, inválidas o sin autorización antes de modificar los cargos', function (string $type) {
    $case = inventoryRaciCase($type);
    $id = $case->id;
    $url = "/organizacion/raci/inventario/$type/$id";
    $body = ['owner_position_id' => $case->r, 'custodian_position_id' => $case->a] + ($case->payload)($case->specific, $case->none);
    foreach (array_keys($case->none) as $key) {
        foreach ([$key, "previous_$key"] as $field) {
            $this->patchJson($url, array_diff_key($body, [$field => true]))->assertInvalid($field);
        }
    }
    foreach ([
        ['consulted_position_ids' => [999999]],
        ['informed_position_ids' => [$case->i1, $case->i1]],
        ['consulted_position_ids' => ['cargo' => $case->c1]],
        ['consulted_position_id' => $case->c1, 'previous_consulted_position_id' => null],
        ['inform_all_others' => true, 'excluded_position_ids' => [$case->extra]],
        ['inform_all_others' => true, 'informed_position_ids' => [], 'excluded_position_ids' => [999999]],
        ['excluded_position_ids' => [$case->extra]],
        ['informed_position_ids' => [$case->c2]],
        ['informed_position_ids' => [$case->a]],
        ['informed_position_ids' => [$case->r]],
    ] as $bad) {
        $this->patchJson($url, $bad + $body)->assertUnprocessable();
    }
    $this->actingAs(User::factory()->create()->assignRole('tecnico'))->patchJson($url, $body)->assertForbidden();
    $this->assertDatabaseHas($type, ['id' => $id, 'inform_all_others' => false] + $case->owners)
        ->assertDatabaseMissing('audit_events', ['object_type' => $type, 'object_id' => (string) $id]);
})->with(['assets', 'processes', 'suppliers']);

it('conserva al propietario en el historial al cambiar C, I y sus excepciones', function (string $type) {
    $case = inventoryRaciCase($type);
    $url = "/organizacion/raci/inventario/$type/$case->id";
    Audit::record('inventory.created', $type, $case->id, $case->owners);
    $this->patch($url, $case->owners + $case->prior + [
        'consulted_position_id' => $case->c1, 'previous_consulted_position_id' => null,
        'informed_position_id' => $case->i1, 'previous_informed_position_id' => null,
    ])->assertValid();
    $single = ['consulted_position_ids' => [$case->c1], 'informed_position_ids' => [$case->i1]] + $case->none;
    $this->patch($url, ($case->payload)($case->general, $single))->assertValid();
    $change = ['excluded_position_ids' => [$case->extra, $case->i2]] + $case->general;
    $this->patch($url, ($case->payload)($change, $case->general))->assertValid();
    $entries = $this->getJson("/espacio/historial/$type/$case->id/$case->company")->assertOk()
        ->collect('events')->where('event', 'inventory.reassigned');
    expect($entries)->toHaveCount(5);
    foreach ($entries as $entry) {
        expect($entry['effect'])->toBe('Responsabilidades RACI')
            ->and($entry['owner'])->toBe('Dirección')
            ->and($entry['previous_owner'])->toBeNull();
    }
})->with(['assets', 'processes']);

it('impide convertir una I específica en R o A por fuera de la matriz y permite redistribuirla a la vez', function (string $type) {
    $case = inventoryRaciCase($type);
    $url = "/organizacion/raci/inventario/$type/$case->id";
    $this->patch($url, ($case->payload)($case->specific, $case->none))->assertValid();
    $events = DB::table('audit_events')->where(['object_type' => $type, 'object_id' => (string) $case->id]);
    $count = $events->count();
    foreach (['owner_position_id' => $case->i2, 'custodian_position_id' => $case->i1] as $field => $position) {
        if ($type === 'suppliers') {
            $this->patchJson("/inventario/proveedores/$case->id", ['revision' => 2, 'trade_name' => 'Cambio bloqueado', $field => $position])
                ->assertInvalid($field)->assertSee('matriz RACI');
        } else {
            $this->postJson("/inventario/$type/$case->id/reasignar", [
                'field' => $field, 'previous_id' => $case->owners[$field], 'new_id' => $position,
            ])->assertInvalid('new_id')->assertSee('matriz RACI');
        }
        $this->patchJson($url, [$field => $position] + $case->owners + $case->prior)
            ->assertUnprocessable()->assertSee('matriz RACI');
    }
    $this->assertDatabaseHas($type, ['id' => $case->id] + $case->owners);
    if ($type === 'suppliers') {
        $this->assertDatabaseHas($type, ['id' => $case->id, 'revision' => 2, 'trade_name' => 'Marca de prueba']);
    }
    expect($events->count())->toBe($count);

    $replace = ['owner_position_id' => $case->i2, 'custodian_position_id' => $case->i1];
    $next = ['informed_position_ids' => [$case->a, $case->r]] + $case->specific;
    $this->patch($url, $replace + ($case->payload)($next, $case->specific))->assertValid();
    $this->assertDatabaseHas($type, ['id' => $case->id] + $replace);
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.informed_position_ids", [$case->a, $case->r]));
})->with(['assets', 'processes', 'suppliers']);

it('conserva las excepciones al cambiar cargos y permite corregir por separado un conflicto anterior', function (string $type) {
    $case = inventoryRaciCase($type);
    $url = "/organizacion/raci/inventario/$type/$case->id";
    $this->patch($url, ($case->payload)($case->general, $case->none))->assertValid();
    $change = function (string $field, int $from, int $to, int $revision) use ($type, $case) {
        if ($type === 'suppliers') {
            return $this->patch("/inventario/proveedores/$case->id", [$field => $to, 'revision' => $revision]);
        }

        return $this->post("/inventario/$type/$case->id/reasignar", ['field' => $field, 'previous_id' => $from, 'new_id' => $to]);
    };
    $change('owner_position_id', $case->a, $case->extra, 2)->assertValid();
    $change('owner_position_id', $case->extra, $case->i1, 3)->assertValid();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.owner_position_id", $case->i1)
        ->where("resources.$type.0.inform_all_others", true)
        ->where("resources.$type.0.excluded_position_ids", [$case->extra]));

    $this->patch($url, ['owner_position_id' => $case->i1, 'previous_owner_position_id' => $case->i1]
        + ($case->payload)($case->none, $case->general))->assertValid();
    DB::table($type)->where('id', $case->id)->update(['informed_position_id' => $case->i1]);
    $change('custodian_position_id', $case->r, $case->extra, 5)->assertValid();
    $change('owner_position_id', $case->i1, $case->a, 6)->assertValid();
    $this->assertDatabaseHas($type, ['id' => $case->id, 'owner_position_id' => $case->a,
        'custodian_position_id' => $case->extra, 'informed_position_id' => $case->i1]);
})->with(['assets', 'processes', 'suppliers']);

it('rechaza un lote que asignaría una I adicional y revalida al confirmar una vista previa antigua', function () {
    $case = inventoryRaciCase('assets');
    $this->patch("/organizacion/raci/inventario/assets/$case->id", ($case->payload)($case->specific, $case->none))->assertValid();
    $another = DB::table('assets')->insertGetId(['name' => 'Otro activo', 'company_id' => $case->company] + $case->owners);
    $this->postJson('/espacio/lote', ['ids' => [$another, $case->id], 'position' => $case->i2])
        ->assertInvalid('position')->assertSee('matriz RACI');
    expect(DB::table('assets')->where($case->owners)->count())->toBe(2);
    $token = $this->postJson('/espacio/lote', ['ids' => [$case->id], 'position' => $case->extra])->assertOk()->json('token');
    DB::table('raci_position_links')->where(['asset_id' => $case->id, 'role' => 'I'])->update(['position_id' => $case->extra]);
    $this->postJson('/espacio/confirmar', ['token' => $token])->assertOk()->assertJsonPath('results.0.updated', false);
    $this->assertDatabaseHas('assets', ['id' => $case->id] + $case->owners);
});
