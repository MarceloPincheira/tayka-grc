<?php

use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Actions\ManageCommunications;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->position = DB::table('positions')->insertGetId(['name' => 'CTO']);
    $this->custodianPosition = DB::table('positions')->insertGetId(['name' => 'Custodia de prueba']);
    $this->officer = User::factory()->create();
    $this->officer->assignRole(Role::findOrCreate('oficial'));
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Chile', 'country' => 'CL']);
});

it('recorre causas y dependencias sin perder el origen ante ciclos', function () {
    $base = ['company_id' => $this->company, 'owner_position_id' => $this->position];
    foreach (['services' => 'Identidad', 'processes' => 'Ingreso', 'assets' => 'Identidades'] as $type => $name) {
        $this->post('/inventario/'.$type, $base + ['name' => $name, 'kind' => 'Información', 'custodian_position_id' => $this->custodianPosition, 'sensitivity' => 'Confidencial', 'criticality' => 'Alta'])->assertSessionHasNoErrors();
    }
    $nodes = collect(['assets', 'services', 'processes'])->map(fn ($t) => $t.':'.DB::table($t)->value('id'));
    foreach ([0, 1, 2] as $i) {
        $this->post('/inventario/dependencias', ['source' => $nodes[$i], 'target' => $nodes[($i + 1) % 3], 'reason' => 'Requiere datos'])->assertSessionHasNoErrors();
    }
    $this->get('/inventario?impact='.$nodes[0])->assertInertia(fn (Page $p) => $p->has('impact', 2));
});

it('finaliza un contrato sin afectar al mismo proveedor en otra filial', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'Perú', 'country' => 'PE']);
    $this->post('/inventario/suppliers', ['name' => 'Tercero'])->assertSessionHasNoErrors();
    foreach ([$other, $this->company] as $company) {
        $this->post('/inventario/contracts', ['company_id' => $company, 'supplier_id' => DB::table('suppliers')->value('id'), 'service' => 'Consultoría', 'owner_position_id' => $this->position, 'criticality' => 'Alta', 'starts_on' => '2026-01-01', 'evaluation' => 'Aprobado'])->assertSessionHasNoErrors();
    }
    $id = DB::table('contracts')->where('company_id', $other)->value('id');
    $this->post("/contratos/$id/terminar", ['ends_on' => '2026-05-30'])->assertSessionHasNoErrors();
    expect(DB::table('contracts')->whereNull('ends_on')->value('company_id'))->toBe($this->company);
});

it('respeta el aislamiento de notas privadas y conserva el chat desactivado', function () {
    $company = $this->company;
    $url = "/comunicaciones/$company";
    $this->post($url.'/canales', ['chat' => true, 'slack' => false])->assertSessionHasNoErrors();
    $id = DB::table('risks')->insertGetId(['company_id' => $company, 'name' => 'Continuidad', 'owner_position_id' => $this->position, 'threat' => 'Incendio', 'vulnerability' => 'Sede única', 'asset_id' => DB::table('assets')->insertGetId(['company_id' => $company, 'name' => 'Sala'])]);
    $thread = ['resource' => 'risks', 'object_id' => $id];
    $this->post($url, $thread + ['body' => 'Compartido', 'kind' => 'chat'])->assertSessionHasNoErrors();
    $this->post($url, $thread + ['body' => 'Confidencial', 'kind' => 'private'])->assertSessionHasNoErrors();
    $this->post($url.'/canales', ['chat' => false, 'slack' => false]);
    $this->post($url, $thread + ['body' => 'Mensaje nuevo', 'kind' => 'chat'])->assertForbidden();
    $this->get('/comunicaciones?company='.$company)->assertInertia(fn (Page $p) => $p->has('chat', 1)->has('notes', 1));
});

it('distingue objetos con el mismo número en el historial y exige permiso de bitácora', function () {
    Audit::record('indicator.created', 'indicators', 42);
    Audit::record('indicator.measured', 'indicators', 42);
    Audit::record('contract.ended', 'contracts', 42);
    Audit::record('indicator.created', 'indicators', 43);
    $path = '/bitacora?type=indicators&object=42';
    $this->get($path)->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 2)->where('rows.data.0.event', 'indicator.measured')
        ->where('rows.data.1.event', 'indicator.created'));
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
});

