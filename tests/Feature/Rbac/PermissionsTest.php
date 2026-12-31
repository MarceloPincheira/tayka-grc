<?php

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\Participants;
use App\Exchange\Policies\ExchangePolicy;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Queries\NavigationQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->freezeTime();
    $this->member = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Primera de prueba', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Segunda de prueba', 'country' => 'CL']);
});

it('comprueba cada permiso y denegación de la plantilla en dos empresas y en el corte', function (string $profile, string $root, string $link) {
    $id = rbacGrant($this->member, $profile, $this->company);
    foreach (Catalog::operations() as $code => $data) {
        $allowed = in_array($code, Catalog::profiles()[$profile]['permissions'], true);
        expect(Permissions::allows($this->member, $code, 1, $this->company))->toBe($allowed, $code);
        expect(Permissions::allows($this->member, $code, 1, $this->other))->toBeFalse();
    }
    expect(Scope::companies($this->member, $root)->pluck('id')->all())->toBe([$this->company]);
    expect($this->member->allows('manage', $root, 1, $this->company))->toBeFalse();
    expect(app(NavigationQuery::class)->forUser($this->member)['nav'])->toContain($link);
    $this->travel(1)->day();
    expect($this->member->allows('view', $root, 1, $this->company))->toBeFalse();
    expect(Scope::companies($this->member, $root))->toBeEmpty();
})->with([['P02', 'dashboard', '/?view=indicadores'], ['P03', 'control', '/controles'], ['P04', 'risks', '/riesgos'], ['P05', 'actions', '/acciones']]);

it('conserva una vía independiente y recalcula requisitos directos al revocar', function () {
    $view = rbacGrant($this->member, 'control.view', $this->company);
    rbacGrant($this->member, 'control.assess', $this->company);
    $template = rbacGrant($this->member, 'P03', $this->company);
    rbacGrant($this->member, 'control.view', $this->other);
    expect(Scope::companies($this->member, 'control', 'update', 'control.assess'))->toHaveCount(1);
    DB::table('privilege_requests')->where('id', $template)->update(['status' => 'revoked']);
    expect($this->member->allows('update', 'control', 3, $this->company, 'control.assess'))->toBeTrue();
    DB::table('privilege_requests')->where('id', $view)->update(['status' => 'revoked']);
    expect($this->member->allows('update', 'control', 3, $this->company, 'control.assess'))->toBeFalse();
});

it('distingue registros de mismo número y no extiende el ámbito de un requisito', function () {
    rbacGrant($this->member, 'assets.view', $this->company, 1);
    rbacGrant($this->member, 'P05', $this->company, 1);
    expect($this->member->allows('manage', 'actions', 1, $this->company, 'actions.progress'))->toBeTrue();
    expect($this->member->allows('manage', 'actions', 2, $this->company, 'actions.progress'))->toBeFalse();
    expect($this->member->allows('manage', 'actions', 1, $this->company, 'actions.close'))->toBeFalse();
    expect(Permissions::allows($this->member, 'assets.view', 1, $this->company))->toBeTrue();
    expect(Permissions::allows($this->member, 'services.view', 1, $this->company))->toBeFalse();
    expect(Permissions::covers($this->member, 'assets.view', null, $this->company, now()->toDateTimeString(), null))->toBeFalse();
});

it('separa la vista del panel y los indicadores y restringe el mantenimiento a cada facultad', function () {
    rbacGrant($this->member, 'dashboard.view', $this->company);
    rbacGrant($this->member, 'indicators.view', $this->other);
    $this->actingAs($this->member)->get('/')->assertOk();
    expect(Scope::companies($this->member, 'dashboard', 'view', 'indicators.view')->pluck('id')->all())->toBe([$this->other]);
    expect($this->member->allows('manage', 'dashboard', null, $this->other, 'indicators.measure'))->toBeFalse();
    rbacGrant($this->member, 'indicators.measure', $this->other);
    expect($this->member->allows('manage', 'dashboard', null, $this->other, 'indicators.measure'))->toBeTrue();
    expect($this->member->allows('manage', 'dashboard', null, $this->other, 'indicators.update'))->toBeFalse();
});

it('exige autorización conjunta para intercambiar acciones y no extiende el permiso a otras empresas', function () {
    $policy = app(ExchangePolicy::class);
    rbacGrant($this->member, 'exchange.export', $this->company);
    rbacGrant($this->member, 'actions.view', $this->other);
    expect($policy->permits($this->member, $this->company, 'actions'))->toBeFalse();
    rbacGrant($this->member, 'P05', $this->company);
    expect($policy->permits($this->member, $this->company, 'actions'))->toBeTrue();
    expect($policy->permits($this->member, $this->company, 'actions', true))->toBeFalse();
});

