<?php

use App\Compliance\Data\BenchmarkData;
use App\Compliance\Data\ControlFiltersData;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\ControlMatrixQuery;
use App\Compliance\Queries\Coverage;
use App\Compliance\Queries\EvidenceRequestQuery;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Review\Queries\DocumentImpact;
use App\Risk\Queries\ResolvedTopicQuery;
use App\Support\Queries\NoticeVisibility;
use App\Support\Services\Inbox;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->travelTo('2026-06-01 10:00:00');
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole(Role::findOrCreate('oficial'));
    $this->owner = User::factory()->create();
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Chile', 'country' => 'CL']);
    assignControlPosition($this->owner, $this->company, $this->position);
    $this->actingAs($this->officer);
});

function assignControlPosition(User $user, int $company, int $position): int
{
    if (! $user->person_id) {
        $user->update(['person_id' => DB::table('people')->insertGetId(['name' => $user->name])]);
    }
    DB::table('areas')->insertOrIgnore(['name' => 'Seguridad']);
    DB::table('functions')->insertOrIgnore(['name' => 'Revisar evidencias']);

    return DB::table('assignments')->insertGetId([
        'person_id' => $user->person_id, 'company_id' => $company, 'position_id' => $position, 'starts_at' => now(),
        'area_id' => DB::table('areas')->where('name', 'Seguridad')->value('id'),
        'function_id' => DB::table('functions')->where('name', 'Revisar evidencias')->value('id'),
    ]);
}

function catalogEntry(string $code = 'A.1', string $framework = 'annex', string $edition = '2022'): int
{
    test()->post('/controles', [
        'code' => $code, 'name' => "Control $code", 'framework' => $framework, 'edition' => $edition,
        'guidance' => $framework === 'annex' ? 'Orientación 27002' : null,
    ])->assertRedirect()->assertSessionHasNoErrors();

    return DB::table('control_editions')->max('id');
}

function controlScope(int $company, string $service = 'API', string $from = '2026-06-01'): int
{
    test()->post('/controles/alcances', [
        'company_id' => $company, 'service' => $service, 'period_from' => $from, 'period_until' => '2026-09-30',
        'processes' => 'Pagos', 'stakeholders' => 'Clientes', 'needs' => 'Disponibilidad', 'cis_group' => 1, 'cis_edition' => '8.1',
    ])->assertRedirect()->assertSessionHasNoErrors();

    return DB::table('control_scopes')->max('id');
}

function controlDecision(int $scope, int $edition, bool $applicable = true): int
{
    test()->post('/controles/decisiones', [
        'scope_id' => $scope, 'edition_id' => $edition, 'applicable' => $applicable, 'justification' => 'Contrato de pagos',
        'owner_position_id' => test()->position,
    ])->assertRedirect()->assertSessionHasNoErrors();

    return DB::table('control_decisions')->max('id');
}

function measureControl(int $decision, int $position, ?int $version = null): void
{
    test()->post("/controles/decisiones/$decision/evaluaciones", [
        'implemented' => true, 'measure' => 'Redundancia', 'owner_position_id' => $position, 'justification' => 'Informe de pruebas',
        'current_level' => $version ? 0 : null, 'target_level' => $version ? 4 : null, 'version_id' => $version,
    ])->assertRedirect()->assertSessionHasNoErrors();
}

/** @param list<int> $decisions */
function requestSupport(int $position, array $decisions, int $interval = 0): int
{
    test()->post('/evidencias/solicitudes', [
        'decision_ids' => $decisions, 'owner_position_id' => $position, 'title' => 'Operación', 'period_from' => '2026-06-01',
        'period_until' => '2026-06-01', 'due_on' => '2026-06-02', 'interval_days' => $interval,
    ])->assertRedirect()->assertSessionHasNoErrors();

    return DB::table('evidence_requests')->max('id');
}

function sendSupport(int $request): int
{
    test()->post("/evidencias/solicitudes/$request/presentar", [
        'file' => UploadedFile::fake()->createWithContent('prueba.txt', 'contenido de la prueba'),
        'valid_until' => '2026-06-02',
    ])->assertRedirect()->assertSessionHasNoErrors();

    return DB::table('document_versions')->max('id');
}

function reviewSupport(int $version, bool $approved = true): void
{
    test()->post("/evidencias/versiones/$version/revisar", [
        'approved' => $approved, 'comment' => $approved ? 'Conforme' : 'Corregir el período',
    ])->assertRedirect()->assertSessionHasNoErrors();
}

it('evalúa sin duplicar la medida y conserva el texto histórico y los requisitos de madurez', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    measureControl($decision, $this->position);
    $url = "/controles/decisiones/$decision/evaluaciones";
    $input = ['implemented' => false, 'owner_position_id' => $this->position, 'justification' => 'Plan en curso'];
    $this->post($url, $input)->assertValid()->assertRedirect();
    $this->post($url, $input + ['current_level' => 2, 'target_level' => 3])->assertInvalid('version_id');
    $this->post($url, ['justification' => ''] + $input)->assertInvalid('justification');
    $this->actingAs($this->owner)->post($url, $input)->assertForbidden();
    $this->actingAs($this->officer)->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('matrix.0.cells.0.history', 2)
        ->where('matrix.0.cells.0.history.0.measure', '')
        ->where('matrix.0.cells.0.history.1.measure', 'Redundancia')
        ->where('measures', []));
});

it('evalúa con los nombres del alcance y conserva su fotografía al cambiar una medida', function () {
    $scope = controlScope($this->company);
    $decision = controlDecision($scope, catalogEntry());
    $other = controlDecision($scope, catalogEntry('A.2'));
    $base = ['procedure' => 'Probar restauración', 'steps' => ['Verificar copia'], 'interval_days' => 7,
        'first_due_on' => '2026-06-05', 'owner_position_id' => $this->position];
    foreach (['Copias' => $decision, 'Restauración' => $decision, 'Inventario' => $other] as $name => $id) {
        $this->post('/controles/medidas', $base + ['name' => $name, 'decision_ids' => [$id]])->assertValid();
    }
    $url = "/controles/decisiones/$decision/evaluaciones";
    $input = ['implemented' => true, 'owner_position_id' => $this->position, 'justification' => 'Prueba verificada'];
    $this->post($url, $input + ['measure' => 'Descripción del navegador'])->assertValid()->assertRedirect();
    $first = DB::table('control_measures')->where('name', 'Copias')->value('id');
    $this->post("/controles/medidas/$first", $base + ['name' => 'Copias diarias', 'decision_ids' => [$decision]])->assertValid();
    $this->post($url, $input)->assertValid()->assertRedirect();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.history.0.measure', "Copias diarias\nRestauración")
        ->where('matrix.0.cells.0.history.1.measure', "Copias\nRestauración"));
});

it('integra solicitudes iniciadas y respaldos vigentes sin duplicar correcciones ni reutilizaciones', function () {
    $scope = controlScope($this->company);
    $first = controlDecision($scope, catalogEntry());
    $other = controlDecision($scope, catalogEntry('A.2'));
    measureControl($first, $this->position);
    $request = requestSupport($this->position, [$first]);
    $this->actingAs($this->owner);
    $observed = sendSupport($request);
    $this->actingAs($this->officer);
    reviewSupport($observed, false);
    $this->actingAs($this->owner);
    $approved = sendSupport($request);
    $this->actingAs($this->officer);
    reviewSupport($approved);
    DB::table('control_support')->insert(['decision_id' => $other, 'version_id' => $approved, 'created_at' => now()]);
    requestSupport($this->position, [$first]);
    $future = requestSupport($this->position, [$first]);
    DB::table('evidence_requests')->where('id', $future)->update(['period_from' => '2026-06-02', 'period_until' => '2026-06-02']);

    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.evidence_summary', ['approved' => 1, 'required' => 2])
        ->where('matrix.0.cells.0.verified', true)
        ->where('matrix.1.cells.0.evidence_summary', ['approved' => 0, 'required' => 0])
        ->has('matrix.1.cells.0.documents', 1)
        ->has('evidenceWork.items', 3)->has('evidenceWork.decisions', 2)
        ->where('evidenceWork.positions.0.id', $this->position)
        ->where("evidenceWork.staffed.$this->company", [$this->position]));
    $this->travel(2)->days();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.evidence_summary', ['approved' => 0, 'required' => 3])
        ->where('matrix.0.cells.0.implemented', true)
        ->where('matrix.0.cells.0.verified', false));
    $this->get('/controles?date=2026-06-01')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.evidence_summary', ['approved' => 1, 'required' => 2]));
});

it('integra el trabajo del control respetando alcance, titular y permiso de ver la ficha', function () {
    $scope = controlScope($this->company);
    $decision = controlDecision($scope, catalogEntry());
    $other = controlDecision(controlScope($this->company, 'Otro servicio'), catalogEntry('A.2'));
    $request = requestSupport($this->position, [$decision]);
    requestSupport($this->position, [$other]);
    $url = "/controles?tab=cobertura&decision_id=$decision";
    $this->get("/controles?scope_id=$scope")->assertInertia(fn (Page $page) => $page
        ->has('evidenceWork.decisions', 1)->where('evidenceWork.decisions.0.id', $decision)
        ->where('evidenceWork.decisions.0.control_label', 'A.1 · Control A.1')
        ->has('evidenceWork.items', 1)->where('evidenceWork.items.0.id', $request)
        ->where('evidenceWork.items.0.control_url', $url)->where('evidenceWork.items.0.is_mine', false)
        ->missing('evidenceWork.items.0.owner_id'));
    $this->actingAs($this->owner)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('items.1.control_url', null)->where('items.1.control_name', null)
        ->where('items.1.is_mine', true)->where('items.1.can_submit', true));
    $this->get($url)->assertForbidden();
    $control = DB::table('control_decisions')->where('id', $decision)->value('control_id');
    DB::table('privilege_requests')->insert([
        'user_id' => $this->owner->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'resource' => 'control', 'action' => 'view', 'resource_id' => $control, 'status' => 'granted',
        'starts_at' => now(), 'reason' => 'Revisión puntual',
    ]);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('items.0.control_url', null)->where('items.1.control_url', $url)
        ->where('items.1.control_name', 'Control A.1'));
    $this->get($url)->assertInertia(fn (Page $page) => $page
        ->has('evidenceWork.items', 1)->where('evidenceWork.items.0.id', $request)
        ->where('evidenceWork.items.0.can_submit', true)->where('evidenceWork.decisions', []));
    $this->travelTo('2026-10-01 10:00:00');
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('items.1.control_url', null));
});

it('prioriza en la búsqueda el código exacto de control y respeta los permisos en coincidencias parciales', function () {
    $scope = controlScope($this->company);
    foreach (['A.5.10' => 'Control del entorno', 'A.5.1' => 'Revisión de accesos'] as $code => $name) {
        controlDecision($scope, catalogEntry($code));
        DB::table('controls')->where('code', $code)->update(['name' => $name]);
    }
    $control = DB::table('controls')->where('code', 'A.5.1')->value('id');
    DB::table('assets')->insert(['company_id' => $this->company, 'name' => 'A.5.1']);
    $this->get('/buscar?q=a.5.1')->assertInertia(fn (Page $p) => $p
        ->has('results', 3)->where('results.0.url', "/controles?control_id=$control&company_id=$this->company")
        ->where('results.0.name', 'A.5.1 · Revisión de accesos'));
    $this->get('/buscar?q=revision%20de%20accesos&type=controls')->assertInertia(fn (Page $p) => $p
        ->where('results.0.name', 'A.5.1 · Revisión de accesos'));

    $this->actingAs($this->owner)->get('/buscar?q=A.5.1')->assertInertia(fn (Page $p) => $p
        ->has('results', 0)->has('companies', 0)->has('types', 0));
    DB::table('privilege_requests')->insert([
        'user_id' => $this->owner->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'resource' => 'control', 'action' => 'view', 'resource_id' => $control, 'status' => 'granted',
        'starts_at' => now(), 'reason' => 'Revisión puntual',
    ]);
    $this->get('/buscar?q=A.5.')->assertInertia(fn (Page $p) => $p
        ->where('pagination.total', 1)->where('results.0.name', 'A.5.1 · Revisión de accesos'))
        ->assertDontSee('Control del entorno');
});

it('integra únicamente los riesgos vinculados al control y la empresa con permiso vigente', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $control = DB::table('control_decisions')->where('id', $decision)->value('control_id');
    $other = DB::table('companies')->insertGetId(['name' => 'Ejemplo', 'country' => 'AR']);
    $risks = [];
    foreach ([$this->company, $this->company, $other] as $index => $company) {
        $asset = DB::table('assets')->insertGetId(['company_id' => $company, 'name' => "Servicio $index"]);
        $risk = DB::table('risks')->insertGetId([
            'company_id' => $company, 'asset_id' => $asset, 'name' => "Interrupción $index",
            'owner_position_id' => $this->position, 'threat' => 'Pérdida', 'vulnerability' => 'Plazo',
        ]);
        DB::table('risk_controls')->insert(['risk_id' => $risk, 'control_id' => $control]);
        $risks[] = $risk;
    }
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('matrix.0.cells.0.risks', 2));
    $grant = ['user_id' => $this->owner->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'action' => 'view', 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Seguimiento'];
    DB::table('privilege_requests')->insert($grant + ['resource' => 'control']);
    DB::table('privilege_requests')->insert($grant + ['resource' => 'risks', 'resource_id' => $risks[1], 'ends_at' => now()->addHour()]);
    $this->actingAs($this->owner)->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.risks', [['id' => $risks[1], 'name' => 'Interrupción 1']]));
    $this->travel(2)->hours();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('matrix.0.cells.0.risks', []));
});