it('limita las búsquedas y protege las consultas de auditoría', function () {
    DB::table('assets')->insert(['name' => 'Tesorería', 'company_id' => $this->company]);
    $this->get('/buscar?q=Tesoreria')->assertInertia(fn (Page $p) => $p->has('results', 1));
    $this->actingAs(User::factory()->create())->get('/buscar?q=Tesoreria')->assertInertia(fn (Page $p) => $p->has('results', 0));
    $this->get('/bitacora')->assertForbidden();
});

function grantWorkspace(User $user, int $company, string $resource, string $action = 'view'): void
{
    DB::table('privilege_requests')->insert([
        'user_id' => $user->id, 'requested_by' => $user->id, 'resource' => $resource,
        'company_id' => $company, 'status' => 'granted', 'action' => $action,
        'reason' => 'Cobertura temporal en filial', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
    ]);
}

it('vincula el sistema a la integración por servicio y protege el inventario de otra filial', function () {
    $company = $this->company;
    $base = ['company_id' => $company, 'owner_position_id' => $this->position];
    $this->post('/inventario/assets', $base + ['name' => 'Identidad', 'custodian_position_id' => $this->custodianPosition, 'sensitivity' => 'Interna', 'criticality' => 'Alta', 'kind' => 'Sistema'])->assertValid()->assertRedirect();
    $this->post('/inventario/services', $base + ['name' => 'Verificación'])->assertValid()->assertRedirect();
    $this->post('/inventario/clients', ['name' => 'Banco'])->assertValid()->assertRedirect();
    $service = DB::table('services')->sole()->id;
    $asset = DB::table('assets')->sole()->id;
    $this->post('/inventario/dependencias', ['source' => "assets:$asset", 'target' => "services:$service", 'reason' => 'Valida ingresos'])->assertValid()->assertRedirect();
    $input = ['company_id' => $company, 'client_id' => DB::table('clients')->sole()->id, 'service_id' => $service, 'api' => 'Consulta', 'environment' => 'Productivo', 'permissions' => 'Lectura', 'data' => 'Estado', 'operations' => 'Consultar'];
    $this->post('/inventario/integrations', $input)->assertValid()->assertRedirect();
    $other = DB::table('companies')->insertGetId(['name' => 'Perú', 'country' => 'PE']);
    $secret = DB::table('services')->insertGetId(['company_id' => $other, 'name' => 'Tesorería', 'owner_position_id' => $this->position]);
    $this->post('/inventario/integrations', ['service_id' => $secret] + $input)->assertInvalid('service_id');
    $reader = User::factory()->create();
    grantWorkspace($reader, $company, 'inventory');
    $this->actingAs($reader)->get("/inventario?impact=assets:$asset")->assertInertia(fn (Page $p) => $p
        ->has('rows.services', 1)->has('impact', 3)->where('impact.0.path.0', 'Identidad · Valida ingresos')
        ->where('rows.assets.0.custodian_position_id', $this->custodianPosition)->where('rows.assets.0.sensitivity', 'Interna')
        ->where('rows.integrations.0.api', 'Consulta')->where('rows.integrations.0.permissions', 'Lectura'));
    $this->get("/inventario?impact=services:$secret")->assertNotFound();
    $this->get('/buscar?q=Tesoreria')->assertInertia(fn (Page $p) => $p->has('results', 0));
    $this->post('/inventario/integrations', $input)->assertForbidden();
    $this->travel(2)->hours();
    $this->get('/inventario')->assertForbidden();
    $this->get('/buscar?q=Identidad')->assertInertia(fn (Page $p) => $p->has('results', 0));
});