it('limita la creación de cuestionarios e inventario al tipo y empresa concedidos', function () {
    foreach (['diligence.view', 'diligence.create', 'assets.view', 'assets.create'] as $code) {
        rbacGrant($this->member, $code, $this->company);
    }
    $this->actingAs($this->member)->get('/inventario')->assertOk();
    $this->get('/terceros')->assertOk()->assertInertia(fn ($page) => $page->has('companies', 1));
    expect($this->member->allows('manage', 'inventory', null, $this->company, 'services.create'))->toBeFalse();
    expect($this->member->allows('manage', 'inventory', null, $this->company, 'assets.create'))->toBeTrue();
});

it('separa la lectura, descarga y edición de documentos por empresa', function () {
    $version = (object) ['document_id' => 1, 'company_id' => $this->company, 'kind' => 'procedure'];
    rbacGrant($this->member, 'document.view', $this->company);
    rbacGrant($this->member, 'document.update', $this->company);
    expect(DocumentPolicy::manage($this->member, $version, 'update'))->toBeTrue();
    expect(DocumentPolicy::manage($this->member, $version, 'publish'))->toBeFalse();
    $version->kind = 'policy';
    expect(DocumentPolicy::manage($this->member, $version, 'update'))->toBeFalse();
});

it('mantiene las 43 combinaciones históricas únicamente en su ámbito y rechaza códigos ajenos', function () {
    $actor = $this->member;
    foreach (AccessPolicy::RESOURCES as $resource) {
        foreach (AccessPolicy::actionsFor($resource) as $action) {
            $grant = DB::table('privilege_requests')->insertGetId(['user_id' => $actor->id, 'requested_by' => $actor->id,
                'company_id' => $resource === 'audit_events' ? null : $this->company, 'action' => $action, 'resource' => $resource,
                'status' => 'granted', 'starts_at' => now(), 'reason' => 'Compatibilidad de una concesión histórica']);
            expect($actor->allows($action, $resource, null, $this->company))->toBeTrue("$resource.$action");
            expect($actor->allows($action, $resource, null, $this->other))->toBe($resource === 'audit_events');
            expect($actor->allows($action, $resource, null, $this->company, $resource.'.future'))->toBeFalse();
            DB::table('privilege_requests')->where('id', $grant)->update(['status' => 'revoked']);
            expect($actor->allows($action, $resource, null, $this->company))->toBeFalse();
        }
    }
    rbacGrant($actor, 'P04', $this->company);
    expect($actor->allows('manage', 'actions', 1, $this->company, 'risks.update'))->toBeFalse();
});

it('protege los encargos de evidencia y acuses contra una designación de auditor pendiente', function () {
    $assignment = DB::table('privilege_requests')->insertGetId([
        'user_id' => $this->member->id, 'requested_by' => User::factory()->create()->id, 'resource' => 'auditor', 'action' => 'grant',
        'company_id' => $this->company, 'scope_kind' => 'R', 'scope_type' => 'audits', 'resource_id' => 1, 'status' => 'pending',
        'starts_at' => now()->addDay(), 'ends_at' => now()->addWeek(), 'reason' => 'Designación futura',
    ]);
    expect(fn () => Participants::require($this->member->id))->toThrow(ValidationException::class);
    DB::table('privilege_requests')->where('id', $assignment)->update(['status' => 'revoked']);
    expect(Participants::eligible()->whereKey($this->member->id)->exists())->toBeTrue();
});

it('distingue en el menú la consulta de auditoría, revisión por dirección y biblioteca sin registros', function () {
    rbacGrant($this->member, 'audits.view', $this->company);
    rbacGrant($this->member, 'document.view', $this->company);
    rbacGrant($this->member, 'document.create', $this->company);
    $navigation = app(NavigationQuery::class);
    $nav = $navigation->forUser($this->member)['nav'];
    expect($nav)->toContain('/auditorias', '/evidencias?view=documentos');
    expect($nav)->not->toContain('/revision-direccion');
    rbacGrant($this->member, 'direction.view', $this->company);
    expect($navigation->forUser($this->member)['nav'])->toContain('/revision-direccion');
});

it('limita la bitácora delegada a metadatos y no incluye campos de expedientes en Inertia', function () {
    $osi = User::factory()->create()->assignRole('oficial');
    DB::table('privilege_requests')->insert(['user_id' => $this->member->id, 'requested_by' => $osi->id, 'resource' => 'permission',
        'scope_kind' => 'G', 'permission_code' => 'audit_events.view', 'action' => 'grant', 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Revisión técnica']);
    $this->actingAs($osi);
    Audit::record('synthetic.updated', 'synthetic', 42, ['content' => 'Notas de prueba internas']);
    $url = '/bitacora?type=synthetic';
    $this->get($url)->assertOk()->assertSee('Notas de prueba internas');
    $this->actingAs($this->member)->get($url)->assertOk()->assertSee('synthetic.updated')->assertDontSee('Notas de prueba internas');
});
