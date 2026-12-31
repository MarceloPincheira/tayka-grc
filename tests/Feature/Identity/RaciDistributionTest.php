<?php

use App\Identity\Queries\PositionVacancies;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Empresa de ensayo', 'country' => 'CL']);
    $this->base = ['positions' => collect(range(1, 8))
        ->map(fn ($n) => DB::table('positions')->insertGetId(['name' => "Cargo de ensayo $n"]))->all()];
    [$r, $a, $c1, $c2, $i1, $i2] = $this->base['positions'];
    $this->activity = [
        'type' => 'processes',
        'resource_id' => DB::table('processes')->insertGetId(['company_id' => $this->company, 'name' => 'Proceso de prueba']),
        'activity' => 'Revisar procedimiento reservado',
        'responsible_position_id' => $r,
        'accountable_position_id' => $a,
        'consulted_position_ids' => [$c1, $c2],
        'informed_position_ids' => [$i1, $i2],
        'excluded_position_ids' => [],
        'inform_all_others' => false,
    ];
});

it('guarda actividades con varios consultados e informados sin duplicar versiones al reordenar', function (string $type) {
    $item = ['name' => 'Ficha de ensayo'] + (in_array($type, ['assets', 'processes'], true) ? ['company_id' => $this->company] : []);
    $activity = ['type' => $type, 'resource_id' => DB::table($type)->insertGetId($item)] + $this->activity;
    $this->post('/organizacion/raci', $activity)->assertValid()->assertRedirect();
    $first = DB::table('raci')->sole();
    $this->post('/organizacion/raci', [
        'previous_id' => $first->id,
        'consulted_position_ids' => array_reverse($activity['consulted_position_ids']),
        'informed_position_ids' => array_reverse($activity['informed_position_ids']),
    ] + $activity)->assertValid()->assertRedirect();
    $this->assertDatabaseCount('raci', 1);
    expect(DB::table('audit_events')->where('event', 'raci.created')->count())->toBe(1);
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->where('raci.0.consulted_position_ids', $activity['consulted_position_ids'])
        ->where('raci.0.informed_position_ids', $activity['informed_position_ids'])
        ->where('raci.0.excluded_position_ids', []));
    $vacancies = PositionVacancies::get()->filter(fn ($row) => $row->company_id === ($item['company_id'] ?? null));
    expect($vacancies->pluck('position_id')->sort()->values()->all())->toBe(array_slice($this->base['positions'], 0, 6));
})->with(['assets', 'processes', 'suppliers', 'clients']);

it('versiona solo las excepciones efectivas y congela la distribución al cierre sin las consultas ni las excepciones', function () {
    [, , , , $i1, $i2, $i3, $exception] = $this->base['positions'];
    $general = ['inform_all_others' => true, 'informed_position_ids' => [], 'excluded_position_ids' => [$exception]] + $this->activity;
    $this->post('/organizacion/raci', $general)->assertValid()->assertRedirect();
    $first = DB::table('raci')->sole();
    $added = DB::table('positions')->insertGetId(['name' => 'Nueva función de ensayo']);
    $edit = ['previous_id' => $first->id, 'excluded_position_ids' => [$exception, $i3]] + $general;
    $this->post('/organizacion/raci', $edit)->assertValid()->assertRedirect();
    $this->postJson('/organizacion/raci', $edit)->assertInvalid('previous_id');
    $second = DB::table('raci')->whereNull('ends_at')->sole();
    $this->post('/organizacion/raci', ['previous_id' => $second->id, 'excluded_position_ids' => [$i3, $exception]] + $general)->assertValid();
    $this->assertDatabaseCount('raci', 2);
    $latest = DB::table('audit_events')->where('event', 'raci.created')->latest('id')->first();
    $changes = json_decode($latest->changes, true, flags: JSON_THROW_ON_ERROR);
    expect($latest->user_id)->toBe($this->officer->id)
        ->and($changes['previous_id'])->toBe($first->id)
        ->and($changes['excluded_position_ids'])->toBe([$i3, $exception])
        ->and($changes)->not->toHaveKey('activity');
    $this->post('/organizacion/raci', ['previous_id' => $second->id, 'excluded_position_ids' => []] + $general)->assertValid();
    DB::table('positions')->insert(['name' => 'Cargo posterior al cierre']);
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->has('raci', 3)->where('raci.0.excluded_position_ids', [])->where('raci.0.informed_snapshot', null)
        ->where('raci.1.excluded_position_ids', [$i3, $exception])->where('raci.1.informed_snapshot', [$i1, $i2, $added])
        ->where('raci.2.excluded_position_ids', [$exception])->where('raci.2.informed_snapshot', [$i1, $i2, $i3, $added]));
});