it('aísla las notas del oficial, comprueba el dominio de Slack y entrega el recordatorio una sola vez', function () {
    $company = $this->company;
    $url = "/comunicaciones/$company";
    $id = DB::table('actions')->insertGetId(['company_id' => $company, 'name' => 'Revisión', 'owner_position_id' => $this->position, 'due_on' => today()]);
    $item = ['resource' => 'actions', 'object_id' => $id];
    $this->post($url.'/canales', ['chat' => true, 'slack' => true])->assertValid()->assertRedirect();
    $this->post($url, $item + ['kind' => 'private', 'body' => 'Confidencial'])->assertValid()->assertRedirect();
    $this->post($url, $item + ['kind' => 'chat', 'body' => 'En revisión'])->assertValid()->assertRedirect();
    $slack = $item + ['kind' => 'slack', 'body' => 'Revisar el plazo', 'remind_on' => today()->toDateString()];
    $this->post($url, $slack + ['slack_url' => 'https://filial.slack.com.example.com/archives/T1/p3'])->assertInvalid('slack_url');
    $this->post($url, $slack + ['slack_url' => 'https://filial.slack.com/archives/T1/p3'])->assertValid()->assertRedirect();
    ManageCommunications::remind();
    ManageCommunications::remind();
    $this->assertDatabaseCount('inbox_messages', 1);
    $entry = DB::table('discussion_entries')->where('kind', 'slack')->sole()->id;
    $notice = DB::table('inbox_messages')->sole();
    $this->post("/bandeja/{$notice->id}/abrir")->assertRedirect("/comunicaciones?company=$company&entry=$entry");
    expect(DB::table('inbox_messages')->sole()->read_at)->not->toBeNull();
    $this->assertDatabaseCount('privilege_requests', 0);
    $this->post($url.'/canales', ['chat' => false, 'slack' => false])->assertValid()->assertRedirect();
    $reader = User::factory()->create();
    grantWorkspace($reader, $company, 'communication', 'manage');
    $this->actingAs($reader)->get('/comunicaciones')->assertInertia(fn (Page $p) => $p->has('chat', 0)->has('notes', 0));
    grantWorkspace($reader, $company, 'actions');
    $this->get('/comunicaciones')->assertInertia(fn (Page $p) => $p->has('chat', 2)->has('notes', 0)->where('chat.1.body', 'En revisión'));
    foreach (['chat', 'private'] as $kind) {
        $this->post($url, $item + ['kind' => $kind, 'body' => 'Nuevo'])->assertForbidden();
    }
    $this->get('/comunicaciones?company=999999')->assertForbidden();
    $this->assertDatabaseHas('discussion_entries', ['body' => 'Confidencial', 'user_id' => $this->officer->id]);
});

it('mide objetivos e indicadores por período y protege el detalle del panel', function () {
    $reader = User::factory()->create();
    $company = $this->company;
    $other = DB::table('companies')->insertGetId(['name' => 'Perú', 'country' => 'PE']);
    $base = ['company_id' => $company, 'unit' => '%', 'threshold' => '99.50', 'direction' => 'min'];
    $this->post('/indicadores', $base + ['kind' => 'OKR', 'name' => 'Disponibilidad'])->assertInvalid('objective');
    foreach (['KPI', 'KRI', 'OKR'] as $type) {
        $this->post('/indicadores', $base + ['kind' => $type, 'name' => $type, 'objective' => 'Mantener servicio'])->assertValid()->assertRedirect();
    }
    $this->post('/indicadores', ['company_id' => $other, 'kind' => 'KPI', 'name' => 'Perú', 'unit' => 'días'])->assertValid()->assertRedirect();
    $id = DB::table('indicators')->where('name', 'KPI')->value('id');
    $url = "/indicadores/$id/mediciones";
    foreach (['2024-07-02', '2024-08-01'] as $date) {
        $this->post($url, ['period' => $date, 'value' => '98.90'])->assertValid()->assertRedirect();
    }
    $this->post($url, ['period' => '2024-08-01', 'value' => 105])->assertInvalid('period');
    $this->get("/?company=$company&country=CL&from=2024-08-01&until=2024-08-31")->assertInertia(fn (Page $p) => $p
        ->where('editable', [$company])->has('indicators', 3)->has('indicators.0.history', 1)->where('indicators.0.history.0.period', '2024-08-01')
        ->where('indicators.0.editable', true)->where('indicators.0.direction', 'min')->where('indicators.2.objective', 'Mantener servicio'));
    grantWorkspace($reader, $company, 'dashboard');
    $this->actingAs($reader)->get('/')->assertInertia(fn (Page $p) => $p->has('companies', 1)->has('indicators', 3)->where('indicators.0.editable', false));
    $this->get('/?company='.$other)->assertInertia(fn (Page $p) => $p->has('indicators', 0));
    $this->get('/?scope=999999')->assertForbidden();
    $this->post($url, ['value' => 100, 'period' => '2024-07-31'])->assertForbidden();
});