it('mantiene en ambas vistas los permisos de cada acción y la separación entre autor y revisor', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $request = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    sendSupport($request);
    $item = DB::table('evidence_requests')->find($request);
    $cell = Coverage::decisions()->where('d.id', $decision)->first();
    $reviewer = User::factory()->create();
    $grant = ['requested_by' => $this->officer->id, 'company_id' => $this->company,
        'status' => 'granted', 'starts_at' => now(), 'reason' => 'Revisión acotada'];
    foreach ([$this->owner, $reviewer] as $account) {
        DB::table('privilege_requests')->insert($grant + ['user_id' => $account->id,
            'resource' => 'control', 'resource_id' => $cell->control_id, 'action' => 'update']);
        DB::table('privilege_requests')->insert($grant + ['user_id' => $account->id,
            'resource' => 'evidence', 'resource_id' => $request, 'action' => 'approve']);
    }
    DB::table('privilege_requests')->insert($grant + ['user_id' => $reviewer->id,
        'resource' => 'evidence', 'action' => 'create']);

    foreach ([$this->owner, $reviewer, $this->officer] as $account) {
        $expected = [
            'is_mine' => EvidencePolicy::owns($account, $item),
            'can_submit' => EvidencePolicy::submit($account, $item),
            'can_review' => $account->allows('approve', 'evidence', $request, $this->company)
                && EvidencePolicy::segregated($account, $this->company, $this->owner->id),
            'can_follow' => $account->allows('manage', 'evidence', $request, $this->company),
            'can_extend' => EvidencePolicy::extend($account, $item),
        ];
        $count = EvidencePolicy::request($account, $cell) ? 1 : 0;
        foreach (['/controles' => 'evidenceWork.', '/evidencias' => ''] as $route => $prefix) {
            $this->actingAs($account)->get($route)->assertInertia(function (Page $page) use ($prefix, $expected, $count) {
                $page->has($prefix.'decisions', $count)->has($prefix.'items.0.versions', 1)
                    ->missing($prefix.'items.0.grant_approve')->missing($prefix.'items.0.segregation');
                foreach ($expected as $key => $value) {
                    $page->where($prefix.'items.0.'.$key, $value);
                }
            });
        }
    }
});

it('integra permisos y destinos de las solicitudes por lote', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $this->owner->load('roles');
    $read = function (int $count): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $rows = (new EvidenceRequestQuery)->visibleTo($this->owner);
        DB::disableQueryLog();
        expect($rows)->toHaveCount($count);

        return count(DB::getQueryLog());
    };
    requestSupport($this->position, [$decision]);
    $queries = $read(1);
    requestSupport($this->position, [$decision]);
    requestSupport($this->position, [$decision]);
    expect($read(3))->toBe($queries);
});

it('conserva la descarga de una evidencia textual sin exponerla en la vista documental', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $request = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $version = sendSupport($request);
    $this->getJson("/evidencias/versiones/$version/vista")->assertStatus(415)->assertDontSee('contenido de la prueba');
    $this->get("/evidencias/versiones/$version")->assertDownload()->assertContent('contenido de la prueba');
});

it('exige el cargo y conserva la autoría y la justificación al evaluar con un cargo vacante', function () {
    $vacant = DB::table('positions')->insertGetId(['name' => 'CFO']);
    $data = ['scope_id' => controlScope($this->company), 'edition_id' => catalogEntry(),
        'applicable' => true, 'justification' => 'Exigencia contractual'];
    $path = '/controles/decisiones';
    $this->post($path, $data)->assertInvalid('owner_position_id');
    $this->post($path, $data + ['owner_position_id' => $vacant, 'owner_id' => $this->owner->id])->assertInvalid('owner_id');
    $this->post($path, $data + ['owner_position_id' => $vacant + 1])->assertInvalid('owner_position_id');
    $this->actingAs($this->owner)->post($path, $data + ['owner_position_id' => $vacant])->assertForbidden();
    $this->assertDatabaseCount('control_decisions', 0);
    $this->actingAs($this->officer)->post($path, $data + ['owner_position_id' => $this->position, 'author_id' => $this->owner->id])->assertValid();
    $decision = DB::table('control_decisions')->sole()->id;
    $this->post($path, ['justification' => 'Reemplazo', 'owner_position_id' => $vacant] + $data)->assertInvalid('scope_id');
    $path = "/controles/decisiones/$decision/evaluaciones";
    $values = ['implemented' => true, 'measure' => 'Control de accesos', 'justification' => 'Evaluación original'];
    $this->post($path, $values)->assertInvalid('owner_position_id');
    $this->post($path, $values + ['owner_position_id' => $vacant, 'owner_id' => null])->assertInvalid('owner_id');
    $this->post($path, $values + ['owner_position_id' => $vacant + 1])->assertInvalid('owner_position_id');
    $this->actingAs($this->owner)->post($path, $values + ['owner_position_id' => $vacant])->assertForbidden();
    $this->assertDatabaseCount('control_assessments', 0);
    $this->actingAs($this->officer)->post($path, $values + ['owner_position_id' => $vacant, 'author_id' => $this->owner->id])->assertValid();
    $this->assertDatabaseHas('control_decisions', $data + ['owner_id' => null, 'owner_position_id' => $this->position, 'author_id' => $this->officer->id]);
    $this->assertDatabaseHas('control_assessments', $values + ['owner_id' => null, 'owner_position_id' => $vacant, 'author_id' => $this->officer->id]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->missing('users')->where('positions.0.name', 'CFO')->where('positions.1.name', 'OSI')
        ->where("staffed.$this->company.0", $this->position)->has("staffed.$this->company", 1)
        ->where('matrix.0.cells.0.owner', 'CFO')->where('matrix.0.cells.0.owner_position_id', $vacant)
        ->where('matrix.0.cells.0.justification', 'Exigencia contractual')->where('matrix.0.cells.0.history.0.owner', 'CFO')
        ->where('matrix.0.cells.0.history.0.owner_position_id', $vacant)->missing('matrix.0.cells.0.history.0.owner_id'));
});

it('deja pendiente el cargo histórico sin deducirlo de la persona ni modificar el historial', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $legacy = ['owner_id' => $this->owner->id, 'owner_position_id' => null];
    DB::table('control_decisions')->where('id', $decision)->update($legacy);
    $this->get('/controles')->assertDontSee($this->owner->name)->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.owner', 'Cargo pendiente')->where('matrix.0.cells.0.owner_position_id', null)
        ->missing('matrix.0.cells.0.owner_id')->missing('matrix.0.cells.0.lead_name'));
    DB::table('control_assessments')->insert($legacy + ['author_id' => $this->officer->id, 'created_at' => now(),
        'decision_id' => $decision, 'implemented' => false, 'measure' => 'Pendiente', 'justification' => 'Sin completar']);
    measureControl($decision, $this->position);
    $this->get('/controles')->assertDontSee($this->owner->name)->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.owner', 'OSI')->where('matrix.0.cells.0.history.0.owner', 'OSI')
        ->where('matrix.0.cells.0.history.1.owner', 'Cargo pendiente')->where('matrix.0.cells.0.history.1.owner_position_id', null)
        ->where('matrix.0.cells.0.history.1.justification', 'Sin completar')->missing('matrix.0.cells.0.history.1.owner_id'));
    $this->assertDatabaseHas('control_decisions', $legacy + ['justification' => 'Contrato de pagos']);
    $this->assertDatabaseHas('control_assessments', $legacy + ['justification' => 'Sin completar']);
    $this->post("/controles/decisiones/$decision/cargo", ['owner_position_id' => $this->position])->assertInvalid('owner_position_id');
});

it('completa una vez el cargo pendiente de la decisión sin alterar su contenido ni su historial', function (bool $applicable) {
    $id = controlDecision(controlScope($this->company), catalogEntry(), $applicable);
    $legacy = ['owner_position_id' => null, 'owner_id' => $this->owner->id];
    DB::table('control_decisions')->where('id', $id)->update($legacy);
    $original = (array) DB::table('control_decisions')->find($id);
    if ($applicable) {
        DB::table('control_assessments')->insert($legacy + ['author_id' => $this->officer->id, 'created_at' => now(),
            'decision_id' => $id, 'implemented' => false, 'measure' => 'Anterior', 'justification' => 'Por revisar']);
    }
    $position = DB::table('positions')->insertGetId(['name' => 'CFO']);
    $data = ['owner_position_id' => $position];
    $path = "/controles/decisiones/$id/cargo";
    $this->actingAs($this->owner)->post($path, $data)->assertForbidden();
    $this->actingAs($this->officer)->post($path, $data + ['owner_id' => $this->owner->id])->assertInvalid('owner_id');
    $this->post($path, ['owner_position_id' => $position + 1])->assertInvalid('owner_position_id');
    $this->assertDatabaseHas('control_decisions', $original);
    $this->post($path, $data + ['applicable' => ! $applicable, 'justification' => 'Cambio', 'author_id' => $this->owner->id])
        ->assertRedirect()->assertValid();
    $this->post($path, ['owner_position_id' => $this->position])->assertInvalid('owner_position_id');
    $this->assertDatabaseHas('control_decisions', $data + ['owner_id' => null] + $original);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('matrix.0.cells.0.owner', 'CFO')
        ->where('matrix.0.cells.0.applicable', $applicable)->where('matrix.0.cells.0.justification', 'Contrato de pagos'));
    if ($applicable) {
        $this->assertDatabaseHas('control_assessments', $legacy + ['decision_id' => $id, 'justification' => 'Por revisar']);
    }
    $entry = DB::table('audit_events')->where('event', 'control.decision.owner')->sole();
    expect($entry->user_id)->toBe($this->officer->id)
        ->and(json_decode($entry->changes, true))->toMatchArray($data + ['previous_owner_id' => $this->owner->id]);
})->with([true, false]);

it('mantiene cerrado el alcance al completar un cargo pendiente', function () {
    $id = controlDecision(controlScope($this->company), catalogEntry(), false);
    DB::table('control_decisions')->where('id', $id)->update(['owner_position_id' => null]);
    $this->travelTo('2026-10-01 10:00');
    $this->post("/controles/decisiones/$id/cargo", ['owner_position_id' => $this->position])->assertInvalid('owner_position_id');
    $this->assertDatabaseMissing('audit_events', ['event' => 'control.decision.owner']);
});

it('limita la consulta de titulares a las empresas con permiso de edición', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'México', 'country' => 'MX']);
    $edition = catalogEntry();
    $editor = User::factory()->create();
    assignControlPosition($this->owner, $other, $this->position);
    foreach ([$this->company => 'update', $other => 'view'] as $company => $action) {
        controlDecision(controlScope($company), $edition);
        DB::table('privilege_requests')->insert([
            'user_id' => $editor->id, 'requested_by' => $this->officer->id, 'resource' => 'control', 'action' => $action,
            'company_id' => $company, 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Evaluación local',
        ]);
    }
    $this->actingAs($editor)->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('matrix.0.cells', 2)->where('positions.0.name', 'OSI')
        ->where("staffed.$this->company.0", $this->position)->missing("staffed.$other"));
});

it('agrupa las solicitudes abiertas del control por decisión sin mezclar sociedades ni incluir aprobadas', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'Empresa B', 'country' => 'CL']);
    assignControlPosition($this->owner, $other, $this->position);
    $edition = catalogEntry();
    $first = controlDecision(controlScope($this->company), $edition);
    $second = controlDecision(controlScope($other), $edition);
    $pending = requestSupport($this->position, [$first]);
    $review = requestSupport($this->position, [$first]);
    $observed = requestSupport($this->position, [$second]);
    $closed = requestSupport($this->position, [$second]);
    $this->actingAs($this->owner);
    sendSupport($review);
    $correction = sendSupport($observed);
    $accepted = sendSupport($closed);
    $this->actingAs($this->officer);
    reviewSupport($correction, false);
    reviewSupport($accepted);

    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.id', $first)
        ->where('matrix.0.cells.0.requestable', true)
        ->where('matrix.0.cells.0.open_requests', [
            ['id' => $pending, 'title' => 'Operación', 'status' => 'open', 'due_on' => '2026-06-02'],
            ['id' => $review, 'title' => 'Operación', 'status' => 'review', 'due_on' => '2026-06-02'],
        ])
        ->where('matrix.0.cells.1.id', $second)
        ->where('matrix.0.cells.1.open_requests', [
            ['id' => $observed, 'title' => 'Operación', 'status' => 'observed', 'due_on' => '2026-06-02'],
        ]));
});

