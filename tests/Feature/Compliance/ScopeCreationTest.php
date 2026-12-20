<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->base = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Chile', 'country' => 'CL']),
        'service' => 'Nómina', 'processes' => 'Pagos', 'stakeholders' => 'Personas', 'needs' => 'Confidencialidad',
        'period_from' => '2026-06-01', 'period_until' => '2026-12-31',
    ];
});

it('devuelve una sola vez el id del alcance creado aunque el listado se ordene por período', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'México', 'country' => 'MX']);
    foreach ([
        $this->base,
        ['period_from' => '2026-01-01'] + $this->base,
        ['period_until' => '2026-09-30'] + $this->base,
        ['service' => 'Facturación'] + $this->base,
        ['company_id' => $other] + $this->base,
    ] as $scope) {
        $this->from('/controles')->post('/controles/alcances', $scope)->assertRedirect('/controles')->assertValid();
        $id = DB::table('control_scopes')->where($scope)->soleValue('id');
        $this->get('/controles')->assertInertia(fn (Page $page) => $page->hasFlash('created_scope_id', (int) $id));
    }

    $this->get('/controles')->assertInertia(fn (Page $page) => $page->missingFlash('created_scope_id'));
    expect(DB::table('audit_events')->where('event', 'scope.create')->count())->toBe(5);
});

it('rechaza un período inválido sin anunciar ni registrar un alcance', function () {
    $this->post('/controles/alcances', ['period_until' => '2026-05-31'] + $this->base)
        ->assertSessionHasErrors('period_until')->assertInertiaFlashMissing('created_scope_id');
    $this->assertDatabaseCount('control_scopes', 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'scope.create']);
});

it('rechaza un alcance duplicado sin anunciar el id preexistente', function () {
    DB::table('control_scopes')->insert($this->base);
    $this->post('/controles/alcances', ['needs' => 'Disponibilidad'] + $this->base)
        ->assertSessionHasErrors(['service' => 'Este alcance ya existe para el período.'])
        ->assertInertiaFlashMissing('created_scope_id');
    $this->assertDatabaseCount('control_scopes', 1);
    $this->assertDatabaseHas('control_scopes', $this->base);
    $this->assertDatabaseMissing('audit_events', ['event' => 'scope.create']);
});

it('impide crear alcances sin permiso de gestión', function () {
    $this->actingAs(User::factory()->create())->post('/controles/alcances', $this->base)
        ->assertForbidden()->assertInertiaFlashMissing('created_scope_id');
    $this->assertDatabaseCount('control_scopes', 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'scope.create']);
});