it('muestra el vencimiento externo aunque haya cambiado el plazo interno y limita su destinatario', function () {
    $company = $this->company;
    $external = today()->subDays(2)->toDateString();
    $internal = today()->addMonth()->toDateString();
    $id = DB::table('actions')->insertGetId(['company_id' => $company, 'owner_position_id' => $this->position, 'name' => 'Revisión', 'due_on' => $external]);
    DB::table('action_commitments')->insert(['action_id' => $id, 'recipient' => 'Banco', 'due_on' => $external]);
    $this->post("/acciones/$id/avance", ['previous_owner_position_id' => $this->position, 'progress' => 50, 'due_on' => $internal, 'owner_position_id' => $this->position])->assertValid()->assertRedirect();
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('commitments.0.overdue', true)
        ->where('commitments.0.internal', $internal)->where('commitments.0.due_on', $external)->where('records.actions.0.progress', 50));
    $reader = User::factory()->create();
    grantWorkspace($reader, $company, 'dashboard');
    grantWorkspace($reader, $company, 'actions');
    $this->actingAs($reader)->get('/')->assertInertia(fn (Page $p) => $p->has('records.actions', 1)->has('commitments', 0));
});

it('distingue resultados homónimos por empresa sin revelar las demás sociedades al lector', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'Filial de pruebas', 'country' => 'PE']);
    foreach ([$other, $this->company] as $id) {
        DB::table('assets')->insert(['company_id' => $id, 'name' => 'Directorio interno', 'owner_position_id' => $this->position]);
    }
    $this->get('/buscar?q=Directorio')->assertInertia(fn (Page $p) => $p
        ->has('results', 2)->where('results.0.company', 'Filial de pruebas')->where('results.1.company', 'Chile'));

    $reader = User::factory()->create();
    grantWorkspace($reader, $this->company, 'inventory');
    $this->actingAs($reader)->get('/buscar?q=Directorio')->assertInertia(fn (Page $p) => $p
        ->has('results', 1)->where('results.0.company', 'Chile'))->assertDontSee('Filial de pruebas');
});

it('separa tipos de inventario con números iguales y prioriza coincidencias entre módulos', function () {
    $company = $this->company;
    $reader = User::factory()->create();
    $base = ['company_id' => $company, 'owner_position_id' => $this->position];
    $id = DB::table('assets')->insertGetId($base + ['name' => 'Contabilidad central']);
    DB::table('services')->insert($base + ['id' => $id, 'name' => 'Contabilidad privada']);
    grantWorkspace($reader, $company, 'inventory');
    DB::table('privilege_requests')->where('user_id', $reader->id)->update(['resource_id' => $id, 'inventory_type' => 'assets']);
    $this->actingAs($reader)->get('/buscar?q=Contabilidad')->assertInertia(fn (Page $p) => $p
        ->has('results', 1)->where('results.0.name', 'Contabilidad central'));
    DB::table('assets')->insert(array_map(fn ($i) => $base + ['name' => "Contabilidad sucursal $i"], range(1, 105)));
    DB::table('actions')->insert($base + ['name' => 'Contabilidad', 'due_on' => today()]);
    $this->actingAs($this->officer)->get('/buscar?q=Contabilidad')->assertInertia(fn (Page $p) => $p
        ->has('results', 100)->where('results.0.label', 'Acción')->where('results.0.name', 'Contabilidad'));
});