it('limita las solicitudes abiertas del control a los permisos vigentes por registro y prórroga', function () {
    $scope = controlScope($this->company);
    $decision = controlDecision($scope, catalogEntry());
    $permitted = requestSupport($this->position, [$decision]);
    $extension = requestSupport($this->position, [$decision]);
    $private = requestSupport($this->position, [$decision]);
    DB::table('evidence_requests')->where('id', $private)->update(['title' => 'Solicitud reservada']);
    $reader = User::factory()->create()->assignRole(Role::findOrCreate('comite'));
    $grant = ['user_id' => $reader->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'status' => 'granted', 'starts_at' => now(), 'reason' => 'Revisión de registros'];
    DB::table('privilege_requests')->insert($grant + ['resource' => 'control', 'action' => 'view']);
    DB::table('privilege_requests')->insert($grant + [
        'resource' => 'evidence', 'resource_id' => $permitted, 'action' => 'approve', 'ends_at' => now()->addHour(),
    ]);
    DB::table('control_scopes')->where('id', $scope)->update(['extension_role' => 'comite']);
    $this->actingAs($this->owner)->post("/evidencias/solicitudes/$extension/seguimiento", [
        'kind' => 'extension', 'note' => 'Revisión solicitada', 'date' => '2026-06-08',
    ])->assertValid();

    $this->actingAs($reader)->get('/controles?user_id='.$this->officer->id)->assertDontSee('Solicitud reservada')
        ->assertInertia(fn (Page $page) => $page
            ->where('matrix.0.cells.0.requestable', false)
            ->where('matrix.0.cells.0.evidence_summary', ['approved' => 0, 'required' => 2])
            ->has('evidenceWork.items', 2)
            ->where('evidenceWork.items.0.id', $extension)
            ->has('evidenceWork.items.0.events', 1)
            ->where('evidenceWork.items.0.versions', [])
            ->where('evidenceWork.items.0.can_submit', false)
            ->has('matrix.0.cells.0.open_requests', 2)
            ->where('matrix.0.cells.0.open_requests.0.id', $permitted)
            ->where('matrix.0.cells.0.open_requests.1.id', $extension));

    DB::table('evidence_events')->where('request_id', $extension)->update(['approved' => false]);
    $this->travel(1)->hour();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('matrix.0.cells.0.open_requests', []));
});

it('resuelve en bloque las solicitudes abiertas del control para el titular del cargo', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    requestSupport($this->position, [$decision]);
    DB::table('privilege_requests')->insert([
        'user_id' => $this->owner->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'resource' => 'control', 'action' => 'view', 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Seguimiento',
    ]);
    $read = function (int $count): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $matrix = ControlMatrixQuery::forPage($this->owner, new ControlFiltersData, today()->toDateString());
        DB::disableQueryLog();
        expect($matrix[0]['cells'][0]['open_requests'])->toHaveCount($count);

        return count(DB::getQueryLog());
    };
    $this->owner->load('roles');
    $queries = $read(1);
    requestSupport($this->position, [$decision]);
    requestSupport($this->position, [$decision]);
    expect($read(3))->toBe($queries);
    DB::table('assignments')->where('position_id', $this->position)->update(['ends_at' => now()]);
    $read(0);
});

it('mantiene la edición original de la evaluación y distingue requisitos del Anexo A', function () {
    $edition = catalogEntry();
    $decision = controlDecision(controlScope($this->company), $edition);
    measureControl($decision, $this->position);
    catalogEntry('A.1', 'annex', '2025');
    catalogEntry('4.1', 'requirement');
    expect(DB::table('controls')->count())->toBe(2);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('editions', 3)->where('matrix.0.cells.0.guidance', 'Orientación 27002')
        ->where('matrix.0.cells.0.history.0.edition', '2022')->where('matrix.0.cells.0.measure', 'Redundancia'));
});

it('guarda la madurez detallada por decisión sin ordenar los niveles ni completar evaluaciones anteriores', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $request = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $version = sendSupport($request);
    $this->actingAs($this->officer);
    reviewSupport($version);
    measureControl($decision, $this->position);
    measureControl($decision, $this->position, $version);
    $document = publishPolicy($this->company, [$this->owner->id]);
    $data = [
        'implemented' => true, 'owner_position_id' => $this->position, 'measure' => 'Revisión de permisos',
        'version_id' => $version, 'document_version_id' => $document,
        'current_level' => 5, 'justification' => 'Las revisiones se ajustan a los incidentes.',
        'projected_level' => 0, 'projected_reason' => 'La migración interrumpirá el proceso.',
        'target_level' => 3, 'target_reason' => 'La política exige un procedimiento común.',
    ];
    $this->travelTo('2026-06-02 09:00');
    $this->post("/controles/decisiones/$decision/evaluaciones", $data + ['detailed' => '1', 'author_id' => $this->owner->id])
        ->assertRedirect()->assertValid();
    $this->assertDatabaseHas('control_assessments', $data + ['decision_id' => $decision, 'author_id' => $this->officer->id, 'created_at' => now()]);
    $this->assertDatabaseHas('audit_events', ['event' => 'control.assess', 'user_id' => $this->officer->id,
        'object_id' => (string) $decision, 'changes->assessment_id' => DB::table('control_assessments')->max('id')]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('maturity.radar.0.gap', -2)
        ->has('matrix.0.cells.0.history', 3)
        ->where('matrix.0.cells.0.history.0.justification', $data['justification'])
        ->where('matrix.0.cells.0.history.0.projected_level', 0)
        ->where('matrix.0.cells.0.history.0.projected_reason', $data['projected_reason'])
        ->where('matrix.0.cells.0.history.0.target_reason', $data['target_reason'])
        ->where('matrix.0.cells.0.history.0.version_id', $version)
        ->where('matrix.0.cells.0.history.0.document_version_id', $document)
        ->where('matrix.0.cells.0.history.1.current_level', 0)->where('matrix.0.cells.0.history.1.projected_level', null)
        ->where('matrix.0.cells.0.history.1.projected_reason', null)->where('matrix.0.cells.0.history.1.target_reason', null)
        ->where('matrix.0.cells.0.history.2.current_level', null)->where('matrix.0.cells.0.history.2.projected_level', null));
    $this->get('/controles?date=2026-06-01')->assertInertia(fn (Page $page) => $page
        ->has('matrix.0.cells.0.history', 2)->where('matrix.0.cells.0.history.0.projected_level', null));
    expect(Coverage::matrix($this->owner, $this->company))->toBe([]);
});

it('rechaza la madurez detallada parcial, fuera de escala o sin respaldo autorizado y vigente', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $path = "/controles/decisiones/$decision/evaluaciones";
    $request = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $version = sendSupport($request);
    $simple = [
        'implemented' => true, 'owner_position_id' => $this->position, 'measure' => 'Revisión',
        'current_level' => 0, 'target_level' => 5, 'justification' => 'Revisión pendiente', 'version_id' => $version,
    ];
    $data = $simple + ['projected_level' => 0, 'projected_reason' => 'Sin mejoras previstas', 'target_reason' => 'Mejora continua'];
    $this->post($path, $data)->assertForbidden();
    $this->actingAs($this->officer)->post($path, $data)->assertInvalid('version_id');
    reviewSupport($version);
    $this->post($path, $simple + ['detailed' => '1'])->assertInvalid(['projected_level', 'projected_reason', 'target_reason']);
    $this->post($path, $simple + ['projected_level' => '0'])->assertInvalid(['projected_reason', 'target_reason']);
    $this->post($path, ['projected_reason' => '   ', 'target_reason' => str_repeat('a', 4001)] + $data)
        ->assertInvalid(['projected_reason' => 'Justifica el nivel proyectado.', 'target_reason' => 'La justificación del objetivo admite hasta 4000 caracteres.']);
    $this->post($path, ['current_level' => null, 'target_level' => null] + $data)->assertInvalid(['current_level', 'target_level']);
    foreach (['current_level', 'target_level', 'projected_level', 'justification', 'projected_reason', 'target_reason', 'version_id'] as $key) {
        $this->post($path, [$key => null] + $data)->assertInvalid($key);
    }
    foreach ([-1, 6, 1.5, true] as $level) {
        $this->post($path, ['projected_level' => $level] + $data)->assertInvalid(['projected_level' => 'Usa un nivel entero de 0 a 5.']);
    }
    $editor = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $editor->id, 'requested_by' => $this->officer->id, 'resource' => 'control', 'action' => 'update',
        'company_id' => $this->company, 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Evaluar controles',
    ]);
    $this->actingAs($editor)->post($path, $data)->assertInvalid('version_id');
    $this->travelTo('2026-06-03 09:00');
    $this->actingAs($this->officer)->post($path, $data)->assertInvalid('version_id');
    $this->assertDatabaseCount('control_assessments', 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'control.assess']);
});

it('mantiene todas las filiales y agrupa los servicios de una empresa al filtrar', function () {
    $edition = catalogEntry();
    foreach (range(1, 5) as $i) {
        $company = $i === 1 ? $this->company : DB::table('companies')->insertGetId(['name' => "Sucursal $i", 'country' => 'CL']);
        $id = controlDecision(controlScope($company), $edition);
        if ($i < 5) {
            measureControl($id, $this->position);
        }
    }
    measureControl(controlDecision(controlScope($this->company, 'Web'), $edition), $this->position);
    $this->get("/controles?company_id=$this->company")->assertInertia(fn (Page $page) => $page
        ->has('matrix', 1)->where('matrix.0.coverage', 80)->where('matrix.0.verified', false)
        ->has('matrix.0.cells', 2)->where('matrix.0.cells.0.company_id', $this->company));
    expect(Coverage::matrix($this->owner, $this->company))->toBe([]);
    $this->actingAs($this->owner)->post('/controles/alcances')->assertForbidden();
});

it('calcula el avance CIS solo para salvaguardas incluidas y exige justificar exclusiones', function () {
    $scope = controlScope($this->company);
    $selected = controlDecision($scope, catalogEntry('C.1', 'cis', '8.1'));
    measureControl($selected, $this->position);
    $excluded = catalogEntry('C.2', 'cis', '8.1');
    $this->post('/controles/decisiones', ['scope_id' => $scope, 'edition_id' => $excluded, 'applicable' => false, 'owner_position_id' => $this->position])
        ->assertSessionHasErrors('justification');
    controlDecision($scope, $excluded, false);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('cis.0.progress', 100)->where('cis.0.selected', ['C.1'])->where('cis.0.excluded', ['C.2']));
});

it('conserva el vínculo previo, exige equivalencia, período y filial y recalcula al vencer el respaldo', function () {
    $scope = controlScope($this->company);
    $edition = catalogEntry();
    $decision = controlDecision($scope, $edition);
    $other = catalogEntry('C.1', 'cis', '8.1');
    $target = controlDecision($scope, $other);
    $outside = controlDecision(controlScope($this->company, 'Otra API'), $other);
    $earlier = controlDecision(controlScope($this->company, 'API', '2026-05-31'), $other);
    $request = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $version = sendSupport($request);
    $this->actingAs($this->officer);
    reviewSupport($version);
    measureControl($decision, $this->position, $version);
    measureControl($target, $this->position);
    $link = ['version_id' => $version];
    $this->post("/controles/decisiones/$target/reutilizar", $link)->assertSessionHasErrors('version_id');
    $controls = DB::table('controls')->orderBy('id')->pluck('id');
    $this->post('/controles/correspondencias', ['control_id' => $controls[0], 'equivalent_id' => $controls[1]])->assertSessionHasNoErrors();
    foreach ([$outside, $earlier] as $invalid) {
        $this->post("/controles/decisiones/$invalid/reutilizar", $link)->assertSessionHasErrors('version_id');
    }
    $this->post("/controles/decisiones/$target/reutilizar", $link)->assertSessionHasNoErrors();
    $row = collect(Coverage::matrix($this->officer))->firstWhere('id', $controls[1]);
    expect(collect($row['cells'])->firstWhere('id', $target)['verified'])->toBeTrue()
        ->and(collect($row['cells'])->firstWhere('id', $outside)['verified'])->toBeFalse()
        ->and($row['verified'])->toBeFalse()
        ->and(Coverage::versions($controls[1], $this->company, '2026-06-01'))->toBe([])
        ->and(Coverage::versions($controls[0], $this->company, '2026-06-01'))->toBe([$version]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('maturity.average', 0)->where('maturity.unrated', 3)->where('maturity.radar.0.gap', 4));
    $this->travelTo('2026-06-03 09:00');
    expect(Coverage::versions($controls[0], $this->company, '2026-06-03'))->toBe([]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.coverage', 100)->where('matrix.0.verified', false)
        ->where('matrix.0.cells.0.history.0.version_id', $version));
});

it('traslada acceso, descargas y avisos a los titulares vigentes sin cambiar la autoría', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $id = requestSupport($this->position, [$decision]);
    $path = "/evidencias/solicitudes/$id";
    $this->actingAs($this->owner);
    $file = sendSupport($id);
    $this->actingAs($this->officer);
    reviewSupport($file, false);
    expect(Inbox::visible($this->owner)->where('key', 'like', 'evidence.%')->count())->toBe(2);
    $this->travel(1)->minute();
    DB::table('assignments')->where('person_id', $this->owner->person_id)->update(['ends_at' => now()]);
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->assertDatabaseHas('inbox_messages', ['user_id' => $this->officer->id, 'key' => "evidence.vacant.$id"]);
    expect(Inbox::visible($this->owner)->count())->toBe(0);
    $this->actingAs($this->owner)->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('items', 0));
    $this->get("/evidencias/versiones/$file")->assertForbidden();
    $this->post("$path/presentar")->assertForbidden();
    $this->post("$path/seguimiento", ['kind' => 'promise', 'date' => '2026-06-04', 'note' => 'Relevo'])->assertForbidden();
    $holders = [User::factory()->create(), User::factory()->create()];
    foreach ($holders as $holder) {
        assignControlPosition($holder, $this->company, $this->position);
    }
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    foreach ($holders as $holder) {
        expect(Inbox::visible($holder)->where('key', 'like', 'evidence.batch.%')->count())->toBe(1);
        $this->actingAs($holder)->get('/evidencias')->assertInertia(fn (Page $page) => $page
            ->where('items.0.owner', 'OSI')->where('items.0.owner_position_id', $this->position)->missing('items.0.owner_id')
            ->where('items.0.can_submit', true)->where('items.0.can_follow', false)->where('items.0.can_review', false));
        $this->get("/evidencias/versiones/$file")->assertDownload();
    }
    $replacement = sendSupport($id);
    $this->actingAs($this->officer);
    reviewSupport($replacement);
    $this->assertDatabaseHas('document_versions', ['id' => $file, 'author_id' => $this->owner->id]);
    $this->assertDatabaseHas('document_versions', ['id' => $replacement, 'author_id' => $holders[1]->id, 'reviewer_id' => $this->officer->id]);
    $this->assertDatabaseMissing('notice_outbox', ['user_id' => $this->owner->id, 'key' => "evidence.review.$replacement"]);
    foreach ($holders as $holder) {
        $this->assertDatabaseHas('inbox_messages', ['user_id' => $holder->id, 'key' => "evidence.review.$replacement"]);
    }
});