it('admite retirar I sin perder C y protege los datos adicionales frente a formularios antiguos', function () {
    $this->post('/organizacion/raci', $this->activity)->assertValid();
    $first = DB::table('raci')->sole();
    $legacy = array_diff_key($this->activity, array_flip(['consulted_position_ids', 'informed_position_ids', 'excluded_position_ids']));
    $this->postJson('/organizacion/raci', $legacy + [
        'previous_id' => $first->id, 'consulted_position_id' => $first->consulted_position_id, 'informed_position_id' => $first->informed_position_id,
    ])->assertInvalid('previous_id');
    $this->post('/organizacion/raci', ['previous_id' => $first->id, 'informed_position_ids' => []] + $this->activity)->assertValid();
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->has('raci', 2)->where('raci.0.informed_position_ids', [])->where('raci.0.inform_all_others', false)
        ->where('raci.0.consulted_position_ids', $this->activity['consulted_position_ids'])
        ->where('raci.1.informed_position_ids', $this->activity['informed_position_ids']));
    expect(PositionVacancies::get()->pluck('position_id')->sort()->values()->all())->toBe(array_slice($this->base['positions'], 0, 4));
});

it('revisa a titulares explícitos adicionales al sustituir la actividad sin alcanzar exclusiones ni I generales', function () {
    [, , , $consult, , $specific, $implicit, $except] = $this->base['positions'];
    $general = ['inform_all_others' => true, 'informed_position_ids' => [], 'excluded_position_ids' => [$except]] + $this->activity;
    $this->post('/organizacion/raci', $this->activity)->assertValid();
    $assignment = ['company_id' => $this->company, 'starts_at' => now(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Área de ensayo']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Función de ensayo'])];
    $people = [];
    foreach ([$consult, $specific, $implicit, $except] as $position) {
        $person = DB::table('people')->insertGetId(['name' => "Titular de prueba $position"]);
        $people[$position] = $person;
        User::factory()->create(['person_id' => $person]);
        DB::table('assignments')->insert($assignment + ['person_id' => $person, 'position_id' => $position]);
    }
    $this->post('/organizacion/raci', ['previous_id' => DB::table('raci')->sole()->id] + $general)->assertValid();
    expect(User::whereNotNull('review_due_since')->orderBy('person_id')->pluck('person_id')->all())->toBe([$people[$consult], $people[$specific]]);
    $this->assertDatabaseCount('inbox_messages', 2)->assertDatabaseCount('privilege_requests', 0);
});

it('rechaza mezclas de formatos, listas incompletas o incompatibles y actores sin permiso', function () {
    [$r, $a, $c1, $c2, $i1] = $this->base['positions'];
    foreach ([
        [['consulted_position_ids' => []], 'consulted_position_ids'],
        [['consulted_position_id' => $c1], 'consulted_position_id'],
        [['informed_position_id' => null], 'informed_position_id'],
        [['informed_position_ids' => [$r]], 'informed_position_ids'],
        [['informed_position_ids' => [$a]], 'informed_position_ids'],
        [['informed_position_ids' => [$c2]], 'informed_position_ids'],
        [['inform_all_others' => true], 'informed_position_ids'],
        [['excluded_position_ids' => [$i1]], 'excluded_position_ids'],
        [['excluded_position_ids' => [9999999], 'informed_position_ids' => [], 'inform_all_others' => true], 'excluded_position_ids'],
        [['consulted_position_ids' => [$c1, $c1]], 'consulted_position_ids.0'],
    ] as [$change, $error]) {
        $this->postJson('/organizacion/raci', $change + $this->activity)->assertInvalid($error);
    }
    foreach (['consulted_position_ids', 'informed_position_ids', 'excluded_position_ids', 'inform_all_others'] as $key) {
        $this->postJson('/organizacion/raci', array_diff_key($this->activity, [$key => true]))->assertInvalid($key);
    }
    $this->actingAs(User::factory()->create()->assignRole('tecnico'))->postJson('/organizacion/raci', $this->activity)->assertForbidden();
    $this->assertDatabaseCount('raci', 0)->assertDatabaseMissing('audit_events', ['event' => 'raci.created']);
});