it('mantiene la última evaluación del corte sin consultas por riesgo ni datos fuera del permiso', function () {
    $reader = User::factory()->create();
    grantWorkspace($reader, $this->company, 'dashboard');
    grantWorkspace($reader, $this->company, 'risks');
    $base = ['company_id' => $this->company, 'owner_position_id' => $this->position, 'threat' => 'Incendio', 'vulnerability' => 'Sede única',
        'asset_id' => DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Sala'])];
    $id = DB::table('risks')->insertGetId($base + ['name' => 'Continuidad']);
    DB::table('risks')->insert(array_map(fn ($i) => $base + ['name' => "Sede $i"], range(1, 50)));
    foreach ([['2026-04-30', 10], ['2026-04-30', 20], ['2026-05-01', 25]] as [$day, $score]) {
        DB::table('risk_assessments')->insert(['risk_id' => $id, 'kind' => 'residual', 'assessed_on' => $day,
            'scale' => 5, 'impact' => 5, 'likelihood' => $score / 5, 'score' => $score, 'support' => '[]',
            'user_id' => $this->officer->id, 'justification' => 'Revisión']);
    }
    $this->actingAs($reader);
    DB::enableQueryLog();
    $this->get('/?country=CL&until=2026-04-30&critical=80')->assertInertia(fn (Page $p) => $p
        ->has('risks', 51)->where('risks.0.score', 20)->where('risks.0.date', '2026-04-30')->where('risks.0.critical', true));
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->filter(fn ($sql) => str_contains($sql, 'risk_assessments'))->count())->toBe(1);
    DB::table('privilege_requests')->where('resource', 'risks')->update(['resource_id' => $id]);
    $this->get('/?critical=100')->assertInertia(fn (Page $p) => $p->has('risks', 1)->where('risks.0.score', 25));
    $this->get('/?country=PE')->assertInertia(fn (Page $p) => $p->has('risks', 0));
    $this->travel(2)->hours();
    $this->get('/')->assertInertia(fn (Page $p) => $p->missing('risks'));
});

it('ofrece la edición de controles y omite accesos ambiguos o vencidos al navegar', function () {
    $this->post('/controles', ['code' => 'SG.1', 'name' => 'Seguimiento', 'framework' => 'annex', 'edition' => '2022',
        'guidance' => 'Orientación'])->assertValid();
    $this->post('/controles/alcances', [
        'company_id' => $this->company, 'service' => 'API', 'period_from' => today()->toDateString(),
        'period_until' => today()->addMonth()->toDateString(), 'processes' => 'Pagos', 'stakeholders' => 'Clientes',
        'needs' => 'Disponibilidad', 'cis_group' => 1, 'cis_edition' => '8.1',
    ])->assertValid();
    $this->post('/controles/decisiones', [
        'scope_id' => DB::table('control_scopes')->sole()->id, 'edition_id' => DB::table('control_editions')->sole()->id,
        'owner_position_id' => $this->position, 'applicable' => true, 'justification' => 'Contrato de pagos',
    ])->assertValid();
    $editor = User::factory()->create();
    grantWorkspace($editor, $this->company, 'control', 'update');
    grantWorkspace($editor, $this->company, 'inventory');
    DB::table('privilege_requests')->where('resource', 'inventory')->update(['resource_id' => 1]);
    $this->actingAs($editor)->get('/')->assertInertia(fn (Page $page) => $page
        ->where('auth.nav', fn ($urls) => $urls->contains('/controles') && ! $urls->contains('/inventario')));
    $this->get('/controles')->assertOk();
    $this->get('/buscar?q=Seguimiento')->assertInertia(fn (Page $page) => $page
        ->has('results', 1)->where('results.0.label', 'Control'));
    $this->get('/inventario')->assertForbidden();
    $this->travel(61)->minutes();
    $this->get('/')->assertInertia(fn (Page $page) => $page->where('auth.nav', fn ($urls) => ! $urls->contains('/controles')));
    $this->get('/controles')->assertForbidden();
    $this->get('/buscar?q=Seguimiento')->assertInertia(fn (Page $page) => $page->has('results', 0));
});