it('exige titulares por filial antes de emitir el lote y restringe cada aviso a su empresa y período', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'México', 'country' => 'MX']);
    $edition = catalogEntry();
    $first = controlDecision(controlScope($this->company), $edition);
    $second = controlDecision(controlScope($other), $edition);
    $data = ['decision_ids' => [$first, $second], 'title' => 'Informe de accesos', 'period_from' => '2026-06-01',
        'period_until' => '2026-06-01', 'due_on' => '2026-06-02', 'interval_days' => 7, 'owner_position_id' => $this->position];
    $path = '/evidencias/solicitudes';
    $this->post($path, $data + ['owner_id' => $this->owner->id])->assertInvalid('owner_id');
    $this->post($path, $data)->assertInvalid('owner_position_id');
    $this->assertDatabaseCount('evidence_requests', 0)->assertDatabaseCount('evidence_schedules', 0);
    $otherOwner = User::factory()->create();
    assignControlPosition($otherOwner, $other, $this->position);
    $this->post($path, $data)->assertValid();
    $id = DB::table('evidence_schedules')->sole()->id;
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('schedules.0.owner', 'OSI')->where('schedules.0.owner_position_id', $this->position)->missing('schedules.0.owner_id')
        ->where('positions.0.name', 'OSI')->where("staffed.$other.0", $this->position));
    $keys = collect(["evidence.batch.$id.2026-06-01.$this->company.$this->position", "evidence.batch.$id.2026-06-01.$other.$this->position",
        "evidence.batch.$id.2026-06-08.$this->company.$this->position", "evidence.batch.$id.2026-06-01.$this->company.0", "evidence.batch.$id.2026-06-01"]);
    foreach ([$this->company => $this->owner, $other => $otherOwner] as $company => $holder) {
        $key = "evidence.batch.$id.2026-06-01.$company.$this->position";
        expect(NoticeVisibility::filter($holder, $keys)->values()->all())->toBe([$key])
            ->and(Inbox::visible($holder)->pluck('key')->all())->toBe([$key]);
        $this->actingAs($holder)->get('/evidencias')->assertInertia(fn (Page $page) => $page
            ->has('items', 1)->where('items.0.company_id', $company)->has('positions', 0)->has('staffed', 0));
    }
});

it('mantiene la solicitud anterior limitada a su cuenta hasta que exista un cargo explícito', function () {
    $id = requestSupport($this->position, [controlDecision(controlScope($this->company), catalogEntry())]);
    $previous = User::factory()->create();
    DB::table('evidence_requests')->where('id', $id)->update(['owner_id' => $previous->id, 'owner_position_id' => null]);
    $this->actingAs($this->owner)->post("/evidencias/solicitudes/$id/presentar")->assertForbidden();
    $this->actingAs($previous)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('items.0.owner', 'Cargo pendiente')->where('items.0.owner_position_id', null)->missing('items.0.owner_id'));
    $file = sendSupport($id);
    $this->actingAs($this->officer);
    reviewSupport($file, false);
    $this->assertDatabaseHas('inbox_messages', ['user_id' => $previous->id, 'key' => "evidence.review.$file"]);
    $this->actingAs($this->owner)->get("/evidencias/versiones/$file")->assertForbidden();
});

it('asigna cargo a la solicitud pendiente y traslada acceso y avisos sin alterar la serie', function () {
    $id = requestSupport($this->position, [controlDecision(controlScope($this->company), catalogEntry())], 7);
    $series = (array) DB::table('evidence_schedules')->sole();
    $former = User::factory()->create();
    DB::table('evidence_requests')->where('id', $id)->update(['owner_id' => $former->id, 'owner_position_id' => null]);
    $this->actingAs($former);
    $file = sendSupport($id);
    $this->actingAs($this->officer);
    reviewSupport($file, false);
    $original = (array) DB::table('evidence_requests')->find($id);
    $path = "/evidencias/solicitudes/$id/cargo";
    $position = DB::table('positions')->insertGetId(['name' => 'CTO']);
    $data = ['owner_position_id' => $position];
    $this->actingAs($former)->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('items.0.can_assign', false));
    $this->post($path, $data)->assertForbidden();
    $this->actingAs($this->officer)->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('items.0.can_assign', true));
    $this->post($path, $data + ['owner_id' => $former->id])->assertInvalid('owner_id');
    $this->post($path, $data)->assertInvalid('owner_position_id');
    $new = User::factory()->create();
    $other = DB::table('companies')->insertGetId(['name' => 'México', 'country' => 'MX']);
    assignControlPosition($new, $other, $position);
    $this->post($path, $data)->assertInvalid('owner_position_id');
    assignControlPosition($new, $this->company, $position);
    $this->post($path, $data + ['status' => 'approved', 'company_id' => $other])->assertRedirect()->assertValid();
    $this->post($path, ['owner_position_id' => $this->position])->assertInvalid('owner_position_id');
    $this->assertDatabaseHas('evidence_requests', $data + ['owner_id' => null] + $original);
    $this->assertDatabaseHas('evidence_schedules', $series);
    $this->assertDatabaseHas('document_versions', ['id' => $file, 'author_id' => $former->id, 'reviewer_id' => $this->officer->id]);
    $entry = DB::table('audit_events')->where('event', 'evidence.request.owner')->sole();
    expect($entry->user_id)->toBe($this->officer->id)
        ->and(json_decode($entry->changes, true))->toMatchArray($data + ['previous_owner_id' => $former->id]);
    $this->actingAs($former)->get("/evidencias/versiones/$file")->assertForbidden();
    $this->get('/buscar?q=Operaci')->assertInertia(fn (Page $page) => $page->has('results', 0));
    expect(Inbox::visible($former)->count())->toBe(0);
    $this->actingAs($new)->get("/evidencias/versiones/$file")->assertDownload();
    $this->get('/buscar?q=Operaci')->assertInertia(fn (Page $page) => $page->where('results.0.url', "/evidencias?request_id=$id"));
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    expect(Inbox::visible($new)->where('key', 'like', 'evidence.batch.%')->count())->toBe(1);
    $this->travelTo('2026-06-08 10:00');
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->assertDatabaseHas('evidence_requests', ['period_from' => '2026-06-08', 'owner_position_id' => $this->position]);
});

it('abre la solicitud del aviso de evidencia vencida o dañada sin prometer acceso al archivo', function () {
    $request = requestSupport($this->position, [controlDecision(controlScope($this->company), catalogEntry())]);
    $this->actingAs($this->owner);
    $version = sendSupport($request);
    $this->actingAs($this->officer);
    reviewSupport($version);
    $this->travel(3)->days();
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $target = "/evidencias?request_id=$request";
    $this->assertDatabaseHas('notice_outbox', ['key' => "evidence.expired.$version", 'url' => $target]);
    DB::table('document_versions')->where('id', $version)->update(['damaged_at' => now()]);
    Inbox::send($this->officer->id, "version.damaged.$version", 'Revisar respaldo', '/evidencias');
    foreach (["evidence.expired.$version", "version.damaged.$version"] as $key) {
        DB::table('inbox_messages')->where('key', $key)->update(['url' => '/evidencias']);
        $notice = DB::table('inbox_messages')->where(['user_id' => $this->officer->id, 'key' => $key])->sole();
        $this->post("/bandeja/$notice->id/abrir")->assertRedirect($target);
    }
});

it('conserva la responsabilidad histórica de una solicitud aprobada', function () {
    $id = requestSupport($this->position, [controlDecision(controlScope($this->company), catalogEntry())]);
    DB::table('evidence_requests')->where('id', $id)->update(['owner_id' => $this->owner->id, 'owner_position_id' => null, 'status' => 'approved']);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('items.0.can_assign', false));
    $this->post("/evidencias/solicitudes/$id/cargo", ['owner_position_id' => $this->position])->assertInvalid('owner_position_id');
    $this->assertDatabaseMissing('audit_events', ['event' => 'evidence.request.owner']);
});

it('mantiene las otras ocho aprobaciones al observar dos y reprograma sin duplicados', function () {
    $scope = controlScope($this->company);
    $decisions = array_map(fn ($n) => controlDecision($scope, catalogEntry("A.$n")), range(1, 10));
    requestSupport($this->position, $decisions, 7);
    $ids = DB::table('evidence_requests')->orderBy('id')->pluck('id');
    expect($ids)->toHaveCount(10);
    foreach ($ids as $i => $id) {
        $this->actingAs($this->owner);
        $version = sendSupport($id);
        $this->actingAs($this->officer);
        reviewSupport($version, $i >= 2);
    }
    expect(DB::table('document_versions')->count())->toBe(10);
    expect(DB::table('evidence_requests')->where('status', 'approved')->count())->toBe(8);
    expect(DB::table('inbox_messages')->where('user_id', $this->owner->id)->where('message', 'like', '%Corregir el período%')->count())->toBe(2);
    $this->actingAs($this->owner);
    sendSupport($ids[0]);
    $this->travelTo('2026-06-08 10:00');
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    expect(DB::table('evidence_requests')->count())->toBe(20);
    expect(DB::table('document_versions')->count())->toBe(11);
    expect(DB::table('evidence_requests')->where('status', 'approved')->count())->toBe(8);
});

it('impide la autoaprobación y conserva el plazo ante promesas hasta que se aprueba la prórroga', function () {
    $position = DB::table('positions')->insertGetId(['name' => 'CFO']);
    assignControlPosition($this->officer, $this->company, $position);
    $id = requestSupport($position, [controlDecision(controlScope($this->company), catalogEntry())]);
    $path = "/evidencias/solicitudes/$id";
    $this->post("$path/seguimiento", ['kind' => 'promise', 'note' => 'Me comprometo', 'date' => '2026-06-05'])->assertSessionHasNoErrors();
    $this->travelTo('2026-06-03 10:00');
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    expect(DB::table('evidence_requests')->where(['id' => $id, 'due_on' => '2026-06-02'])->exists())->toBeTrue();
    expect(DB::table('inbox_messages')->where('key', 'like', 'evidence.late.%')->pluck('user_id')->all())->toBe([$this->officer->id]);
    $this->post("$path/seguimiento", ['kind' => 'extension', 'note' => 'Falta informe', 'date' => '2026-06-06'])->assertSessionHasNoErrors();
    $extension = DB::table('evidence_events')->max('id');
    $this->post("/evidencias/prorrogas/$extension", ['approved' => true, 'comment' => 'Acepto'])->assertForbidden();
    $this->owner->assignRole('oficial');
    $this->actingAs($this->owner)->post("/evidencias/prorrogas/$extension", ['approved' => true, 'comment' => 'Acepto'])->assertSessionHasNoErrors();
    expect(DB::table('evidence_requests')->where(['id' => $id, 'original_due_on' => '2026-06-02', 'due_on' => '2026-06-06'])->exists())->toBeTrue();
});

it('configura segregación por empresa y protege archivos privados alterados', function () {
    $position = DB::table('positions')->insertGetId(['name' => 'CFO']);
    assignControlPosition($this->officer, $this->company, $position);
    $id = requestSupport($position, [controlDecision(controlScope($this->company), catalogEntry())]);
    $version = sendSupport($id);
    $path = "/evidencias/versiones/$version";
    $this->post("$path/revisar", ['approved' => true, 'comment' => 'Acepto'])->assertForbidden();
    $this->post('/evidencias/reglas', ['company_id' => $this->company, 'segregation' => false, 'extension_role' => 'oficial'])->assertSessionHasNoErrors();
    reviewSupport($version);
    $this->get($path)->assertDownload();
    $this->actingAs($this->owner)->get($path)->assertForbidden();
    Storage::disk('private')->put(DB::table('document_versions')->where('id', $version)->value('object_key'), 'alterado');
    $this->actingAs($this->officer)->get($path)->assertStatus(409);
    expect(Coverage::available($this->company, today()->toDateString()))->toBe([]);
});

it('registra Benchmarks manuales e importa resultados válidos de Excel sin aplicar una fila incorrecta', function () {
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'DB']);
    $row = ['asset_id' => $asset, 'technology' => 'Linux', 'profile' => 'L1', 'version' => '2', 'tested_on' => '2026-05-01', 'source' => 'Manual', 'result' => 'pass'];
    $this->post('/controles/benchmarks', $row)->assertSessionHasNoErrors();
    $this->post('/controles/benchmarks', ['result' => '??'] + $row)->assertSessionHasErrors('result');
    $book = new Spreadsheet;
    $book->getActiveSheet()->fromArray([array_keys($row), ...array_map(fn ($result) => array_values([...$row, 'result' => $result]), ['fail', 'exception', 'untested'])]);
    $file = UploadedFile::fake()->create('pruebas.xlsx');
    (new Xlsx($book))->save($file->getPathname());
    $this->post('/controles/benchmarks/excel', ['file' => $file])->assertSessionHasNoErrors();
    expect(DB::table('benchmarks')->orderBy('id')->pluck('result')->all())->toBe(['pass', 'fail', 'exception', 'untested']);
});

