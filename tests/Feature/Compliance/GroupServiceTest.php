<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-06-01 12:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Norte', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'PE']);
    $this->actingAs($this->officer)->post('/controles/declaraciones', [
        'group_name' => 'Grupo Uno', 'statement' => 'Servicios digitales', 'company_ids' => [$this->company, $this->other],
    ])->assertRedirect()->assertValid();
    $this->base = ['declaration_id' => DB::table('sgsi_declarations')->soleValue('id'), 'service' => 'Portal',
        'processes' => 'Soporte', 'needs' => 'Disponibilidad', 'stakeholders' => 'Clientes',
        'period_from' => '2026-03-01', 'period_until' => '2027-03-01'];
});

it('aplica la decisión al conjunto declarado con evaluaciones independientes por sociedad', function () {
    $outside = DB::table('companies')->insertGetId(['name' => 'Nueva', 'country' => 'AR']);
    $this->post('/controles/alcances', $this->base)->assertRedirect()->assertValid();
    $scopes = DB::table('control_scopes')->orderBy('id')->get();
    expect($scopes->pluck('company_id')->all())->toBe([$this->company, $this->other]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('declarations.0.companies', 2)
        ->hasFlash('created_scope_id', $scopes[0]->id)->where('declarations.0.current', false));
    $this->post('/controles', ['code' => 'A.5.1', 'name' => 'Política', 'framework' => 'annex',
        'edition' => '2022', 'guidance' => 'Orientación'])->assertRedirect()->assertValid();
    $input = ['edition_id' => DB::table('control_editions')->soleValue('id'), 'scope_id' => $scopes[0]->id,
        'owner_position_id' => DB::table('positions')->insertGetId(['name' => 'OSI']),
        'applicable' => true, 'justification' => 'Criterio corporativo'];
    $url = '/controles/decisiones';
    $this->postJson($url, $input)->assertInvalid('scope_id');
    $input['declaration_id'] = $this->base['declaration_id'];
    $this->actingAs($this->reader)->post($url, $input)->assertForbidden();
    $this->actingAs($this->officer)->postJson($url, $input + ['company_ids' => [$outside]])->assertInvalid('company_ids');
    $this->post($url, $input)->assertValid()->assertRedirect();
    $this->postJson($url, $input)->assertInvalid('scope_id');
    $this->assertDatabaseCount('control_decisions', 2);
    $this->assertDatabaseMissing('control_scopes', ['company_id' => $outside]);
    $this->assertDatabaseHas('control_decisions', ['scope_id' => $scopes[1]->id, 'author_id' => $this->officer->id,
        'owner_position_id' => $input['owner_position_id'], 'justification' => $input['justification']]);
    expect(DB::table('audit_events')->where('event', 'control.decision')->count())->toBe(1);
    $first = DB::table('control_decisions')->where('scope_id', $scopes[0]->id)->soleValue('id');
    $this->post("/controles/decisiones/$first/evaluaciones", [
        'implemented' => true, 'measure' => 'Control de accesos', 'justification' => 'Validación local',
        'owner_position_id' => $input['owner_position_id'],
    ])->assertValid()->assertRedirect();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('matrix.0.cells', 2)
        ->where('matrix.0.implemented_count', 1)->where('matrix.0.company_count', 2));
    DB::table('privilege_requests')->insert(['action' => 'view', 'resource' => 'control', 'company_id' => $this->company,
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'reason' => 'Consulta local', 'starts_at' => now(), 'status' => 'granted']);
    $this->actingAs($this->reader)->get('/controles')->assertInertia(fn (Page $p) => $p->has('matrix.0.cells', 1)
        ->has('declarations', 0)->missing('scopes.0.declaration_id')->where('matrix.0.cells.0.company_id', $this->company));
});

it('rechaza perímetros manipulados, versiones anteriores y altas parciales ante servicios duplicados', function () {
    $url = '/controles/alcances';
    $this->postJson($url, $this->base + ['company_id' => $this->company])->assertInvalid('company_id');
    $this->postJson($url, $this->base + ['company_ids' => [$this->company]])->assertInvalid('company_ids');
    $this->post($url, ['company_id' => $this->other, 'declaration_id' => null] + $this->base)->assertValid()->assertRedirect();
    $this->postJson($url, $this->base)->assertInvalid('service');
    $this->assertDatabaseCount('control_scopes', 1);
    $this->assertDatabaseMissing('control_scopes', ['company_id' => $this->company]);
    $this->post('/controles/declaraciones', ['previous_id' => $this->base['declaration_id'], 'group_name' => 'Grupo Uno',
        'statement' => 'Nuevo alcance', 'company_ids' => [$this->company]])->assertValid()->assertRedirect();
    $this->postJson($url, $this->base)->assertInvalid('declaration_id');
    $this->assertDatabaseCount('control_scopes', 1);
});