it('edita indicadores sin trasladar sus mediciones ni reinterpretar su unidad', function () {
    $data = ['name' => 'Tiempo', 'company_id' => $this->company, 'kind' => 'KPI', 'unit' => 'horas', 'direction' => 'max', 'threshold' => '4'];
    $this->post('/indicadores', $data)->assertValid();
    $id = DB::table('indicators')->soleValue('id');
    $path = "/indicadores/$id";
    $this->post("$path/mediciones", ['period' => '2023-02-01', 'value' => 5])->assertValid();
    $this->get('/?view=indicadores&from=2024-01-01')->assertInertia(fn (Page $p) => $p
        ->where('indicators.0.has_measurements', true)->has('indicators.0.history', 0));
    $this->post('/indicadores', ['name' => 'Otra'] + $data)->assertValid();
    $this->post($path, ['name' => 'Otra'] + $data)->assertInvalid('name');
    $this->post($path, ['company_id' => 999999] + $data)->assertInvalid('company_id');
    $this->post($path, ['unit' => 'días'] + $data)->assertInvalid('unit');
    $this->post($path, ['kind' => 'KRI'] + $data)->assertInvalid('kind');
    $this->post($path, ['name' => 'Restauración', 'threshold' => '6'] + $data)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('measurements', ['indicator_id' => $id, 'value' => 5]);
    $this->assertDatabaseHas('indicators', ['id' => $id, 'name' => 'Restauración', 'unit' => 'horas', 'threshold' => 6]);
    $this->actingAs(User::factory()->create())->post($path, $data)->assertForbidden();
    expect(DB::table('audit_events')->where('event', 'indicator.updated')->count())->toBe(1);
});

it('ordena toda la bitácora antes de paginar y valida los criterios', function () {
    foreach (range(1, 42) as $i) {
        Audit::record(sprintf('sample.%02d', $i), 'examples', $i);
    }
    $url = '/bitacora?type=examples&sort=event&direction=asc';
    $this->get($url)->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 40)->where('rows.data.0.event', 'sample.01')
        ->where('rows.next_page_url', fn ($next) => str_contains($next, 'sort=event') && str_contains($next, 'direction=asc')));
    $this->get($url.'&page=2')->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 2)->where('rows.data.1.event', 'sample.42'));
    $this->get('/bitacora?type=examples&sort=event&direction=desc')->assertInertia(fn (Page $page) => $page
        ->where('rows.data.0.event', 'sample.42'));
    $this->get('/bitacora?sort=changes&direction=otro')->assertInvalid(['sort', 'direction']);
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
});

it('mantiene las páginas de bitácora estables ante lecturas y altas posteriores', function () {
    foreach (range(1, 42) as $i) {
        Audit::record(sprintf('sample.%02d', $i), 'examples', $i);
    }
    $url = '/bitacora?sort=created_at&direction=desc';
    $first = $this->get($url)->assertOk()->inertiaProps('rows');
    Audit::record('example.new', 'examples', 43);
    $second = $this->get($first['next_page_url'])->assertOk()->inertiaProps('rows');
    expect(array_column($second['data'], 'event'))->toBe(['sample.02', 'sample.01']);

    $back = $this->get($second['prev_page_url'])->assertOk()->inertiaProps('rows');
    expect(array_column($back['data'], 'id'))->toBe(array_column($first['data'], 'id'))
        ->and(DB::table('audit_events')->where('event', 'audit.read')->count())->toBe(3);
    $this->get($url)->assertInertia(fn (Page $page) => $page->where('rows.data.0.event', 'audit.read'));
    $this->actingAs(User::factory()->create())->get($first['next_page_url'])->assertForbidden();
});