/** @param non-empty-list<int> $readers */
function publishPolicy(int $company, array $readers, ?int $document = null, bool $required = true): int
{
    test()->post('/evidencias/documentos', [
        'company_id' => $company, 'document_id' => $document, 'title' => 'Acceso', 'kind' => 'policy',
        'base_version_id' => $document ? DB::table('document_versions')->where('document_id', $document)->max('id') : null,
        'valid_from' => $document ? '2026-07-01' : '2026-06-01', 'valid_until' => '2026-12-31',
        'file' => UploadedFile::fake()->createWithContent('politica.txt', 'Política de acceso'),
        'reader_ids' => $readers, 'target_company_id' => $company, 'reading_days' => 10, 'confirmation' => $required,
    ])->assertSessionHasNoErrors();
    $version = DB::table('document_versions')->max('id');
    $url = "/evidencias/versiones/$version";
    test()->post("$url/transicion", ['action' => 'review'])->assertSessionHasNoErrors();
    test()->post("$url/transicion", ['action' => 'approve'])->assertSessionHasNoErrors();
    expect(DB::table('inbox_messages')->where('user_id', $readers[0])->where('key', "policy.approved.$version")->exists())->toBeTrue();
    test()->post("$url/transicion", ['action' => 'publish'])->assertSessionHasNoErrors();

    return $version;
}

it('avisa al aprobar, conserva el acceso previo, inicia el plazo individual y restringe el historial', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Sin cuenta']);
    $late = User::factory()->create(['person_id' => DB::table('people')->insertGetId(['name' => 'Acceso tardío'])]);
    DB::table('employments')->insert(['person_id' => $late->person_id, 'company_id' => $this->company, 'starts_at' => now()]);
    $prior = publishPolicy($this->company, [$this->owner->id], null, false);
    $document = DB::table('document_versions')->value('document_id');
    $this->travelTo('2026-06-05 10:00');
    $future = publishPolicy($this->company, [$this->owner->id], $document);
    $this->actingAs($this->owner)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->has('readings', 1)->where('readings.0.id', $prior)->where('readings.0.due_on', null)->has('versions', 0));
    $this->get("/evidencias/versiones/$future")->assertForbidden();
    $this->travelTo('2026-07-03 09:00');
    $this->get("/evidencias/versiones/$prior")->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->has('readings', 1)->where('readings.0.id', $future)->where('readings.0.due_on', null));
    $this->actingAs($this->officer)->post("/evidencias/documentos/$document/acceso", ['user_id' => $late->id, 'enabled' => true])->assertSessionHasNoErrors();
    $this->post("/evidencias/versiones/$future/constancia", ['person_id' => $person, 'proof' => 'Acta firmada 55', 'read_on' => '2026-07-02'])->assertSessionHasNoErrors();
    $this->actingAs($late)->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('readings.0.due_on', '2026-07-13'));
    $this->post("/evidencias/versiones/$future/lectura")->assertSessionHasNoErrors();
    expect(DB::table('document_readings')->where(['version_id' => $future, 'person_id' => $person, 'proof' => 'Acta firmada 55'])->exists())->toBeTrue();
    expect(DB::table('document_readings')->where(['version_id' => $future, 'user_id' => $late->id])->exists())->toBeTrue();
});

it('detecta cargas sin confirmar y objetos sin referencia sin adoptarlos', function () {
    Storage::disk('private')->put('compliance/desconocido', 'sin registrar');
    $this->artisan('cumplimiento:conciliar')->expectsOutputToContain('compliance/desconocido')->assertFailed();
    expect(DB::table('document_versions')->count())->toBe(0);
});

it('filtra la SoA y la matriz legal por país, empresa y alcance y protege el vínculo de evidencia', function () {
    $edition = catalogEntry();
    $scope = controlScope($this->company);
    $otherCompany = DB::table('companies')->insertGetId(['name' => 'México', 'country' => 'MX']);
    $otherScope = controlScope($otherCompany);
    $this->post('/controles/decisiones', [
        'scope_id' => $scope, 'edition_id' => $edition, 'applicable' => true, 'justification' => 'Protección de datos',
        'owner_position_id' => $this->position, 'review_on' => '2026-09-21',
    ])->assertValid();
    $decision = DB::table('control_decisions')->sole()->id;
    $other = controlDecision($otherScope, $edition);
    $request = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $file = sendSupport($request);
    $this->actingAs($this->officer);
    reviewSupport($file);
    $data = ['regulation' => 'Norma local', 'article' => 'Art. 12', 'duty' => 'Restringir accesos', 'owner_position_id' => $this->position,
        'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31', 'status' => 'pending'];
    $this->post('/controles/obligaciones', $data + ['decision_id' => $decision, 'owner_id' => $this->owner->id])->assertInvalid('owner_id');
    $this->post('/controles/obligaciones', ['decision_id' => $decision, 'owner_position_id' => $this->position + 1] + $data)->assertInvalid('owner_position_id');
    $this->post('/controles/obligaciones', $data + ['decision_id' => $decision, 'version_id' => $file])->assertValid();
    $id = DB::table('legal_obligations')->sole()->id;
    DB::table('legal_obligations')->where('id', $id)->update(['owner_id' => $this->owner->id, 'owner_position_id' => null]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('obligations.0.owner', 'Cargo pendiente')->where('obligations.0.owner_position_id', null)->missing('obligations.0.owner_id'));
    $this->post("/controles/obligaciones/$id", ['status' => 'compliant', 'decision_id' => $decision, 'version_id' => $file] + $data)->assertValid();
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'owner_position_id' => $this->position, 'owner_id' => null]);
    $this->post('/controles/obligaciones', $data + ['decision_id' => $other, 'version_id' => $file])->assertInvalid('version_id');
    $this->post('/controles/obligaciones', $data + ['decision_id' => $other])->assertValid();
    foreach (['country=CL', "company_id=$this->company", "scope_id=$scope"] as $filter) {
        $this->get('/controles?'.$filter)->assertInertia(fn (Page $page) => $page
            ->has('matrix.0.cells', 1)->where('matrix.0.cells.0.owner_position_id', $this->position)
            ->where('matrix.0.cells.0.owner', 'OSI')->missing('matrix.0.cells.0.owner_id')
            ->where('obligations.0.owner_position_id', $this->position)->where('obligations.0.owner', 'OSI')->missing('obligations.0.owner_id')
            ->where('matrix.0.cells.0.review_on', '2026-09-21')->where('matrix.0.cells.0.country', 'CL')
            ->where('matrix.0.cells.0.justification', 'Protección de datos')->where('matrix.0.cells.0.documents.0.id', $file)
            ->has('obligations', 1)->where('obligations.0.status', 'compliant')->where('obligations.0.decision_id', $decision)
            ->where('obligations.0.regulation', 'Norma local')->where('obligations.0.article', 'Art. 12')
            ->where('obligations.0.version_id', $file));
    }
    $this->get("/controles?country=CL&scope_id=$otherScope")->assertInertia(fn (Page $page) => $page->has('matrix', 0)->has('obligations', 0));
    DB::table('privilege_requests')->insert([
        'user_id' => $this->owner->id, 'requested_by' => $this->officer->id, 'resource' => 'control', 'action' => 'view',
        'company_id' => $this->company, 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Consulta de la filial',
    ]);
    $this->actingAs($this->owner)->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('positions', 0)->has('staffed', 0)->has('scopes', 1)->has('companies', 1)->has('obligations', 1)->where('matrix.0.company_count', 2)->has('matrix.0.cells', 1));
    $this->post("/controles/obligaciones/$id", $data + ['decision_id' => $decision])->assertForbidden();
});

it('mantiene la versión ISO 27002 original al corregir la política y bloquea el historial para lectores ordinarios', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $initial = publishPolicy($this->company, [$this->owner->id]);
    $document = DB::table('documents')->sole()->id;
    $path = "/controles/decisiones/$decision/evaluaciones";
    $values = ['implemented' => true, 'owner_position_id' => $this->position, 'measure' => 'Revisión de acceso', 'justification' => 'Política aprobada'];
    $this->post($path, $values + ['document_version_id' => $initial])->assertValid();
    $future = publishPolicy($this->company, [$this->owner->id], $document);
    $this->post($path, $values + ['document_version_id' => $future])->assertInvalid('document_version_id');
    $this->travelTo('2026-07-01 12:00');
    $this->post($path, $values + ['document_version_id' => $initial])->assertInvalid('document_version_id');
    $this->post($path, $values + ['document_version_id' => $future])->assertValid();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('policies', 1)->where('policies.0.id', $future)->where('matrix.0.cells.0.history.0.document_version_id', $future)
        ->where('matrix.0.cells.0.history.1.document_version_id', $initial)->where('matrix.0.cells.0.history.1.edition', '2022'));
    $this->get("/evidencias/versiones/$initial")->assertDownload();
    $this->actingAs($this->owner)->get("/evidencias/versiones/$initial")->assertForbidden();
    $this->get("/evidencias/versiones/$future")->assertDownload();
});

it('revalida permisos de descarga al caducar y aplica una aprobación diferente por tipo', function () {
    $path = '/evidencias/documentos';
    $this->post($path, ['kind' => 'procedure', 'company_id' => $this->company, 'title' => 'Operación',
        'file' => UploadedFile::fake()->createWithContent('procedimiento.txt', 'Procedimiento interno'),
        'valid_from' => '2026-06-01', 'valid_until' => '2026-09-30',
    ])->assertValid();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $this->post("$url/transicion", ['action' => 'publish'])->assertInvalid('action');
    $this->post("$url/transicion", ['action' => 'review'])->assertValid();
    foreach (['approve', 'view'] as $action) {
        DB::table('privilege_requests')->insert([
            'user_id' => $this->owner->id, 'requested_by' => $this->officer->id, 'resource' => 'document', 'action' => $action,
            'company_id' => $this->company, 'status' => 'granted', 'starts_at' => now(), 'ends_at' => now()->addHour(),
            'reason' => 'Revisión de procedimientos', 'granted_at' => now(),
        ]);
    }
    $this->actingAs($this->owner)->post("$url/transicion", ['action' => 'approve'])->assertValid();
    $this->actingAs($this->officer)->post("$url/transicion", ['action' => 'publish'])->assertValid();
    $this->post($path, ['kind' => 'policy', 'company_id' => $this->company, 'title' => 'Política', 'reading_days' => 7,
        'file' => UploadedFile::fake()->createWithContent('politica.txt', 'Política interna'),
        'valid_from' => '2026-06-01', 'valid_until' => '2026-09-30',
    ])->assertValid();
    $policy = DB::table('document_versions')->max('id');
    $this->post("/evidencias/versiones/$policy/transicion", ['action' => 'review'])->assertValid();
    $this->actingAs($this->owner)->post("/evidencias/versiones/$policy/transicion", ['action' => 'approve'])->assertForbidden();
    $this->get($url)->assertDownload()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->travel(61)->minutes();
    $this->get($url)->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('readings', 0)->has('versions', 0));
    $this->assertDatabaseHas('audit_events', ['event' => 'version.download.denied', 'object_id' => (string) $v->id]);
});

it('rechaza la autoaprobación del suplente y permite configurar el rol de prórroga por alcance', function () {
    $scope = controlScope($this->company);
    $decision = controlDecision($scope, catalogEntry());
    $task = requestSupport($this->position, [$decision]);
    DB::table('substitutions')->insert([
        'holder_id' => $this->officer->id, 'delegate_id' => $this->owner->id, 'permissions' => json_encode(['evidence']),
        'starts_at' => now(), 'ends_at' => now()->addDay(), 'approved_at' => now(),
    ]);
    $this->actingAs($this->owner)->post("/evidencias/solicitudes/$task/seguimiento", [
        'kind' => 'extension', 'note' => 'Se debe corregir', 'date' => '2026-06-08',
    ])->assertValid();
    $event = DB::table('evidence_events')->sole()->id;
    $decisionData = ['approved' => true, 'comment' => 'Aceptada'];
    $this->post("/evidencias/prorrogas/$event", $decisionData)->assertForbidden();
    $version = sendSupport($task);
    $this->post("/evidencias/versiones/$version/revisar", $decisionData)->assertForbidden();
    $this->actingAs($this->officer)->post('/evidencias/reglas', [
        'company_id' => $this->company, 'extension_role' => 'comite', 'scope_id' => $scope, 'segregation' => true,
    ])->assertValid();
    $this->post("/evidencias/prorrogas/$event", $decisionData)->assertForbidden();
    $member = User::factory()->create()->assignRole('comite');
    $this->actingAs($member)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('items.0.events.0.can_decide', true)->has('items.0.versions', 0));
    $this->get("/evidencias/versiones/$version")->assertForbidden();
    $this->post("/evidencias/prorrogas/$event", $decisionData)->assertValid();
    $this->assertDatabaseHas('evidence_requests', ['id' => $task, 'due_on' => '2026-06-08', 'original_due_on' => '2026-06-02']);
});

it('detecta la carga interrumpida, mantiene el contenido cifrado y no confirma ni vincula el pendiente', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $task = requestSupport($this->position, [$decision]);
    $file = UploadedFile::fake()->createWithContent('informe.txt', 'Contenido privado de la evidencia');
    expect(fn () => VersionVault::store($this->owner, $file, [
        'kind' => 'evidence', 'company_id' => $this->company, 'request_id' => $task, 'title' => 'Respaldo',
    ], ['valid_from' => '2026-06-01', 'valid_until' => '2026-06-30'], function () {
        throw new RuntimeException('Interrupción al confirmar');
    }))->toThrow(RuntimeException::class, 'Interrupción al confirmar');
    $v = DB::table('document_versions')->sole();
    expect($v->confirmed_at)->toBeNull()->and($v->status)->toBe('pending')
        ->and(Storage::disk('private')->get($v->object_key))->not->toContain('Contenido privado')
        ->and($v->sha256)->toBe(hash('sha256', 'Contenido privado de la evidencia'))
        ->and(Coverage::available($this->company, '2026-06-01'))->toBe([]);
    $this->get("/evidencias/versiones/$v->id")->assertForbidden();
    $this->post("/evidencias/versiones/$v->id/revisar", ['approved' => true])->assertStatus(409);
    $this->post("/controles/decisiones/$decision/evaluaciones", [
        'owner_position_id' => $this->position, 'implemented' => true, 'measure' => 'Procedimiento', 'justification' => 'Firma', 'version_id' => $v->id,
    ])->assertInvalid('version_id');
    $this->artisan('cumplimiento:conciliar')->expectsOutputToContain("Versión $v->id incompleta")->assertFailed();
    $this->assertDatabaseCount('control_support', 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.confirmed']);
});

