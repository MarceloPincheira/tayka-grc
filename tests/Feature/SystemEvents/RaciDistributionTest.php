<?php

use App\Identity\Queries\PositionVacancies;
use App\Identity\Services\RaciDistribution;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad de prueba', 'country' => 'CL']);
});

/** @return list<int> */
function createDistributionPositions(): array
{
    return collect(range(1, 7))->map(fn ($index) => DB::table('positions')->insertGetId(['name' => "Cargo de ejemplo $index"]))->values()->all();
}

it('reconstruye todos los cargos por fila, las vacantes explícitas y los movimientos de excepciones', function (string $type, string $parent) {
    [$r, $a, $c, $second, $i, $other, $except] = createDistributionPositions();
    $company = $type === 'suppliers' ? null : $this->company;
    $scope = $company ? ['company_id' => $company] : [];
    $id = DB::table($type)->insertGetId(['name' => 'Elemento sintético', 'consulted_position_id' => $c,
        'informed_position_id' => $i, 'owner_position_id' => $a, 'custodian_position_id' => $r] + $scope);
    $list = ['consulted_position_ids' => [$c, $second], 'informed_position_ids' => [$i, $other], 'excluded_position_ids' => []];
    RaciDistribution::sync($type, $id, $list);
    $row = DB::table($type)->find($id);
    expect(RaciDistribution::read($type, $row))->toEqual($list);
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where("resources.$type.0.consulted_position_ids", [$c, $second])
        ->where("resources.$type.0.informed_position_ids", [$i, $other]));
    $vacant = PositionVacancies::get()->whereStrict('company_id', $company)->pluck('position_id');
    expect($vacant)->toContain($second, $other);
    DB::table($type)->where('id', $id)->update(['informed_position_id' => null, 'inform_all_others' => true]);
    $list['informed_position_ids'] = [];
    $list['excluded_position_ids'] = [$except];
    RaciDistribution::sync($type, $id, $list);
    $vacant = PositionVacancies::get()->pluck('position_id')->all();
    $this->assertNotContains($except, $vacant);
    $this->assertNotContains($other, $vacant);
    $link = DB::table('raci_position_links')->where($parent, $id)->where('role', 'X')->sole();
    $list['excluded_position_ids'] = [];
    RaciDistribution::sync($type, $id, $list);
    $events = DB::table('system_events')->where('object_type', 'raci_position_links')->where('object_id', (string) $link->id)->orderBy('id')->get();
    expect($events)->toHaveCount(2);
    foreach (['after', 'before'] as $index => $edge) {
        $changes = json_decode($events[$index]->details, true, flags: JSON_THROW_ON_ERROR)['changes'];
        expect($changes['role'][$edge])->toBe('X')
            ->and($changes['position_id'][$edge])->toBe($except)
            ->and($changes[$parent][$edge])->toBe($id);
    }
})->with([['assets', 'asset_id'], ['processes', 'process_id'], ['suppliers', 'supplier_id']]);

it('muestra las asignaciones adicionales vigentes de una actividad solo en el ámbito correspondiente', function () {
    [$r, $a, $c, $other, $i, $additional] = createDistributionPositions();
    $resource = DB::table('assets')->insertGetId(['name' => 'Activo de ejercicio', 'company_id' => $this->company]);
    $id = DB::table('raci')->insertGetId(['type' => 'assets', 'resource_id' => $resource, 'activity' => 'Revisión de prueba',
        'responsible_position_id' => $r, 'accountable_position_id' => $a, 'consulted_position_id' => $c,
        'informed_position_id' => $i, 'starts_at' => now()]);
    $lists = ['consulted_position_ids' => [$c, $other], 'informed_position_ids' => [$i, $additional], 'excluded_position_ids' => []];
    RaciDistribution::sync('raci', $id, $lists);
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where('raci.0.consulted_position_ids', [$c, $other])
        ->where('raci.0.informed_position_ids', [$i, $additional]));
    expect(PositionVacancies::get()->where('company_id', $this->company)->pluck('position_id')->all())->toContain($other, $additional);
    DB::table('raci')->where('id', $id)->update(['ends_at' => now()->addMinute()]);
    $remaining = PositionVacancies::get()->pluck('position_id')->all();
    $this->assertNotContains($additional, $remaining);
    $this->assertNotContains($other, $remaining);
});

it('impide relaciones sin una única ficha, duplicadas o con un rol arbitrario', function (string $invalid) {
    $pos = createDistributionPositions()[0];
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de prueba']);
    $asset = DB::table('assets')->insertGetId(['name' => 'Activo de prueba', 'company_id' => $this->company]);
    $data = ['position_id' => $pos, 'role' => 'X', 'supplier_id' => $supplier];
    $links = DB::table('raci_position_links');
    $links->insert($data);
    $extra = match ($invalid) {
        'two' => ['asset_id' => $asset],
        'none' => ['supplier_id' => null],
        'role' => ['role' => 'Z'],
        'duplicate' => [],
        default => throw new InvalidArgumentException('Caso desconocido'),
    };
    expect(fn () => $links->insert($extra + $data))->toThrow(QueryException::class);
})->with(['none', 'two', 'role', 'duplicate']);