it('delimita la paginación de bitácora a los registros filtrados y valida su corte', function () {
    foreach (range(1, 41) as $i) {
        Audit::record(sprintf('sample.%02d', $i), 'examples', $i);
    }
    $last = DB::table('audit_events')->where('object_type', 'examples')->max('id');
    Audit::record('other.new', 'other', 1);
    $url = '/bitacora?type=examples&sort=event&direction=asc';
    $next = $this->get($url)->assertOk()->inertiaProps('rows.next_page_url');
    parse_str(parse_url($next, PHP_URL_QUERY), $query);
    expect($query['snapshot'] ?? null)->toBe((string) $last);
    Audit::record('sample.00', 'examples', 42);
    $this->get($next)->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 1)->where('rows.data.0.event', 'sample.41'));
    $this->get($url.'&snapshot=-1')->assertInvalid('snapshot');
});

it('permite volver de una página vacía de bitácora sin enviar un corte inválido', function () {
    $previous = $this->get('/bitacora?type=empty.example&page=2')->assertOk()->inertiaProps('rows.prev_page_url');
    $this->get($previous)->assertOk()->assertInertia(fn (Page $page) => $page
        ->where('filters.type', 'empty.example')->has('rows.data', 0));
});

it('ordena los números de objeto de bitácora por valor dentro de cada tipo', function () {
    foreach ([10, 2, 'list', 1] as $id) {
        Audit::record('sample.created', 'examples', $id);
    }
    Audit::record('sample.created', 'others', 3);
    $url = '/bitacora?event=sample.created&sort=object&direction=';
    $ids = fn (string $direction) => array_column($this->get($url.$direction)->assertOk()->inertiaProps('rows.data'), 'object_id');
    expect($ids('asc'))->toBe(['1', '2', '10', 'list', '3'])
        ->and($ids('desc'))->toBe(['3', 'list', '10', '2', '1']);
});

it('calcula vencimientos al corte y excluye altas posteriores aunque el plazo sea anterior', function () {
    $cutoff = today()->subDays(4);
    $base = ['company_id' => $this->company, 'owner_position_id' => $this->position, 'due_on' => $cutoff];
    $current = DB::table('actions')->insertGetId($base + ['name' => 'Disponible', 'created_at' => $cutoff->copy()->addHours(18)]);
    $later = DB::table('actions')->insertGetId($base + ['name' => 'Incorporación posterior', 'created_at' => today()]);
    foreach ([$current, $later] as $action) {
        DB::table('action_commitments')->insert(['action_id' => $action, 'recipient' => 'Revisión', 'due_on' => $cutoff, 'created_at' => $cutoff]);
    }
    DB::table('action_commitments')->insert(['action_id' => $current, 'recipient' => 'Registro posterior', 'due_on' => $cutoff, 'created_at' => today()]);

    $this->get('/?until='.$cutoff->copy()->subDay()->toDateString())->assertInertia(fn (Page $page) => $page
        ->has('records.actions', 0)->has('commitments', 0));
    $this->get('/?until='.$cutoff->toDateString())->assertInertia(fn (Page $page) => $page
        ->where('commitments.0.overdue', false)->has('commitments', 1)
        ->has('records.actions', 1)->where('records.actions.0.id', $current));
    $this->get('/?until='.$cutoff->copy()->addDay()->toDateString())->assertInertia(fn (Page $page) => $page
        ->where('commitments.0.overdue', true)->has('commitments', 1));
    $this->get('/')->assertInertia(fn (Page $page) => $page->has('commitments', 3)->has('records.actions', 2));
});

it('resuelve el acceso a las fuentes de indicadores en conjunto al consultar varias empresas', function () {
    $reader = User::factory()->create();
    $this->actingAs($reader);
    grantWorkspace($reader, $this->company, 'dashboard');
    grantWorkspace($reader, $this->company, 'incidents');
    $consultas = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/?view=indicadores')->assertOk();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn ($entry) => str_contains($entry['query'], 'privilege_requests')
            && array_intersect(['incidents', 'document'], $entry['bindings']))->count();
    };
    $initial = $consultas();
    foreach (range(1, 4) as $index) {
        $company = DB::table('companies')->insertGetId(['name' => "Empresa de ensayo $index", 'country' => 'CL']);
        grantWorkspace($reader, $company, 'dashboard');
    }
    expect($consultas())->toBeLessThanOrEqual($initial);
});