it('impide aprobar un objeto alterado y admite una versión de corrección', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $task = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $v = sendSupport($task);
    Storage::disk('private')->put(DB::table('document_versions')->value('object_key'), 'otro contenido');
    $this->actingAs($this->officer)->post("/evidencias/versiones/$v/revisar", ['approved' => true])->assertStatus(409);
    $this->assertDatabaseCount('control_support', 0);
    $this->assertDatabaseHas('evidence_requests', ['id' => $task, 'status' => 'observed']);
    $this->actingAs($this->owner);
    $new = sendSupport($task);
    $this->actingAs($this->officer);
    reviewSupport($new);
    expect(array_keys(Coverage::available($this->company, '2026-06-01')))->toBe([$new]);
});

it('conserva la madurez al corte sin proponer una evidencia vencida para la evaluación de hoy', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $task = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $version = sendSupport($task);
    $this->actingAs($this->officer);
    reviewSupport($version);
    measureControl($decision, $this->position, $version);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('maturity.radar.0.decision_id', $decision)
        ->where('matrix.0.cells.0.documents.0.available_today', true));
    $this->travelTo('2026-06-03 10:00');
    measureControl($decision, $this->position);
    $this->get('/controles?date=2026-06-01')->assertInertia(fn (Page $page) => $page
        ->where('maturity.radar.0.current', 0)->where('maturity.radar.0.target', 4)
        ->where('matrix.0.cells.0.history.0.version_id', $version)
        ->where('matrix.0.cells.0.documents.0.id', $version)
        ->where('matrix.0.cells.0.documents.0.available_today', false));
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('maturity.radar', 0)->where('matrix.0.cells.0.current_level', null)
        ->where('matrix.0.cells.0.history.1.current_level', 0));
});

it('oculta referencias históricas sin permiso de evidencia y las conserva para la auditoría', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $task = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $v = sendSupport($task);
    $this->actingAs($this->officer);
    reviewSupport($v);
    measureControl($decision, $this->position, $v);
    $viewer = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $viewer->id, 'requested_by' => $this->officer->id, 'resource' => 'control', 'action' => 'view',
        'company_id' => $this->company, 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Consulta de madurez',
    ]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('maturity.radar.0.version_id', $v)->where('maturity.radar.0.reason', 'Informe de pruebas'));
    $this->actingAs($viewer)->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('matrix.0.cells.0.documents', 0)->where('matrix.0.cells.0.history.0.version_id', null)
        ->where('matrix.0.verified', true)->where('maturity.radar.0.version_id', null));
    $this->assertDatabaseHas('control_assessments', ['decision_id' => $decision, 'version_id' => $v]);
});

it('activa las lecturas por empresa, área y cargo y mantiene una confirmación separada por versión', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Lector']);
    $reader = User::factory()->create(['person_id' => $person]);
    $area = DB::table('areas')->insertGetId(['name' => 'Pagos']);
    $position = DB::table('positions')->insertGetId(['name' => 'Revisor']);
    $function = DB::table('functions')->insertGetId(['name' => 'Analizar']);
    DB::table('assignments')->insert([
        'company_id' => $this->company, 'area_id' => $area, 'position_id' => $position, 'function_id' => $function,
        'person_id' => $person, 'starts_at' => '2026-06-05 09:00:00',
    ]);
    $document = null;
    foreach (['2026-06-01', '2026-06-08'] as $day) {
        $this->travelTo("$day 11:00");
        $this->actingAs($this->officer)->post('/evidencias/documentos', [
            'company_id' => $this->company, 'document_id' => $document, 'title' => 'Aprobación de pagos', 'kind' => 'policy',
            'base_version_id' => $version ?? null,
            'valid_from' => $day, 'valid_until' => '2026-12-31', 'area_id' => $area, 'position_id' => $position,
            'target_company_id' => $this->company, 'reading_days' => 5, 'reader_ids' => [$reader->id],
            'file' => UploadedFile::fake()->createWithContent('politica.txt', 'Verificar identidad'),
        ])->assertValid();
        $document = DB::table('documents')->sole()->id;
        $version = DB::table('document_versions')->max('id');
        foreach (['review', 'approve', 'publish'] as $action) {
            $this->post("/evidencias/versiones/$version/transicion", compact('action'))->assertValid();
        }
        if ($day === '2026-06-01') {
            $this->actingAs($reader)->post("/evidencias/versiones/$version/lectura")->assertForbidden();
            $this->travelTo('2026-06-05 10:00');
        }
        $due = now()->addDays(5)->toDateString();
        $this->actingAs($this->officer)->get('/evidencias')->assertInertia(fn (Page $page) => $page
            ->has("pending.$version", 1)->where("pending.$version.0.due_on", $due));
        $this->actingAs($reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
            ->has('readings', 1)->where('readings.0.due_on', $due)->where('readings.0.read_on', null));
        $this->post("/evidencias/versiones/$version/lectura")->assertValid();
        $this->post("/evidencias/versiones/$version/lectura")->assertInvalid('read_on');
    }
    $this->assertDatabaseCount('document_readings', 2);
});

it('exige una justificación al observar y controla los niveles de madurez de cero a cinco', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $task = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $v = sendSupport($task);
    $this->actingAs($this->officer)->post("/evidencias/versiones/$v/revisar", ['approved' => '0'])->assertInvalid('comment');
    reviewSupport($v);
    $data = ['owner_position_id' => $this->position, 'implemented' => true, 'measure' => 'Prueba', 'justification' => 'Evaluación', 'target_level' => 5];
    foreach ([-1, 6] as $level) {
        $this->post("/controles/decisiones/$decision/evaluaciones", $data + ['current_level' => $level, 'version_id' => $v])->assertInvalid('current_level');
    }
    $this->post("/controles/decisiones/$decision/evaluaciones", $data + ['current_level' => 0])->assertInvalid('version_id');
    $this->post("/controles/decisiones/$decision/evaluaciones", $data + ['current_level' => 0, 'version_id' => $v])->assertValid();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('maturity.radar.0.gap', 5));
});

it('separa la lectura de certificación de la lectura documental y de las solicitudes de evidencia en ambos sentidos', function () {
    $external = User::factory()->create();
    $reader = User::factory()->create();
    $audit = ['name' => 'Certificación', 'company_id' => $this->company, 'starts_on' => '2026-06-01', 'ends_on' => '2026-06-15'];
    $this->post('/auditorias', $audit + ['reader_id' => $external->id])->assertRedirect()->assertValid();
    $document = ['title' => 'Procedimiento', 'kind' => 'procedure', 'company_id' => $this->company, 'valid_from' => '2026-06-01', 'valid_until' => '2026-06-30'];
    $this->post('/evidencias/documentos', $document + [
        'reader_ids' => [$external->id], 'file' => UploadedFile::fake()->createWithContent('proceso.txt', 'Documento de prueba'),
    ])->assertInvalid('reader_ids');
    $this->post('/evidencias/documentos', $document + [
        'reader_ids' => [$reader->id], 'file' => UploadedFile::fake()->createWithContent('proceso.txt', 'Documento de prueba'),
    ])->assertRedirect()->assertValid();
    $doc = DB::table('documents')->sole();
    $this->post("/evidencias/documentos/$doc->id/acceso", ['user_id' => $external->id, 'enabled' => true])->assertInvalid('user_id');
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $position = DB::table('positions')->insertGetId(['name' => 'CTO']);
    assignControlPosition($external, $this->company, $position);
    $this->post('/evidencias/solicitudes', [
        'decision_ids' => [$decision], 'owner_position_id' => $position, 'title' => 'Operación', 'period_from' => '2026-06-01',
        'period_until' => '2026-06-01', 'due_on' => '2026-06-02', 'interval_days' => 0,
    ])->assertInvalid('owner_position_id');
    $this->assertDatabaseCount('evidence_schedules', 0);
    requestSupport($this->position, [$decision]);
    $id = DB::table('audits')->sole()->id;
    foreach ([$reader, $this->owner] as $internal) {
        $this->post("/auditorias/$id/lectores", ['reader_id' => $internal->id, 'revoke' => false])->assertInvalid('reader_id');
    }
    $this->assertDatabaseCount('audit_readers', 1);
    expect(DB::table('document_readers')->sole()->user_id)->toBe($reader->id);
    $this->post("/auditorias/$id/lectores", ['reader_id' => $external->id, 'revoke' => true])->assertRedirect()->assertValid();
    $this->post("/evidencias/documentos/$doc->id/acceso", ['user_id' => $external->id, 'enabled' => true])->assertRedirect()->assertValid();
});

it('revalida los lectores si la autorización de certificación cambia durante una carga', function () {
    $external = User::factory()->create();
    $this->post('/auditorias', ['name' => 'Certificación', 'company_id' => $this->company, 'starts_on' => '2026-06-01',
        'ends_on' => '2026-06-15'])->assertRedirect()->assertValid();
    $audit = DB::table('audits')->sole()->id;
    $pending = true;
    DB::listen(function (QueryExecuted $query) use ($external, $audit, &$pending) {
        if ($pending && str_starts_with($query->sql, 'insert into "document_versions"')) {
            $pending = false;
            DB::table('audit_readers')->insert(['audit_id' => $audit, 'user_id' => $external->id]);
        }
    });
    $this->post('/evidencias/documentos', [
        'title' => 'Contrato', 'kind' => 'procedure', 'company_id' => $this->company, 'valid_from' => '2026-06-01',
        'valid_until' => '2026-06-30', 'reader_ids' => [$this->owner->id, $external->id],
        'file' => UploadedFile::fake()->createWithContent('contrato.txt', 'Contrato de prueba'),
    ])->assertInvalid('reader_ids');
    $this->assertDatabaseCount('document_readers', 0);
    $this->assertDatabaseCount('audit_readers', 1);
    expect(DB::table('document_versions')->sole()->confirmed_at)->toBeNull();
});

it('pausa la recurrencia completa al vencer un permiso y permite al oficial reanudar sin repetir períodos', function () {
    $scheduler = User::factory()->create();
    $other = DB::table('companies')->insertGetId(['name' => 'México', 'country' => 'MX']);
    $edition = catalogEntry();
    $ids = [];
    foreach ([$this->company, $other] as $company) {
        $ids[] = controlDecision(controlScope($company), $edition);
        foreach (['control' => 'view', 'evidence' => 'create'] as $resource => $action) {
            DB::table('privilege_requests')->insert([
                'user_id' => $scheduler->id, 'requested_by' => $this->officer->id, 'resource' => $resource, 'action' => $action,
                'company_id' => $company, 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Programar solicitudes',
                'ends_at' => $company === $other && $resource === 'control' ? now()->addDay() : null,
            ]);
        }
    }
    assignControlPosition($this->owner, $other, $this->position);
    $this->actingAs($scheduler)->post('/evidencias/solicitudes', [
        'owner_position_id' => $this->position, 'requested_by' => $this->officer->id, 'decision_ids' => $ids,
        'title' => 'Informe semanal', 'period_from' => '2026-06-01', 'period_until' => '2026-06-01',
        'due_on' => '2026-06-02', 'interval_days' => 7,
    ])->assertRedirect()->assertValid();
    $schedule = DB::table('evidence_schedules')->sole();
    expect($schedule->requested_by)->toBe($scheduler->id);
    $this->travelTo('2026-06-08 08:00');
    foreach ([1, 2] as $attempt) {
        $this->artisan('cumplimiento:procesar')->assertSuccessful();
    }
    $this->assertDatabaseCount('evidence_requests', 2);
    $this->assertDatabaseHas('evidence_schedules', ['id' => $schedule->id, 'paused_reason' => 'permission', 'next_start' => '2026-06-08']);
    expect(DB::table('audit_events')->where('event', 'evidence.schedule.denied')->count())->toBe(1)
        ->and(DB::table('notice_outbox')->where('key', 'like', 'evidence.paused.%')->pluck('user_id')->all())->toBe([$this->officer->id]);
    $path = "/evidencias/programaciones/$schedule->id";
    $payload = ['action' => 'resume', 'owner_position_id' => $this->position];
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('schedules', 0));
    $this->post($path, $payload)->assertForbidden();
    $this->actingAs($this->officer)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('schedules.0.paused_reason', 'permission')->has('schedules.0.decision_ids', 2));
    $this->post($path, $payload)->assertRedirect()->assertValid();
    $this->post($path, $payload)->assertInvalid('action');
    foreach ([1, 2] as $attempt) {
        $this->artisan('cumplimiento:procesar')->assertSuccessful();
    }
    $this->assertDatabaseCount('evidence_requests', 4);
    $this->assertDatabaseHas('evidence_schedules', ['id' => $schedule->id, 'requested_by' => $this->officer->id, 'next_start' => '2026-06-15']);
    $this->post($path, ['action' => 'pause'])->assertValid();
    $this->travelTo('2026-06-15 08:00');
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->assertDatabaseCount('evidence_requests', 4);
});

