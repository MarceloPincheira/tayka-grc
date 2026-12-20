<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

it('integra cobertura, expiración por filial, respaldo histórico, tratamiento y panel con permisos acotados', function () {
    $this->travelTo('2026-06-01 10:00');
    Storage::fake('private');
    $officer = User::factory()->create()->assignRole('oficial');
    $owner = User::factory()->create(['person_id' => DB::table('people')->insertGetId(['name' => 'Titular de seguridad'])]);
    $area = DB::table('areas')->insertGetId(['name' => 'Seguridad']);
    $function = DB::table('functions')->insertGetId(['name' => 'Revisar accesos']);
    $position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $viewer = User::factory()->create();
    $this->actingAs($officer);
    $this->post('/controles', ['name' => 'Accesos de nómina', 'code' => 'ACC-01', 'framework' => 'annex', 'edition' => '2022', 'guidance' => 'Revisión periódica'])->assertValid()->assertRedirect();
    $control = DB::table('controls')->sole()->id;
    $edition = DB::table('control_editions')->sole()->id;
    $companies = [];
    $versions = [];
    $scopes = [];
    foreach (['CL' => 'Chile', 'MX' => 'México'] as $country => $name) {
        $company = $companies[$country] = DB::table('companies')->insertGetId(compact('name', 'country'));
        DB::table('assignments')->insert([
            'company_id' => $company, 'position_id' => $position, 'area_id' => $area, 'function_id' => $function,
            'person_id' => $owner->person_id, 'starts_at' => now(),
        ]);
        $this->post('/controles/alcances', [
            'company_id' => $company, 'service' => 'Nómina', 'processes' => 'Pagos', 'stakeholders' => 'Personas',
            'needs' => 'Confidencialidad', 'period_from' => '2026-06-01', 'period_until' => '2026-06-30',
        ])->assertRedirect()->assertValid();
        $scope = $scopes[$country] = DB::table('control_scopes')->where('company_id', $company)->sole()->id;
        $this->post('/controles/decisiones', [
            'scope_id' => $scope, 'edition_id' => $edition, 'applicable' => true, 'justification' => 'Datos personales',
            'owner_position_id' => $position, 'review_on' => '2026-06-27',
        ])->assertRedirect()->assertValid();
        $decision = DB::table('control_decisions')->where('scope_id', $scope)->sole()->id;
        $this->post('/evidencias/solicitudes', [
            'owner_position_id' => $position, 'decision_ids' => [$decision], 'title' => "Autorizaciones $name", 'interval_days' => 0,
            'period_from' => '2026-06-01', 'period_until' => '2026-06-30', 'due_on' => '2026-06-30',
        ])->assertValid()->assertRedirect();
        $request = DB::table('evidence_requests')->where('decision_id', $decision)->sole()->id;
        $this->actingAs($owner)->post("/evidencias/solicitudes/$request/presentar", [
            'file' => UploadedFile::fake()->createWithContent('accesos.txt', "Listado de permisos de $name"),
            'valid_until' => $country === 'CL' ? '2026-06-30' : '2026-06-02',
        ])->assertRedirect()->assertValid();
        $version = $versions[$country] = DB::table('document_versions')->where('company_id', $company)->sole()->id;
        $this->post("/evidencias/versiones/$version/revisar", ['approved' => true])->assertForbidden();
        $this->actingAs($officer)->post("/evidencias/versiones/$version/revisar", ['approved' => true])->assertRedirect()->assertValid();
        $this->post("/controles/decisiones/$decision/evaluaciones", [
            'owner_position_id' => $position, 'measure' => 'Revisión de permisos', 'implemented' => true, 'version_id' => $version,
            'current_level' => 3, 'target_level' => 4, 'justification' => 'Permisos revisados',
        ])->assertRedirect()->assertValid();
    }
    $mexico = $companies['MX'];
    $asset = DB::table('assets')->insertGetId(['name' => 'Nómina', 'company_id' => $mexico]);
    $this->post('/riesgos', [
        'owner_position_id' => $position, 'company_id' => $mexico,
        'name' => 'Acceso no autorizado', 'asset_id' => $asset, 'threat' => 'Abuso', 'vulnerability' => 'Permisos excesivos', 'controls' => [$control],
    ])->assertValid()->assertRedirect();
    $risk = DB::table('risks')->sole()->id;
    $assessment = ['scale' => 5, 'impact' => 5, 'likelihood' => 3, 'kind' => 'residual', 'controls' => [$control], 'justification' => 'Prueba de permisos'];
    $this->post("/riesgos/$risk/evaluaciones", $assessment + ['assessed_on' => '2026-06-01'])->assertValid()->assertRedirect();
    $this->post('/acciones', [
        'owner_position_id' => $position, 'company_id' => $mexico,
        'name' => 'Limitar permisos', 'origin_type' => 'risk', 'origin_id' => $risk, 'effect' => 'Evitar modificaciones', 'due_on' => '2026-06-20',
    ])->assertValid()->assertRedirect();
    $this->get('/')->assertInertia(fn (Page $page) => $page->component('Workspace/Home')
        ->where('controls.0.coverage', 100)->where('controls.0.verified', true)->has('controls.0.cells', 2)
        ->where('risks.0.score', 15)->where('risks.0.pending', false)->where('records.actions.0.name', 'Limitar permisos'));
    $this->get('/?critical=60')->assertInertia(fn (Page $page) => $page->where('risks.0.critical', true));
    $this->get('/?critical=61')->assertInertia(fn (Page $page) => $page->where('risks.0.critical', false));
    $this->get('/?critical=101')->assertInvalid('critical');
    $this->travelTo('2026-06-03 10:00');
    $this->get('/')->assertInertia(fn (Page $page) => $page->where('controls.0.coverage', 100)
        ->where('controls.0.verified', false)->where('controls.0.cells.0.verified', true)->where('controls.0.cells.1.verified', false)
        ->where('risks.0.date', '2026-06-01')->where('risks.0.score', 15)->where('risks.0.pending', true)
        ->where('records.actions.0.date', '2026-06-20'));
    $this->post("/riesgos/$risk/evaluaciones", $assessment + ['assessed_on' => '2026-06-03'])->assertInvalid('controls');
    $this->get("/riesgos?id=$risk")->assertInertia(fn (Page $page) => $page
        ->where("records.0.residual.support.$control.0", $versions['MX'])->where('records.0.pending', true));
    $this->get('/?until=2026-06-01')->assertInertia(fn (Page $page) => $page
        ->where('controls.0.verified', true)->where('risks.0.pending', false)->where('risks.0.score', 15));
    foreach (['dashboard', 'control'] as $resource) {
        DB::table('privilege_requests')->insert([
            'user_id' => $viewer->id, 'requested_by' => $officer->id, 'resource' => $resource, 'action' => 'view',
            'resource_id' => $resource === 'control' ? $control : null, 'company_id' => $companies['CL'], 'status' => 'granted',
            'reason' => 'Seguimiento local', 'starts_at' => now(), 'ends_at' => now()->addHour(), 'granted_at' => now(),
        ]);
    }
    $this->actingAs($viewer)->get('/?scope='.$scopes['CL'])->assertInertia(fn (Page $page) => $page
        ->has('companies', 1)->has('controls.0.cells', 1)->where('controls.0.company_count', 2)
        ->where('controls.0.cells.0.company', 'Chile')->where('controls.0.cells.0.verified', true)
        ->where('controls.0.verified', false)->has('risks', 0)->has('records.actions', 0));
    $this->get('/?scope='.$scopes['MX'])->assertForbidden();
    $this->get('/evidencias/versiones/'.$versions['CL'])->assertForbidden();
    $this->travel(61)->minutes();
    $this->get('/')->assertInertia(fn (Page $page) => $page->has('companies', 0)->missing('controls')->missing('risks'));
});
