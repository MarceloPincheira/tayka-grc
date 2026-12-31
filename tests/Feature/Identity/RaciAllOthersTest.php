<?php

use App\Identity\Queries\PositionVacancies;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->company = DB::table('companies')->insertGetId(['name' => 'Filial de ejercicio', 'country' => 'CL']);
    $this->activity = [
        'type' => 'processes',
        'resource_id' => DB::table('processes')->insertGetId(['name' => 'Proceso de ensayo', 'company_id' => $this->company]),
        'activity' => 'Revisar procedimiento',
        'responsible_position_id' => DB::table('positions')->insertGetId(['name' => 'Ejecución']),
        'accountable_position_id' => DB::table('positions')->insertGetId(['name' => 'Dirección']),
        'consulted_position_id' => DB::table('positions')->insertGetId(['name' => 'Consulta']),
        'informed_position_id' => null,
        'inform_all_others' => true,
    ];
});

it('conserva el reparto general al cierre y registra los cambios de modalidad sin duplicar versiones', function () {
    $this->post('/organizacion/raci', $this->activity)->assertValid()->assertRedirect();
    $first = DB::table('raci')->sole();
    expect($first->inform_all_others)->toBeTrue()->and($first->informed_position_id)->toBeNull()
        ->and($first->informed_snapshot)->toBeNull();
    $other = DB::table('positions')->insertGetId(['name' => 'Recepción']);
    $edit = ['previous_id' => $first->id] + $this->activity;
    $this->post('/organizacion/raci', $edit)->assertValid()->assertRedirect();
    $this->assertDatabaseCount('raci', 1);
    $this->travel(1)->minute();
    $individual = ['inform_all_others' => false, 'informed_position_id' => $this->activity['accountable_position_id']] + $edit;
    $this->post('/organizacion/raci', $individual)->assertValid()->assertRedirect();
    DB::table('positions')->insert(['name' => 'Nuevo cargo']);
    $this->get('/organizacion?tab=raci')->assertInertia(fn (Page $page) => $page
        ->has('raci', 2)->where('raci.0.inform_all_others', false)
        ->where('raci.0.informed_position_id', $individual['informed_position_id'])
        ->where('raci.1.inform_all_others', true)->where('raci.1.informed_snapshot', [$other]));
    $this->postJson('/organizacion/raci', $edit)->assertInvalid('previous_id');
    $events = DB::table('audit_events')->where('event', 'raci.created')->orderBy('id')->pluck('changes');
    expect($events->map(fn ($event) => json_decode($event, true, flags: JSON_THROW_ON_ERROR)['inform_all_others'])->all())
        ->toBe([true, false]);
});

it('excluye las responsabilidades anteriores de la lista histórica al actualizar la consulta', function () {
    $next = DB::table('positions')->insertGetId(['name' => 'Segunda consulta']);
    $this->post('/organizacion/raci', $this->activity)->assertValid()->assertRedirect();
    $first = DB::table('raci')->sole();
    $this->post('/organizacion/raci', ['previous_id' => $first->id, 'consulted_position_id' => $next] + $this->activity)
        ->assertValid()->assertRedirect();
    $closed = DB::table('raci')->whereNotNull('ends_at')->sole();
    expect(json_decode($closed->informed_snapshot, true, flags: JSON_THROW_ON_ERROR))->toBe([$next]);
});

it('admite una lista general vacía y mantiene independiente una actividad individual anterior', function () {
    $individual = ['informed_position_id' => $this->activity['accountable_position_id']] + $this->activity;
    unset($individual['inform_all_others']);
    $this->post('/organizacion/raci', $individual)->assertValid()->assertRedirect();
    $first = DB::table('raci')->sole();
    $this->post('/organizacion/raci', ['previous_id' => $first->id] + $this->activity)->assertValid()->assertRedirect();
    $second = DB::table('raci')->whereNull('ends_at')->sole();
    $this->post('/organizacion/raci', ['previous_id' => $second->id] + $individual)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('raci', ['id' => $first->id, 'inform_all_others' => false, 'informed_snapshot' => null] + $individual);
    expect(DB::table('raci')->where('id', $second->id)->value('informed_snapshot'))->toBe('[]');
});

it('limita la revisión a titulares explícitos y evita vacantes y avisos por información general', function () {
    $other = DB::table('positions')->insertGetId(['name' => 'Recepción']);
    $empty = DB::table('positions')->insertGetId(['name' => 'Sin titular']);
    $assignment = ['company_id' => $this->company, 'starts_at' => now(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Área de ensayo']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Función de ensayo'])];
    $people = [];
    foreach ([$other, $this->activity['responsible_position_id']] as $position) {
        $person = DB::table('people')->insertGetId(['name' => "Titular de prueba $position"]);
        $people[$position] = $person;
        User::factory()->create(['person_id' => $person]);
        DB::table('assignments')->insert($assignment + ['person_id' => $person, 'position_id' => $position]);
    }
    $this->post('/organizacion/raci', $this->activity)->assertValid()->assertRedirect();
    expect(User::whereNotNull('review_due_since')->pluck('person_id')->all())->toBe([$people[$this->activity['responsible_position_id']]])
        ->and(DB::table('inbox_messages')->where('key', 'like', 'person.review.%')->count())->toBe(1)
        ->and(PositionVacancies::get()->where('position_id', $empty))->toHaveCount(0);
    $this->assertDatabaseCount('inbox_messages', 1)->assertDatabaseCount('privilege_requests', 0);
});

it('rechaza una selección ambigua, una lista impuesta, datos incompletos y actores ajenos', function () {
    $position = $this->activity['responsible_position_id'];
    $this->postJson('/organizacion/raci', ['informed_position_id' => $position] + $this->activity)->assertInvalid('informed_position_id');
    $this->postJson('/organizacion/raci', ['inform_all_others' => false] + $this->activity)->assertInvalid('informed_position_id');
    $this->postJson('/organizacion/raci', ['inform_all_others' => 'sí'] + $this->activity)->assertInvalid('inform_all_others');
    $this->postJson('/organizacion/raci', ['informed_snapshot' => [$position]] + $this->activity)->assertInvalid('informed_snapshot');
    $this->postJson('/organizacion/raci', ['consulted_position_id' => null] + $this->activity)->assertInvalid('consulted_position_id');
    $this->postJson('/organizacion/raci', ['accountable_position_id' => $position] + $this->activity)->assertInvalid('accountable_position_id');
    $this->actingAs(User::factory()->create()->assignRole('tecnico'))->postJson('/organizacion/raci', $this->activity)->assertForbidden();
    $this->assertDatabaseCount('raci', 0)->assertDatabaseMissing('audit_events', ['event' => 'raci.created']);
});