it('preserva asignaciones al sustituir a una cuenta deshabilitada y rechaza recurrencias sin actor', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $first = requestSupport($this->position, [$decision], 7);
    $id = DB::table('evidence_schedules')->sole()->id;
    $this->owner->update(['active' => false]);
    $this->travelTo('2026-06-08 10:00');
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->assertDatabaseHas('evidence_schedules', ['id' => $id, 'paused_reason' => 'owner']);
    $path = "/evidencias/programaciones/$id";
    $this->post($path, ['action' => 'resume', 'owner_id' => $this->owner->id])->assertInvalid(['owner_id', 'owner_position_id']);
    $this->post($path, ['action' => 'resume', 'owner_position_id' => $this->position])->assertInvalid('owner_position_id');
    $new = User::factory()->create();
    $position = DB::table('positions')->insertGetId(['name' => 'CTO']);
    assignControlPosition($new, $this->company, $position);
    $this->post($path, ['action' => 'resume', 'owner_position_id' => $position])->assertValid();
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->assertDatabaseHas('evidence_requests', ['id' => $first, 'owner_position_id' => $this->position]);
    $this->assertDatabaseHas('evidence_requests', ['period_from' => '2026-06-08', 'owner_position_id' => $position]);
    DB::table('evidence_schedules')->where('id', $id)->update(['requested_by' => null]);
    $this->travelTo('2026-06-15 10:00');
    $this->artisan('cumplimiento:procesar')->assertSuccessful();
    $this->assertDatabaseCount('evidence_requests', 2);
    $this->assertDatabaseHas('evidence_schedules', ['id' => $id, 'paused_reason' => 'permission']);
});

it('restringe el detalle del decisor de prórroga a solicitudes con una prórroga abierta', function () {
    $scope = controlScope($this->company);
    $task = requestSupport($this->position, [controlDecision($scope, catalogEntry())]);
    requestSupport($this->position, [controlDecision($scope, catalogEntry('A.2'))]);
    $this->post('/evidencias/reglas', [
        'company_id' => $this->company, 'segregation' => true, 'extension_role' => 'comite',
    ])->assertValid();
    $this->post("/evidencias/solicitudes/$task/seguimiento", ['kind' => 'follow', 'note' => 'Detalle reservado al equipo'])->assertValid();
    $member = User::factory()->create()->assignRole('comite');
    $this->actingAs($member)->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('items', 0));
    $this->actingAs($this->owner)->post("/evidencias/solicitudes/$task/seguimiento", [
        'kind' => 'extension', 'date' => '2026-06-04', 'note' => 'Revisión adicional',
    ])->assertValid();
    $this->actingAs($member)->get('/evidencias')->assertDontSee('Detalle reservado')->assertInertia(fn (Page $page) => $page
        ->has('items', 1)->has('items.0.events', 1)->where('items.0.events.0.kind', 'extension'));
    $id = DB::table('evidence_events')->where('kind', 'extension')->sole()->id;
    $this->post("/evidencias/prorrogas/$id", ['approved' => false, 'comment' => 'Sin cambio de plazo'])->assertValid();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('items', 0));
});

it('aplica el lector XLSX común sin fórmulas ni filas parciales y mantiene idempotencia en Benchmarks', function () {
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Servicio local']);
    $row = [$asset, 'Linux', 'L1', '2', '2026-05-01', 'Manual', 'pass'];
    $file = function (array $rows) {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([array_keys(BenchmarkData::rules()), ...$rows]);
        $file = UploadedFile::fake()->create('pruebas.xlsx');
        (new Xlsx($book))->setPreCalculateFormulas(false)->save($file->getPathname());
        $book->disconnectWorksheets();

        return $file;
    };
    $path = '/controles/benchmarks/excel';
    foreach ([[5 => '=1+1'], [6 => 'resultado desconocido']] as $invalid) {
        $this->post($path, ['file' => $file([$row, array_replace($row, $invalid)])])->assertInvalid('file');
        $this->assertDatabaseCount('benchmarks', 0);
        $this->assertDatabaseMissing('audit_events', ['event' => 'benchmark.record']);
    }
    $good = $file([array_replace($row, [4 => 46023])]);
    $this->post($path, ['file' => $good])->assertValid();
    $this->post($path, ['file' => $good])->assertValid();
    $this->assertDatabaseCount('benchmarks', 1);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('benchmarks', 1)->where('benchmarks.0.tested_on', '2026-01-01')->missing('benchmarks.0.import_key'));
});

it('conserva el respaldo legal oculto o vencido sin trasladarlo al cambiar de alcance', function () {
    $scope = controlScope($this->company);
    $decision = controlDecision($scope, catalogEntry());
    $other = controlDecision($scope, catalogEntry('A.2'));
    $task = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $version = sendSupport($task);
    $this->actingAs($this->officer);
    reviewSupport($version);
    $input = ['decision_id' => $decision, 'regulation' => 'Norma de prueba', 'article' => 'Art. 8', 'duty' => 'Conservar el registro',
        'owner_position_id' => $this->position, 'valid_from' => '2026-06-01', 'valid_until' => '2026-09-01', 'status' => 'pending'];
    $this->post('/controles/obligaciones', $input + ['version_id' => $version])->assertValid();
    $id = DB::table('legal_obligations')->sole()->id;
    $path = "/controles/obligaciones/$id";
    $manager = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $manager->id, 'requested_by' => $this->officer->id, 'resource' => 'control', 'action' => 'manage',
        'status' => 'granted', 'starts_at' => now(), 'reason' => 'Mantener obligaciones del grupo',
    ]);
    $this->actingAs($manager)->get('/controles')->assertInertia(fn (Page $page) => $page->where('obligations.0.version_id', null));
    $this->post($path, ['status' => 'partial', 'version_id' => null] + $input)->assertValid();
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'version_id' => $version, 'status' => 'partial']);
    $this->post($path, ['decision_id' => $other] + $input)->assertInvalid('version_id');
    $this->travelTo('2026-06-03 09:00');
    $this->actingAs($this->officer)->post($path, $input)->assertValid();
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'version_id' => $version]);
    $this->post($path, ['version_id' => $version] + $input)->assertInvalid('version_id');
    $this->post($path, ['clear_version' => '1', 'decision_id' => $other] + $input)->assertValid();
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'decision_id' => $other, 'version_id' => null]);
});

it('rechaza una reutilización que termina antes del comienzo de un alcance futuro', function () {
    $edition = catalogEntry();
    $decision = controlDecision(controlScope($this->company), $edition);
    $future = controlDecision(controlScope($this->company, 'API', '2026-06-02'), $edition);
    $task = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $version = sendSupport($task);
    $this->actingAs($this->officer);
    reviewSupport($version);
    $this->post("/controles/decisiones/$future/reutilizar", ['version_id' => $version])->assertInvalid('version_id');
    $this->assertDatabaseMissing('control_support', ['decision_id' => $future]);
});

it('conserva la política vigente si se retira la que aún no entró en vigor', function () {
    $first = publishPolicy($this->company, [$this->owner->id]);
    $document = DB::table('documents')->sole()->id;
    $future = publishPolicy($this->company, [$this->owner->id], $document);
    $this->post("/evidencias/versiones/$future/transicion", ['action' => 'obsolete'])->assertValid();
    $this->assertDatabaseHas('document_versions', ['id' => $first, 'status' => 'published', 'obsolete_at' => null]);
    $this->assertDatabaseHas('audit_events', ['object_id' => (string) $first, 'event' => 'document.rescheduled']);
    $this->travelTo('2026-07-02 08:00');
    $this->actingAs($this->owner)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->has('readings', 1)->where('readings.0.id', $first));
    $this->get("/evidencias/versiones/$first")->assertDownload();
    $this->get("/evidencias/versiones/$future")->assertForbidden();
});

it('vuelve a consultar la autorización individual antes de entregar los bytes', function () {
    $version = publishPolicy($this->company, [$this->owner->id]);
    $reader = $this->owner->id;
    $changed = false;
    DB::listen(function (QueryExecuted $query) use (&$changed, $reader) {
        if (! $changed && str_starts_with($query->sql, 'select "granted_at" from "document_readers"')) {
            $changed = true;
            DB::table('document_readers')->where('user_id', $reader)->update(['revoked_at' => now()]);
        }
    });
    $this->actingAs($this->owner)->get("/evidencias/versiones/$version")->assertForbidden()->assertDontSee('Política de acceso');
    expect($changed)->toBeTrue();
    $this->assertDatabaseHas('audit_events', ['event' => 'version.download.denied', 'object_id' => (string) $version]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.download', 'object_id' => (string) $version]);
});

it('impide escribir fuera del alcance terminado y mantiene consultable la evaluación original', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    measureControl($decision, $this->position);
    $this->travelTo('2026-10-01 09:00');
    $this->get('/controles?date=2026-09-30')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.editable', false)->where('matrix.0.cells.0.history.0.measure', 'Redundancia'));
    $path = "/controles/decisiones/$decision";
    $this->post("$path/evaluaciones", ['owner_position_id' => $this->position, 'implemented' => true,
        'measure' => 'Otro período', 'justification' => 'Prueba de vigencia'])->assertInvalid('measure');
    $this->post("$path/reutilizar", ['version_id' => 1])->assertInvalid('version_id');
    $this->assertDatabaseCount('control_assessments', 1);
    $this->assertDatabaseCount('control_support', 0);
});

it('calcula el plazo de lectura desde el acceso efectivo al asumir como oficial y conserva permisos anteriores', function () {
    $version = publishPolicy($this->company, [$this->owner->id]);
    $document = DB::table('documents')->sole()->id;
    $readers = [];
    foreach (['cargo', 'individual', 'permiso'] as $name) {
        $person = DB::table('people')->insertGetId(['name' => $name]);
        DB::table('employments')->insert(['person_id' => $person, 'company_id' => $this->company, 'starts_at' => now()]);
        $readers[$name] = User::factory()->create(['person_id' => $person]);
    }
    $this->travelTo('2026-06-03 09:00');
    $this->post("/evidencias/documentos/$document/acceso", ['user_id' => $readers['individual']->id, 'enabled' => true])->assertValid();
    $grant = ['requested_by' => $this->officer->id, 'status' => 'granted', 'reason' => 'Prueba de acceso', 'starts_at' => now()];
    DB::table('privilege_requests')->insert($grant + [
        'user_id' => $readers['permiso']->id, 'resource' => 'document', 'action' => 'manage',
        'company_id' => $this->company, 'resource_id' => $document, 'granted_at' => '2026-06-04 10:00:00',
    ]);
    $this->travelTo('2026-06-20 09:00');
    foreach ($readers as $reader) {
        DB::table('privilege_requests')->insert($grant + [
            'user_id' => $reader->id, 'resource' => 'oficial', 'action' => 'grant', 'granted_at' => now(),
        ]);
        $reader->assignRole('oficial');
    }
    $deadlines = ['cargo' => '2026-06-30', 'individual' => '2026-06-13', 'permiso' => '2026-06-14'];
    foreach ($readers as $name => $reader) {
        $this->actingAs($reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
            ->where('readings.0.id', $version)->where('readings.0.due_on', $deadlines[$name]));
    }
    $this->actingAs($this->officer)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where("pending.$version", fn ($pending) => $pending->pluck('due_on', 'id')->all() === [
            $readers['cargo']->id => '2026-06-30', $readers['individual']->id => '2026-06-13', $readers['permiso']->id => '2026-06-14',
        ]));
    $readers['cargo']->removeRole('oficial');
    $this->actingAs($readers['cargo'])->get("/evidencias/versiones/$version")->assertForbidden();
});

it('excluye respaldo de un período futuro de la madurez y las versiones del residual hasta su inicio', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $control = DB::table('controls')->sole()->id;
    measureControl($decision, $this->position);
    $first = requestSupport($this->position, [$decision]);
    $this->post('/evidencias/solicitudes', [
        'decision_ids' => [$decision], 'owner_position_id' => $this->position, 'title' => 'Segundo día',
        'period_from' => '2026-06-02', 'period_until' => '2026-06-02', 'due_on' => '2026-06-02', 'interval_days' => 0,
    ])->assertValid();
    $second = DB::table('evidence_requests')->max('id');
    $this->actingAs($this->owner);
    $current = sendSupport($first);
    $future = sendSupport($second);
    $this->actingAs($this->officer);
    reviewSupport($current);
    reviewSupport($future);
    $this->get("/evidencias/versiones/$future")->assertDownload();
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->has('matrix.0.cells.0.documents', 1)->where('matrix.0.cells.0.documents.0.id', $current));
    $this->post("/controles/decisiones/$decision/evaluaciones", [
        'implemented' => true, 'owner_position_id' => $this->position, 'measure' => 'Revisión', 'justification' => 'Prueba de cobertura',
        'current_level' => 2, 'target_level' => 4, 'version_id' => $future,
    ])->assertInvalid('version_id');
    $this->travelTo('2026-06-02 10:00');
    measureControl($decision, $this->position, $future);
    expect(Coverage::versions($control, $this->company, '2026-06-01'))->toBe([$current])
        ->and(Coverage::versions($control, $this->company, '2026-06-02'))->toEqualCanonicalizing([$current, $future])
        ->and(Coverage::versions($control, $this->company, '2026-06-03'))->toBe([]);
});

