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
    $this->actingAs($this->officer)->put('/organizacion/grupo', ['name' => 'Grupo Uno', 'revision' => 0])->assertValid();
    $this->post('/controles/declaraciones', [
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

describe('Excepciones por empresa en aplicabilidad', function () {
    beforeEach(function () {
        $this->post('/controles/alcances', $this->base)->assertValid();
        $this->post('/controles', ['code' => 'A.5.1', 'name' => 'Política', 'framework' => 'annex',
            'edition' => '2022', 'guidance' => 'Orientación'])->assertValid();
        $this->request = [
            'scope_id' => DB::table('control_scopes')->where('company_id', $this->company)->soleValue('id'),
            'declaration_id' => $this->base['declaration_id'],
            'edition_id' => DB::table('control_editions')->soleValue('id'),
            'owner_position_id' => DB::table('positions')->insertGetId(['name' => 'Coordinación']),
            'applicable' => true, 'justification' => 'Gestión local',
        ];
    });

    it('conserva el servicio por empresa al desactivar o cambiar la identidad corporativa', function (bool $removed) {
        if ($removed) {
            $this->put('/organizacion/grupo', ['enabled' => false, 'revision' => 1])->assertValid();
        } else {
            $this->put('/organizacion/grupo', ['name' => 'Nueva identidad', 'revision' => 1])->assertValid();
        }
        $this->postJson('/controles/alcances', ['service' => 'Consulta'] + $this->base)->assertInvalid('declaration_id');
        $this->postJson('/controles/decisiones', $this->request)->assertInvalid('scope_id');
        $this->post('/controles/decisiones', ['declaration_id' => null] + $this->request)->assertValid();
        expect(DB::table('control_decisions')->soleValue('scope_id'))->toBe($this->request['scope_id']);
        $this->assertDatabaseCount('control_scopes', 2);
    })->with([true, false]);

    it('decide solo para la segunda empresa y permite completar la primera después sin duplicar ni ampliar la decisión', function () {
        $otherScope = DB::table('control_scopes')->where('company_id', $this->other)->soleValue('id');
        $this->post('/controles/alcances', ['service' => 'Otro servicio'] + $this->base)->assertValid();
        $this->post('/controles/alcances', ['period_until' => '2027-05-31'] + $this->base)->assertValid();
        $this->post('/controles/decisiones', $this->request + ['company_ids' => [(string) $this->other]])->assertValid()->assertRedirect();
        expect(DB::table('control_decisions')->soleValue('scope_id'))->toBe($otherScope);
        $changes = DB::table('audit_events')->where('event', 'control.decision')->soleValue('changes');
        expect(json_decode($changes, true))->toMatchArray([
            'scope_ids' => [$otherScope], 'company_ids' => [$this->other],
        ]);
        $this->postJson('/controles/decisiones', $this->request + ['company_ids' => [$this->company, $this->other]])->assertInvalid('scope_id');
        $this->assertDatabaseCount('control_decisions', 1);
        $this->post('/controles/decisiones', ['applicable' => false, 'company_ids' => [$this->company]] + $this->request)->assertValid()->assertRedirect();
        $this->assertDatabaseHas('control_decisions', ['scope_id' => $this->request['scope_id'], 'applicable' => false]);
        $this->assertDatabaseCount('control_decisions', 2);
        $this->assertDatabaseCount('control_scopes', 6);
        $this->get('/controles')->assertInertia(fn (Page $p) => $p->has('declarations', 1)->has('declarations.0.companies', 2));
    });

    it('rechaza la operación completa si falta permiso para algún destino y admite el subconjunto autorizado', function () {
        rbacGrant($this->reader, 'control.view', $this->company);
        rbacGrant($this->reader, 'control.applicability', $this->company);
        rbacGrant($this->reader, 'control.view', $this->other);
        $this->actingAs($this->reader)->postJson('/controles/decisiones', $this->request + ['company_ids' => [$this->company, $this->other]])->assertForbidden();
        $this->assertDatabaseCount('control_decisions', 0);
        $this->post('/controles/decisiones', $this->request + ['company_ids' => [$this->company]])->assertValid()->assertRedirect();
        expect(DB::table('control_decisions')->soleValue('scope_id'))->toBe($this->request['scope_id']);
    });

    it('mantiene los destinos ya decididos separados de los filtros de la matriz y de su fecha de corte', function () {
        $this->post('/controles/decisiones', ['applicable' => false, 'company_ids' => [$this->company]] + $this->request)->assertValid();
        $control = DB::table('control_decisions')->soleValue('control_id');
        foreach (['company_id='.$this->other, 'country=PE', 'date=2026-05-30', 'date=2028-01-01'] as $filter) {
            $this->get('/controles?'.$filter)->assertInertia(fn (Page $p) => $p->has('matrix', 0)
                ->where('decidedScopes', [$control => [$this->request['scope_id']]]));
        }
    });

    it('no incluye los destinos ya decididos en la respuesta de un lector sin gestión del grupo', function () {
        $this->post('/controles/decisiones', $this->request)->assertValid();
        rbacGrant($this->reader, 'control.view', $this->company);
        $this->actingAs($this->reader)->get('/controles')->assertInertia(fn (Page $p) => $p->has('matrix.0.cells', 1)
            ->has('declarations', 0)->has('decidedScopes', 0));
    });

    it('rechaza selecciones vacías, repetidas, ajenas o en un alcance individual', function () {
        $outside = DB::table('companies')->insertGetId(['name' => 'Nueva', 'country' => 'AR']);
        foreach ([[], null, [$this->company, $outside]] as $ids) {
            $this->postJson('/controles/decisiones', $this->request + ['company_ids' => $ids])->assertInvalid('company_ids');
        }
        $this->postJson('/controles/decisiones', $this->request + ['company_ids' => [$this->company, (string) $this->company]])->assertInvalid('company_ids.0');
        $this->post('/controles/alcances', ['company_id' => $outside, 'declaration_id' => null] + $this->base)->assertValid();
        $single = DB::table('control_scopes')->where('company_id', $outside)->soleValue('id');
        $this->postJson('/controles/decisiones', ['scope_id' => $single, 'declaration_id' => null, 'company_ids' => [$outside]] + $this->request)
            ->assertInvalid('company_ids');
        $this->assertDatabaseCount('control_decisions', 0);
    });

    it('exige el servicio íntegro aunque la empresa faltante no se haya marcado', function () {
        DB::table('control_scopes')->where('company_id', $this->other)->delete();
        $this->postJson('/controles/decisiones', $this->request + ['company_ids' => [$this->company]])->assertInvalid('scope_id');
        $this->assertDatabaseCount('control_decisions', 0);
    });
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