it('agrupa los acuerdos de la matriz y separa las acciones por empresa', function () {
    $secondCompany = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL']);
    $firstScope = controlScope($this->company);
    $secondScope = controlScope($secondCompany);
    foreach (['A.1', 'A.2'] as $code) {
        $edition = catalogEntry($code);
        $decision = controlDecision($firstScope, $edition);
        controlDecision($secondScope, $edition);
        $origin = [
            'origin_type' => 'control',
            'origin_id' => DB::table('control_decisions')->where('id', $decision)->value('control_id'),
        ];
        DB::table('committee_topics')->insert($origin + ['title' => 'Pendiente']);
        $topic = DB::table('committee_topics')->insertGetId($origin + [
            'title' => "Acuerdo $code",
            'resolved_at' => now(),
            'status' => 'aprobado',
        ]);
        foreach ([$this->company, $secondCompany] as $company) {
            $action = DB::table('actions')->insertGetId([
                'name' => "Revisar $code",
                'company_id' => $company,
                'owner_position_id' => $this->position,
                'due_on' => today()->addWeek(),
            ]);
            DB::table('action_origins')->insert([
                'origin_type' => 'topic',
                'origin_id' => $topic,
                'action_id' => $action,
            ]);
        }
    }

    $this->travelTo('2026-10-01 10:00:00');
    $topicQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$topicQueries) {
        if (str_contains($query->sql, 'from "committee_topics"')) {
            $topicQueries++;
        }
    });

    $this->get('/controles?date=2026-06-01&country=CL')->assertInertia(fn (Page $page) => $page
        ->has('matrix', 2)
        ->has('matrix.0.cells', 2)
        ->where('matrix.0.cells.0.editable', false)
        ->has('matrix.0.cells.0.topics', 1)
        ->missing('matrix.0.cells.0.topics.0.origin_id')
        ->has('matrix.0.cells.0.topics.0.actions', 1)
        ->where('matrix.0.cells.0.topics.0.actions.0.company_id', $this->company)
        ->where('matrix.0.cells.1.topics.0.actions.0.company_id', $secondCompany)
        ->where('matrix.1.cells.0.topics.0.title', 'Acuerdo A.2'));
    expect($topicQueries)->toBe(1);
});

it('omite consultas de permisos adicionales cuando no hay acuerdos resueltos', function () {
    $scope = controlScope($this->company);
    $decision = controlDecision($scope, catalogEntry());
    $control = DB::table('control_decisions')->where('id', $decision)->value('control_id');
    DB::table('committee_topics')->insert([
        'origin_type' => 'control',
        'origin_id' => $control,
        'title' => 'Aún pendiente',
    ]);

    $permissionQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$permissionQueries) {
        if (str_contains($query->sql, 'from "privilege_requests"')) {
            $permissionQueries++;
        }
    });

    $topics = ResolvedTopicQuery::forControls($this->owner, [$control => [$this->company]]);
    expect($topics)->toBe([])->and($permissionQueries)->toBe(0);
});

it('Mi trabajo conserva entregas y lecturas tras leer avisos y las retira al resolverlas', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $request = requestSupport($this->position, [$decision]);
    DB::table('employments')->insert([
        'person_id' => $this->owner->person_id, 'company_id' => $this->company, 'starts_at' => now(),
    ]);
    $reading = publishPolicy($this->company, [$this->owner->id]);
    DB::table('inbox_messages')->where('user_id', $this->owner->id)->update(['read_at' => now()]);

    $this->actingAs($this->owner)->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page
        ->component('Workspace/MyWork')
        ->where('today', '2026-06-01')
        ->has('items', 2)
        ->where('items.0.kind', 'submit')
        ->where('items.0.url', "/evidencias?request_id=$request")
        ->where('items.0.due_on', '2026-06-02')
        ->where('items.1.kind', 'read')
        ->where('items.1.url', "/evidencias?view=lecturas&reading_id=$reading"));

    $this->post("/evidencias/versiones/$reading/lectura")->assertValid();
    $version = sendSupport($request);
    $this->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page->has('items', 0));
    $this->actingAs($this->officer)->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page
        ->where('items.0.kind', 'review')
        ->where('items.0.url', "/evidencias?request_id=$request"));
    reviewSupport($version);
    $this->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page->has('items', 0));
});

it('Mi trabajo limita las acciones a la empresa y cargo vigentes y exige acceso al origen', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'Empresa B', 'country' => 'CL']);
    $task = ['owner_position_id' => $this->position, 'due_on' => today()->subDay()];
    $id = DB::table('actions')->insertGetId($task + ['company_id' => $this->company, 'name' => 'Acción del cargo']);
    DB::table('actions')->insert($task + ['company_id' => $other, 'name' => 'Acción ajena']);
    $this->actingAs($this->owner)->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page->has('items', 0));

    DB::table('privilege_requests')->insert([
        'user_id' => $this->owner->id, 'requested_by' => $this->officer->id,
        'status' => 'granted', 'action' => 'view', 'resource' => 'actions',
        'reason' => 'Seguimiento de acciones', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
    ]);
    $this->get('/mi-trabajo?user_id='.$this->officer->id)->assertOk()->assertInertia(fn (Page $page) => $page
        ->has('items', 1)->where('items.0.kind', 'action')->where('items.0.url', "/acciones?id=$id"));
    DB::table('actions')->where('id', $id)->update(['progress' => 100]);
    $this->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page->has('items', 0));
    DB::table('actions')->where('id', $id)->update(['progress' => 30]);
    DB::table('assignments')->update(['ends_at' => now()->addMinute()]);
    $this->travel(2)->minutes();
    $this->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page->has('items', 0));
});

it('Mi trabajo muestra aprobaciones documentales solo al revisor autorizado y sin inventar plazos', function () {
    $this->post('/evidencias/documentos', [
        'company_id' => $this->company, 'title' => 'Política en revisión', 'kind' => 'policy',
        'valid_from' => '2026-06-01', 'valid_until' => '2026-12-31',
        'file' => UploadedFile::fake()->createWithContent('politica.txt', 'Borrador'),
        'reader_ids' => [$this->owner->id], 'confirmation' => false, 'reading_days' => 10,
    ])->assertValid();
    $version = DB::table('document_versions')->sole()->id;
    $this->post("/evidencias/versiones/$version/transicion", ['action' => 'review'])->assertValid();
    $this->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page
        ->has('items', 1)->where('items.0.kind', 'approve')->where('items.0.due_on', null)
        ->where('items.0.url', "/evidencias?view=documentos&version_id=$version")
        ->missing('items.0.object_key'));
    $this->actingAs($this->owner)->get('/mi-trabajo')->assertOk()->assertInertia(fn (Page $page) => $page->has('items', 0));
});

it('Mi trabajo separa la revisión y la prórroga del plazo original y evita la autoaprobación', function () {
    $scope = controlScope($this->company);
    $request = requestSupport($this->position, [controlDecision($scope, catalogEntry())]);
    $this->owner->assignRole(Role::findOrCreate('comite'));
    $reviewer = User::factory()->create()->assignRole('comite');
    DB::table('control_scopes')->where('id', $scope)->update(['extension_role' => 'comite']);
    $this->actingAs($this->owner)->post("/evidencias/solicitudes/$request/seguimiento", [
        'kind' => 'extension', 'note' => 'Requiere ajuste', 'date' => '2026-06-08',
    ])->assertValid();
    sendSupport($request);
    $this->travel(3)->days();
    $this->get('/mi-trabajo')->assertInertia(fn (Page $page) => $page->has('items', 0));
    $this->actingAs($this->officer)->get('/mi-trabajo')->assertInertia(fn (Page $page) => $page
        ->has('items', 1)->where('items.0.kind', 'review')->where('items.0.due_on', null));
    $this->actingAs($reviewer)->get('/mi-trabajo')->assertInertia(fn (Page $page) => $page
        ->has('items', 1)->where('items.0.kind', 'extension')->where('items.0.due_on', null)
        ->where('items.0.url', "/evidencias?request_id=$request"));
    DB::table('evidence_events')->where('kind', 'extension')->update(['approved' => false]);
    $this->get('/mi-trabajo')->assertInertia(fn (Page $page) => $page->has('items', 0));
});

it('Mi trabajo omite evidencias cuya sociedad no coincide con el alcance o la versión', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'Filial adicional', 'country' => 'CL']);
    $scope = controlScope($this->company);
    $request = requestSupport($this->position, [controlDecision($scope, catalogEntry())]);
    DB::table('control_scopes')->where('id', $scope)->update(['company_id' => $other]);
    $this->actingAs($this->owner)->get('/mi-trabajo')->assertInertia(fn (Page $page) => $page->has('items', 0));
    DB::table('control_scopes')->where('id', $scope)->update(['company_id' => $this->company]);
    $version = sendSupport($request);
    DB::table('document_versions')->where('id', $version)->update(['company_id' => $other]);
    $this->actingAs($this->officer)->get('/mi-trabajo')->assertInertia(fn (Page $page) => $page->has('items', 0));
});

it('enlaza el impacto documental con el escenario y la obligación de su alcance', function () {
    $scope = controlScope($this->company);
    $decision = controlDecision($scope, catalogEntry());
    $control = DB::table('control_decisions')->where('id', $decision)->value('control_id');
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Equipo de ejercicio']);
    $risk = DB::table('risks')->insertGetId([
        'company_id' => $this->company, 'asset_id' => $asset, 'name' => 'Escenario de ejercicio',
        'owner_position_id' => $this->position, 'threat' => 'Pérdida', 'vulnerability' => 'Plazo',
    ]);
    DB::table('risk_controls')->insert(['risk_id' => $risk, 'control_id' => $control]);
    $request = requestSupport($this->position, [$decision]);
    $this->actingAs($this->owner);
    $file = sendSupport($request);
    $this->actingAs($this->officer);
    reviewSupport($file);
    $this->post('/controles/obligaciones', [
        'regulation' => 'Norma de ejercicio', 'article' => 'Art. 1', 'duty' => 'Revisar accesos',
        'owner_position_id' => $this->position, 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31',
        'status' => 'pending', 'decision_id' => $decision, 'version_id' => $file,
    ])->assertValid();
    $id = DB::table('legal_obligations')->sole()->id;
    $version = DB::table('document_versions')->where('id', $file)->sole();
    $links = DocumentImpact::references($this->officer, $version);
    expect($links["risk.$risk.$file"]['url'])->toBe("/riesgos?id=$risk")
        ->and($links["legal.$id.$file"]['url'])->toBe("/controles?tab=legal&scope_id=$scope&control_id=$control&item=$id");
    expect(DocumentImpact::references(User::factory()->create(), $version))->toBeEmpty();
    DB::table('legal_obligations')->where('id', $id)->update(['withdrawn_at' => now()]);
    $direct = DB::table('legal_obligations')->insertGetId([
        'regulation' => 'Norma de ejemplo', 'article' => 'Art. 2', 'duty' => 'Documentar',
        'owner_position_id' => $this->position, 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31',
        'status' => 'pending', 'company_id' => $this->company, 'version_id' => $file, 'author_id' => $this->officer->id,
    ]);
    $links = DocumentImpact::references($this->officer, $version);
    expect(isset($links["legal.$id.$file"]))->toBeFalse()
        ->and($links["legal.$direct.$file"]['url'])->toBe("/controles?tab=legal&item=$direct");
    expect(DocumentImpact::references(User::factory()->create(), $version))->toBeEmpty();
});

it('P03 evalúa y pide evidencias puntuales sin descargar, revisar, programar o administrar el catálogo', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $actor = User::factory()->create();
    rbacGrant($actor, 'P03', $this->company);
    $this->actingAs($actor)->get('/controles')->assertOk();
    measureControl($decision, $this->position);
    $request = requestSupport($this->position, [$decision]);
    $task = DB::table('evidence_requests')->find($request);
    expect(EvidencePolicy::view($actor, $task))->toBeTrue()
        ->and(EvidencePolicy::file($actor, $task))->toBeFalse()
        ->and($actor->allows('approve', 'evidence', $request, $this->company))->toBeFalse();
    $this->post('/controles', [])->assertForbidden();
    $this->post('/evidencias/solicitudes', [
        'decision_ids' => [$decision], 'owner_position_id' => $this->position, 'title' => 'Programación', 'period_from' => '2026-06-01',
        'period_until' => '2026-06-01', 'due_on' => '2026-06-02', 'interval_days' => 7,
    ])->assertForbidden();
    rbacGrant($actor, 'evidence.file', $this->company);
    expect(EvidencePolicy::file($actor, $task))->toBeTrue();
});

it('separa la matriz legal de la evaluación de controles y limita la edición por empresa', function () {
    $decision = controlDecision(controlScope($this->company), catalogEntry());
    $data = ['regulation' => 'Norma del ejercicio', 'article' => 'Sección 1', 'duty' => 'Revisar accesos', 'owner_position_id' => $this->position,
        'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31', 'status' => 'pending', 'decision_id' => $decision];
    $this->post('/controles/obligaciones', $data)->assertValid();
    $reviewer = User::factory()->create();
    rbacGrant($reviewer, 'P03', $this->company);
    $this->actingAs($reviewer)->get('/controles')->assertInertia(fn (Page $page) => $page->has('matrix', 1)->has('obligations', 0));
    $legal = User::factory()->create();
    rbacGrant($legal, 'legal.view', $this->company);
    $this->actingAs($legal)->get('/controles')->assertInertia(fn (Page $page) => $page->has('matrix', 0)->has('obligations', 1)
        ->where('legalCells.0.id', $decision)->missing('legalCells.0.justification')->has('legalEditable', 0));
    $this->post('/controles/obligaciones', $data)->assertForbidden();
    rbacGrant($legal, 'legal.update', $this->company);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('legalEditable.0', $this->company));
    $this->post('/controles/obligaciones', ['article' => 'Sección 2'] + $data)->assertValid();
    $this->assertDatabaseCount('legal_obligations', 2);
});
