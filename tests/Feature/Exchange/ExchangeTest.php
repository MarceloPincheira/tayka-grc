<?php

use App\Exchange\Data\TemplateData;
use App\Exchange\Queries\ExportQuery;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use Tests\Support\RiskEvidence;

/** @param list<list<scalar|null>> $rows */
function exchangeFile(array $rows): UploadedFile
{
    $book = new Spreadsheet;
    $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
    ob_start();
    (new Writer($book))->setPreCalculateFormulas(false)->save('php://output');

    return UploadedFile::fake()->createWithContent('acciones.xlsx', (string) ob_get_clean());
}

/** @return list<list<scalar|null>> */
function excelRows(string $bytes): array
{
    $file = UploadedFile::fake()->createWithContent('export.xlsx', $bytes);
    $sheet = (new Reader)->load($file->getRealPath())->getActiveSheet();
    foreach ($sheet->getCoordinates() as $key) {
        expect($sheet->getCell($key)->isFormula())->toBeFalse();
    }

    return $sheet->toArray('', false, false);
}

function exchangeTemplate(): int
{
    $mapping = ['name' => 'Actividad', 'owner_position' => 'Cargo', 'corporate_code' => 'ID grupo', 'local_code' => 'Código local', 'due_on' => 'Fecha', 'origin_type' => 'Tipo', 'origin_id' => 'Registro', 'progress' => 'Avance'];
    $columns = [];
    foreach ($mapping as $field => $header) {
        $columns[] = compact('field', 'header');
    }
    test()->post('/intercambio/empresas/'.test()->company.'/plantillas', ['columns' => $columns, 'name' => 'Matriz CL'])->assertSessionHasNoErrors();

    return DB::table('exchange_templates')->value('id');
}

/** @param list<list<scalar|null>> $rows */
function loadActions(array $rows, int $template): int
{
    $file = exchangeFile([['Actividad', 'Cargo', 'ID grupo', 'Código local', 'Fecha', 'Tipo', 'Registro', 'Avance'], ...$rows]);
    test()->post("/intercambio/plantillas/$template/cargas", compact('file'))->assertSessionHasNoErrors();

    return DB::table('exchange_batches')->max('id');
}

/**
 * @return array{
 *     rows: list<array{fields: array<string, scalar|null>, error: ?string, ...}>, revision: string,
 *     id: int, template_id: int, reverted_at: ?string, protected: list<int>
 * }
 */
function actionPreview(int $id): array
{
    return test()->get('/intercambio?batch='.$id)->assertOk()->viewData('page')['props']['preview'];
}

function exchangeAction(int $progress): int
{
    return DB::table('actions')->insertGetId([
        'name' => 'Ajustar control', 'company_id' => test()->company, 'owner_position_id' => test()->position,
        'due_on' => '2027-01-10', 'progress' => $progress, 'corporate_code' => 'AC-4',
    ]);
}

function linkExchangeCorrection(int $action): void
{
    [, $version] = RiskEvidence::create(test()->company, test()->officer);
    $decision = DB::table('control_decisions')->soleValue('id');
    $measure = DB::table('control_measures')->insertGetId([
        'name' => 'Muestreo', 'procedure' => 'Inspeccionar', 'steps' => '["Verificar"]', 'owner_position_id' => test()->position,
        'interval_days' => 30, 'first_due_on' => today(), 'created_at' => now(),
    ]);
    DB::table('control_measure_decisions')->insert(['measure_id' => $measure, 'decision_id' => $decision]);
    $run = DB::table('control_measure_runs')->insertGetId([
        'measure_id' => $measure, 'decision_id' => $decision, 'version_id' => $version, 'performed_on' => today(),
        'results' => '["fail"]', 'notes' => 'Revisar', 'author_id' => test()->officer->id, 'created_at' => now(), 'approved' => true,
    ]);
    DB::table('corrective_runs')->insert(['action_id' => $action, 'run_id' => $run, 'created_by' => test()->officer->id, 'created_at' => now()]);
}

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Chile', 'country' => 'CL']);
});

it('exporta columnas en el orden elegido, excluye otras filiales y escribe texto sin fórmulas', function () {
    $template = exchangeTemplate();
    $other = DB::table('companies')->insertGetId(['name' => 'Perú', 'country' => 'PE']);
    foreach ([$this->company, $other] as $company) {
        DB::table('actions')->insert(['name' => '=1+1', 'company_id' => $company, 'owner_position_id' => $this->position, 'due_on' => today()]);
    }
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page->has('companies', 2)->where('canImport', true));
    $download = $this->get("/intercambio/empresas/$this->company/exportar/actions?template=$template")->assertRedirect();
    $content = $this->get($download->headers->get('Location'))->assertOk()->streamedContent();
    $rows = excelRows($content);
    expect($rows)->toHaveCount(2)->and($rows[0])->toBe(['Actividad', 'Cargo', 'ID grupo', 'Código local', 'Fecha', 'Tipo', 'Registro', 'Avance'])
        ->and($rows[1][0])->toBe('=1+1')->and($rows[1][1])->toBe('OSI');
    $this->get("/intercambio/empresas/$other/exportar/actions?template=$template")->assertNotFound();
    $this->assertDatabaseHas('audit_events', ['event' => 'exchange.download']);
});

it('exporta la identidad de proveedores solo para contratos de la sociedad autorizada', function () {
    $reader = User::factory()->create();
    $other = DB::table('companies')->insertGetId(['name' => 'Sociedad ajena', 'country' => 'CL']);
    foreach ([$this->company, $other] as $company) {
        $supplier = DB::table('suppliers')->insertGetId([
            'name' => "Origen $company", 'legal_name' => "Prestador $company SpA", 'trade_name' => "=Marca $company",
        ]);
        DB::table('contracts')->insert([
            'company_id' => $company, 'owner_position_id' => $this->position, 'supplier_id' => $supplier,
            'service' => 'Telefonía', 'criticality' => 'Alta', 'starts_on' => today(), 'evaluation' => 'Conforme',
        ]);
    }
    $grant = [
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'action' => 'view', 'reason' => 'Validar contratos',
        'status' => 'granted', 'starts_at' => now(), 'company_id' => $this->company,
    ];
    DB::table('privilege_requests')->insert([$grant + ['resource' => 'exchange'], $grant + ['resource' => 'inventory']]);
    $this->actingAs($reader)->get("/intercambio/empresas/$other/exportar/contracts")->assertForbidden();
    $url = "/intercambio/empresas/$this->company/exportar/contracts";
    $link = $this->get($url)->assertRedirect()->headers->get('Location');
    $book = excelRows($this->get($link)->assertOk()->streamedContent());
    expect($book)->toHaveCount(2);
    expect(array_combine($book[0], $book[1]))->toMatchArray([
        'Proveedor' => "Origen $this->company", 'Razón social' => "Prestador $this->company SpA", 'Nombre de fantasía' => "=Marca $this->company",
    ]);
    $link = $this->get($url)->assertRedirect()->headers->get('Location');
    DB::table('privilege_requests')->where('resource', 'inventory')->update(['status' => 'revoked']);
    $this->get($link)->assertForbidden();
});

it('exporta los cargos de cada módulo y deja en blanco las responsabilidades personales antiguas', function () {
    $company = ['company_id' => $this->company];
    $owned = ['owner_position_id' => $this->position];
    $author = ['author_id' => $this->officer->id];
    $period = ['period_from' => today(), 'period_until' => today()->addWeek()];
    $cto = DB::table('positions')->insertGetId(['name' => 'CTO']);
    $asset = DB::table('assets')->insertGetId($company + $owned + ['name' => 'Servidor', 'custodian_position_id' => $cto]);
    DB::table('assets')->insert($company + ['name' => 'Anterior', 'owner_id' => $this->officer->id, 'custodian_id' => $this->officer->id]);
    DB::table('actions')->insert($company + ['name' => 'Anterior', 'owner_id' => $this->officer->id, 'due_on' => today()]);
    DB::table('risks')->insert($company + $owned + ['name' => 'Interrupción', 'asset_id' => $asset, 'threat' => 'Fallo', 'vulnerability' => 'Sede']);
    foreach (['services', 'processes'] as $table) {
        DB::table($table)->insert($company + $owned + ['name' => 'Pagos']);
    }
    DB::table('contracts')->insert($company + $owned + ['supplier_id' => DB::table('suppliers')->insertGetId(['name' => 'Proveedor']),
        'service' => 'Telefonía', 'criticality' => 'Alta', 'starts_on' => today(), 'evaluation' => 'Conforme']);
    $control = DB::table('controls')->insertGetId(['code' => 'A-1', 'name' => 'Política']);
    $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => 'annex', 'edition' => '2023']);
    $scope = DB::table('control_scopes')->insertGetId($company + $period + ['service' => 'Atención', 'processes' => 'Soporte',
        'stakeholders' => 'Clientes', 'needs' => 'Acceso']);
    $decision = DB::table('control_decisions')->insertGetId($owned + $author + ['scope_id' => $scope, 'control_id' => $control,
        'edition_id' => $edition, 'applicable' => true, 'justification' => 'Vigente', 'created_at' => now()]);
    DB::table('control_assessments')->insert($author + ['decision_id' => $decision, 'owner_position_id' => $cto,
        'implemented' => false, 'measure' => 'Revisar', 'justification' => 'Cambio de cargo', 'created_at' => now()]);
    DB::table('legal_obligations')->insert($owned + $author + ['decision_id' => $decision, 'regulation' => 'Norma',
        'article' => 'A', 'duty' => 'Publicar', 'valid_from' => today(), 'valid_until' => today()->addWeek(), 'status' => 'pending']);
    $request = $owned + $period + ['title' => 'Registro', 'due_on' => today()->addWeek()];
    $schedule = DB::table('evidence_schedules')->insertGetId($request + ['interval_days' => 7, 'decision_ids' => json_encode([$decision])]);
    DB::table('evidence_requests')->insert($request + $company + ['decision_id' => $decision, 'schedule_id' => $schedule, 'original_due_on' => today()->addWeek()]);
    foreach (['assets', 'services', 'processes', 'contracts', 'risks', 'legal', 'controls', 'evidence', 'actions'] as $module) {
        $url = $this->get("/intercambio/empresas/$this->company/exportar/$module")->assertRedirect()->headers->get('Location');
        $book = excelRows($this->get($url)->assertOk()->streamedContent());
        $fields = array_combine($book[0], $book[1]);
        if ($module === 'assets') {
            expect($fields['Custodio (cargo)'])->toBe('CTO')->and(array_slice($book[2], 2, 2))->toBe(['', '']);
        }
        expect($fields[in_array($module, ['assets', 'risks']) ? 'Propietario (cargo)' : 'Responsable (cargo)'])
            ->toBe(match ($module) {
                'actions' => '',
                'controls' => 'CTO',
                default => 'OSI',
            });
    }
});

it('archiva las plantillas y cargas de cuentas sin reinterpretar identificadores como cargos', function () {
    $template = exchangeTemplate();
    $batch = loadActions([['Plan', 'OSI', 'A', '', '2027-05-01']], $template);
    $revision = actionPreview($batch)['revision'];
    $columns = [['field' => 'name', 'header' => 'Acción'], ['field' => 'owner_id', 'header' => 'Cuenta'], ['field' => 'due_on', 'header' => 'Plazo']];
    $this->postJson("/intercambio/empresas/$this->company/plantillas", ['name' => 'Cuentas', 'columns' => $columns])->assertInvalid('columns.1.field');
    $legacy = ['name' => 'Plan', 'owner_id' => (string) $this->position, 'due_on' => '2027-05-01'];
    DB::table('exchange_batches')->where('id', $batch)->update(['rows' => json_encode([['number' => 2, 'fields' => $legacy]])]);
    $this->get("/intercambio?batch=$batch")->assertConflict();
    DB::table('exchange_templates')->where('id', $template)->update(['columns' => json_encode($columns)]);
    $this->get('/intercambio')->assertInertia(fn (Page $p) => $p->where('archivedTemplates', true)
        ->has('templates', 0)->has('batches', 0)->missing('owners')->where('positions.0.name', 'OSI'));
    $this->get("/intercambio/empresas/$this->company/exportar/actions?template=$template")->assertConflict();
    $this->post("/intercambio/plantillas/$template/cargas", ['file' => exchangeFile([array_column($columns, 'header'), array_values($legacy)])])->assertConflict();
    $this->get("/intercambio/cargas/$batch/rechazos")->assertConflict();
    $this->post("/intercambio/cargas/$batch/aplicar", ['rows' => [2], 'changes' => [], 'revision' => $revision])->assertConflict();
    $this->assertDatabaseCount('actions', 0);
    $this->assertDatabaseCount('exchange_batches', 1);
});

it('corrige el nombre de cargo, revalida el catálogo y sustituye una asignación personal solo al confirmar', function () {
    $template = exchangeTemplate();
    DB::table('actions')->insert(['company_id' => $this->company, 'owner_id' => $this->officer->id, 'name' => 'Plan',
        'corporate_code' => 'A', 'due_on' => today()]);
    $batch = loadActions([['Plan', $this->position, 'A', '', '2027-05-01']], $template);
    $plan = actionPreview($batch);
    expect($plan['rows'][0]['error'])->toContain('nombre exacto')->and($plan['rows'][0]['before'])->not->toHaveKey('owner_id')
        ->and($plan['rows'][0]['before']['owner_position'])->toBe('');
    $this->postJson("/intercambio/cargas/$batch/aplicar", ['rows' => [2], 'changes' => ['owner_id'], 'revision' => $plan['revision']])->assertInvalid('changes.0');
    $this->post("/intercambio/cargas/$batch/corregir", ['rows' => [2], 'fields' => ['owner_position' => 'OSI'], 'revision' => $plan['revision']])->assertValid();
    $apply = ['rows' => [2], 'changes' => ['owner_position'], 'revision' => actionPreview($batch)['revision']];
    DB::table('positions')->where('id', $this->position)->update(['name' => 'CTO']);
    $this->postJson("/intercambio/cargas/$batch/aplicar", $apply)->assertInvalid('revision');
    $this->assertDatabaseHas('actions', ['owner_id' => $this->officer->id, 'owner_position_id' => null]);
    DB::table('positions')->where('id', $this->position)->update(['name' => 'OSI']);
    $this->post("/intercambio/cargas/$batch/aplicar", $apply)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('actions', ['owner_id' => null, 'owner_position_id' => $this->position]);
});

it('impide aplicar una vista previa cuando otro cargo hereda el mismo nombre', function () {
    $batch = loadActions([['Revisión del portal', 'OSI', 'REV', '', '2027-05-01']], exchangeTemplate());
    $apply = ['rows' => [2], 'changes' => [], 'revision' => actionPreview($batch)['revision']];
    $this->patch("/organizacion/catalogos/positions/$this->position", ['name' => 'Dirección de seguridad', 'revision' => 1])->assertValid();
    $this->post('/organizacion/catalogos', ['type' => 'positions', 'name' => 'OSI'])->assertValid();
    $this->postJson("/intercambio/cargas/$batch/aplicar", $apply)->assertInvalid('revision');
    $this->assertDatabaseCount('actions', 0);
});

it('revalida empresa, persona y permiso de origen tras solicitar el Excel y antes de servirlo', function () {
    $reader = User::factory()->create();
    $url = "/intercambio/empresas/$this->company/exportar/actions";
    $this->actingAs($reader)->get('/intercambio')->assertForbidden();
    foreach (['exchange', 'actions'] as $module) {
        DB::table('privilege_requests')->insert([
            'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'resource' => $module, 'action' => 'view', 'reason' => 'Control temporal',
            'status' => 'granted', 'starts_at' => now(), 'ends_at' => $module === 'actions' ? now()->addMinute() : null, 'company_id' => $this->company,
        ]);
    }
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page->where('canImport', false)
        ->where('modules', ['actions' => 'Acciones'])
        ->where('headers', ['actions' => array_values(TemplateData::FIELDS)]));
    $location = $this->get($url)->assertRedirect()->headers->get('Location');
    $this->actingAs($this->officer)->get($location)->assertForbidden();
    $this->travel(2)->minutes();
    $this->actingAs($reader)->get($location)->assertForbidden();
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page->has('modules', 0)->has('headers', 0));
    $this->assertDatabaseMissing('audit_events', ['event' => 'exchange.download']);
});

it('agrupa vínculos por identificador corporativo y no repite las filas procesadas', function () {
    $template = exchangeTemplate();
    $asset = DB::table('assets')->insertGetId(['name' => 'Red', 'company_id' => $this->company]);
    $rows = [];
    foreach (['Agua', 'Incendio'] as $threat) {
        $risk = DB::table('risks')->insertGetId(['name' => 'Continuidad', 'asset_id' => $asset, 'company_id' => $this->company, 'owner_position_id' => $this->position, 'threat' => $threat, 'vulnerability' => 'Sala']);
        $rows[] = ['Alarmas', 'OSI', 'AC-1', 'S-10', '2027-01-20', 'risk', $risk, 30];
    }
    $id = loadActions($rows, $template);
    $plan = actionPreview($id);
    expect($plan['rows'][0]['error'])->toBeNull()->and($plan['rows'][1]['key'])->toBe($plan['rows'][0]['key']);
    $data = ['rows' => [2], 'changes' => ['progress'], 'revision' => $plan['revision']];
    $this->post("/intercambio/cargas/$id/aplicar", $data)->assertSessionHasNoErrors();
    $this->post("/intercambio/cargas/$id/aplicar", $data)->assertSessionHasNoErrors();
    expect(loadActions($rows, $template))->toBe($id)
        ->and(DB::table('actions')->count())->toBe(1)
        ->and(DB::table('action_origins')->count())->toBe(2)
        ->and(DB::table('exchange_changes')->count())->toBe(1);
    $this->post("/intercambio/cargas/$id/revertir", ['reason' => 'Importación de prueba'])->assertSessionHasNoErrors();
    expect(DB::table('actions')->count())->toBe(0);
});

it('impide completar una corrección por Excel y permite reintentar la carga sin modificar su avance', function () {
    $action = exchangeAction(70);
    $batch = loadActions([
        ['Otra acción', 'OSI', 'AC-5', '', '2027-01-20', '', '', 100],
        ['Revisar control', 'OSI', 'AC-4', '', '2027-01-20', '', '', 100],
    ], exchangeTemplate());
    $url = "/intercambio/cargas/$batch/aplicar";
    $input = ['rows' => [2, 3], 'revision' => actionPreview($batch)['revision']];
    linkExchangeCorrection($action);
    $this->post($url, $input + ['changes' => ['name', 'progress']])->assertInvalid(['progress' => 'verificación independiente']);
    $this->assertDatabaseCount('actions', 1);
    $this->assertDatabaseHas('actions', ['id' => $action, 'name' => 'Ajustar control', 'progress' => 70]);
    $this->assertDatabaseCount('exchange_changes', 0);
    $this->post($url, $input + ['changes' => ['name']])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('actions', ['id' => $action, 'name' => 'Revisar control', 'progress' => 70]);
    $this->assertDatabaseHas('actions', ['name' => 'Otra acción', 'progress' => 100]);
});

it('admite el avance parcial y la reimportación de una corrección que ya fue verificada', function (int $previous, int $progress) {
    $action = exchangeAction($previous);
    linkExchangeCorrection($action);
    $batch = loadActions([['Otro nombre', 'OSI', 'AC-4', '', '2027-01-20', '', '', $progress]], exchangeTemplate());
    $this->post("/intercambio/cargas/$batch/aplicar", [
        'rows' => [2], 'changes' => ['name', 'progress'], 'revision' => actionPreview($batch)['revision'],
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('actions', ['id' => $action, 'name' => 'Otro nombre', 'progress' => $progress]);
})->with([[70, 99], [100, 100]]);

it('protege una acción cuando revertir el Excel completaría una corrección sin verificación', function () {
    $action = exchangeAction(100);
    $batch = loadActions([['Revisar control', 'OSI', 'AC-4', '', '2027-01-20', '', '', 70]], exchangeTemplate());
    $this->post("/intercambio/cargas/$batch/aplicar", [
        'rows' => [2], 'changes' => ['name', 'progress'], 'revision' => actionPreview($batch)['revision'],
    ])->assertSessionHasNoErrors();
    linkExchangeCorrection($action);
    $this->post("/intercambio/cargas/$batch/revertir", ['reason' => 'Rectificar importación'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('actions', ['id' => $action, 'name' => 'Revisar control', 'progress' => 70]);
    $this->assertDatabaseHas('exchange_changes', ['batch_id' => $batch, 'outcome' => 'protected']);
    expect(actionPreview($batch)['protected'])->toBe([$action]);
});

it('exige confirmar coincidencias débiles y permite mantener acciones separadas', function () {
    $template = exchangeTemplate();
    $rows = [['Red', 'OSI', '', 'X1', '2027-01-01'], ['Red', 'OSI', '', 'X1', '2027-01-01']];
    $id = loadActions($rows, $template);
    $plan = actionPreview($id);
    expect($plan['rows'][1]['error'])->toContain('Confirma');
    $this->post("/intercambio/cargas/$id/corregir", ['rows' => [3], 'choice' => 'row:2', 'revision' => $plan['revision']])->assertSessionHasNoErrors();
    $this->post("/intercambio/cargas/$id/aplicar", ['rows' => [2, 3], 'changes' => [], 'revision' => actionPreview($id)['revision']])->assertSessionHasNoErrors();
    expect(DB::table('actions')->count())->toBe(1);
    $id = loadActions([['Actualización', 'OSI', '', 'X1', '2027-01-02']], $template);
    $plan = actionPreview($id);
    expect($plan['rows'][0]['error'])->toContain('Confirma');
    $this->post("/intercambio/cargas/$id/corregir", ['rows' => [2], 'choice' => 'separate', 'revision' => $plan['revision']])->assertSessionHasNoErrors();
    $this->post("/intercambio/cargas/$id/aplicar", ['rows' => [2], 'changes' => [], 'revision' => actionPreview($id)['revision']])->assertSessionHasNoErrors();
    expect(DB::table('actions')->count())->toBe(2);
});

it('corrige en bloque, carga por partes y reimporta rechazos con su motivo', function () {
    $template = exchangeTemplate();
    $rows = [];
    foreach (['A', 'B', 'C'] as $code) {
        $rows[] = [$code, 'OSI', $code, '', '31/31/2027'];
    }
    $id = loadActions($rows, $template);
    $this->post("/intercambio/cargas/$id/corregir", ['rows' => [2, 3], 'fields' => ['due_on' => '2027-01-01'], 'revision' => actionPreview($id)['revision']])->assertSessionHasNoErrors();
    $plan = actionPreview($id);
    $this->post("/intercambio/cargas/$id/aplicar", ['rows' => [2, 3], 'changes' => [], 'revision' => $plan['revision']])->assertSessionHasNoErrors();
    expect(DB::table('actions')->count())->toBe(2);
    $rejected = excelRows($this->get("/intercambio/cargas/$id/rechazos")->streamedContent());
    expect($rejected)->toHaveCount(2)->and($rejected[1][8])->toContain('plazo');
    $rejected[1][4] = '2027-02-01';
    $this->post("/intercambio/plantillas/$template/cargas", ['file' => exchangeFile($rejected)])->assertSessionHasNoErrors();
    $new = DB::table('exchange_batches')->max('id');
    $this->post("/intercambio/cargas/$new/aplicar", ['rows' => [2], 'changes' => [], 'revision' => actionPreview($new)['revision']])->assertSessionHasNoErrors();
    expect(DB::table('actions')->count())->toBe(3);
});

it('elige cambios incrementales, conserva los ausentes y protege ediciones posteriores al revertir', function () {
    $template = exchangeTemplate();
    foreach (['A', 'B', 'C'] as $code) {
        DB::table('actions')->insert(['company_id' => $this->company, 'owner_position_id' => $this->position, 'corporate_code' => $code, 'name' => 'Original '.$code, 'due_on' => '2026-12-01']);
    }
    $id = loadActions([['Nuevo A', 'OSI', 'A', '', '2027-02-01'], ['Nuevo B', 'OSI', 'B', '', '2027-02-01']], $template);
    $plan = actionPreview($id);
    expect($plan['rows'][0]['before']['name'])->toBe('Original A')->and($plan['rows'][0]['fields']['name'])->toBe('Nuevo A');
    DB::table('actions')->where('corporate_code', 'A')->update(['name' => 'Editada antes']);
    $this->postJson("/intercambio/cargas/$id/aplicar", ['rows' => [2, 3], 'changes' => ['due_on'], 'revision' => $plan['revision']])->assertUnprocessable();
    $this->post("/intercambio/cargas/$id/aplicar", ['rows' => [2, 3], 'changes' => ['due_on'], 'revision' => actionPreview($id)['revision']])->assertSessionHasNoErrors();
    $a = DB::table('actions')->where('corporate_code', 'A');
    expect($a->value('name'))->toBe('Editada antes')->and($a->value('due_on'))->toBe('2027-02-01');
    DB::table('actions')->where('corporate_code', 'A')->update(['name' => 'Editada después']);
    $this->post("/intercambio/cargas/$id/revertir", ['reason' => 'Revertir cambios'])->assertSessionHasNoErrors();
    expect($a->value('name'))->toBe('Editada después')->and($a->value('due_on'))->toBe('2027-02-01')
        ->and(DB::table('actions')->where('corporate_code', 'B')->value('due_on'))->toBe('2026-12-01')
        ->and(DB::table('actions')->where('corporate_code', 'C')->value('due_on'))->toBe('2026-12-01');
    $this->assertDatabaseHas('audit_events', ['event' => 'exchange.reverted']);
});

it('importa Benchmarks según la validación de cumplimiento y rechaza fórmulas', function () {
    $asset = DB::table('assets')->insertGetId(['name' => 'Servidor', 'company_id' => $this->company]);
    $head = array_values(ExportQuery::BENCHMARKS);
    $url = "/intercambio/empresas/$this->company/benchmarks";
    foreach (['pass', 'fail', 'incorrecto', '=2+2'] as $result) {
        $file = exchangeFile([$head, [$asset, 'Linux', 'L1', '1.0', today()->toDateString(), 'CIS', $result]]);
        $response = $this->postJson($url, compact('file'));
        if (in_array($result, ['pass', 'fail'])) {
            $response->assertRedirect();
        } else {
            $response->assertUnprocessable();
        }
    }
    expect(DB::table('benchmarks')->count())->toBe(2);
});

it('muestra los encabezados en el orden del Excel de cada módulo autorizado', function () {
    $headers = [];
    foreach (array_keys(ExportQuery::MODULES) as $module) {
        $location = $this->get("/intercambio/empresas/$this->company/exportar/$module")->assertRedirect()->headers->get('Location');
        $file = $this->get($location)->assertOk()->assertDownload()->streamedContent();
        $headers[$module] = excelRows($file)[0];
        expect($headers[$module])->not->toBeEmpty();
    }
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page
        ->where('modules', ExportQuery::MODULES)
        ->where('headers', $headers));
});

it('limita los encabezados a los permisos de origen y deniega la descarga al perder el permiso de intercambio', function () {
    $reader = User::factory()->create();
    $grant = [
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'action' => 'view', 'reason' => 'Validar permisos',
        'status' => 'granted', 'starts_at' => now(), 'company_id' => $this->company,
    ];
    DB::table('privilege_requests')->insert([$grant + ['resource' => 'exchange'], $grant + ['resource' => 'control']]);
    $this->actingAs($reader)->get('/intercambio')->assertInertia(fn (Page $page) => $page
        ->has('headers', 2)->has('headers.controls')->has('headers.legal')
        ->missing('headers.benchmarks')->missing('headers.actions'));
    $this->get("/intercambio/empresas/$this->company/exportar/benchmarks")->assertForbidden();
    $this->get("/intercambio/empresas/$this->company/exportar/actions")->assertForbidden();
    $link = $this->get("/intercambio/empresas/$this->company/exportar/legal")->assertRedirect()->headers->get('Location');
    DB::table('privilege_requests')->where('resource', 'exchange')->update(['status' => 'revoked']);
    $this->get($link)->assertForbidden();
});

it('protege los cambios posteriores de vínculos y códigos de una acción durante la reversión', function () {
    $template = exchangeTemplate();
    $id = loadActions([['001', 'OSI', 'AC-52', 'cli', '2027-05-01']], $template);
    $this->post("/intercambio/cargas/$id/aplicar", ['rows' => [2], 'changes' => [], 'revision' => actionPreview($id)['revision']])->assertSessionHasNoErrors();
    DB::table('actions')->where('corporate_code', 'AC-52')->update(['name' => '1']);
    $this->post("/intercambio/cargas/$id/revertir", ['reason' => 'Corrección posterior'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('actions', ['corporate_code' => 'AC-52', 'name' => '1']);
    $this->assertDatabaseHas('exchange_changes', ['batch_id' => $id, 'outcome' => 'protected']);
});

it('omite tipos, identificadores y efectos de riesgos sin permiso incluso al reabrir una carga y descargar sus rechazos', function () {
    $actor = User::factory()->create();
    foreach (['exchange', 'actions', 'risks'] as $resource) {
        DB::table('privilege_requests')->insert(['user_id' => $actor->id, 'requested_by' => $this->officer->id,
            'resource' => $resource, 'action' => 'manage', 'reason' => 'Revisión de cartera', 'status' => 'granted',
            'starts_at' => now(), 'company_id' => $this->company]);
    }
    $asset = DB::table('assets')->insertGetId(['name' => 'Red', 'company_id' => $this->company]);
    $risk = DB::table('risks')->insertGetId(['name' => 'Riesgo interno', 'company_id' => $this->company, 'asset_id' => $asset, 'owner_position_id' => $this->position, 'threat' => 'Caída', 'vulnerability' => 'Dependencia']);
    $mapping = ['name' => 'Actividad', 'owner_position' => 'Cargo', 'corporate_code' => 'Código', 'due_on' => 'Plazo', 'origin_type' => 'Tipo', 'origin_id' => 'Origen', 'effect' => 'Efecto'];
    $columns = [];
    foreach ($mapping as $field => $header) {
        $columns[] = compact('field', 'header');
    }
    $this->actingAs($actor)->post("/intercambio/empresas/$this->company/plantillas", ['name' => 'Visibilidad', 'columns' => $columns])->assertSessionHasNoErrors();
    $template = DB::table('exchange_templates')->value('id');
    $file = exchangeFile([array_values($mapping), ['Acción A', 'OSI', 'A', '2030-01-01', 'risk', $risk, 'Información reservada'],
        ['Acción B', 'OSI', 'B', 'fecha inválida', 'risk', $risk, 'Información reservada']]);
    $this->post("/intercambio/plantillas/$template/cargas", compact('file'))->assertSessionHasNoErrors();
    $id = DB::table('exchange_batches')->value('id');
    $this->post("/intercambio/cargas/$id/aplicar", ['rows' => [2], 'revision' => actionPreview($id)['revision'], 'changes' => []])->assertSessionHasNoErrors();
    $location = $this->get("/intercambio/empresas/$this->company/exportar/actions?template=$template")->headers->get('Location');
    $visible = excelRows($this->get($location)->streamedContent());
    expect($visible[1][6])->toBe('Información reservada');
    DB::table('privilege_requests')->where('resource', 'risks')->update(['status' => 'revoked']);
    $export = excelRows($this->get($location)->streamedContent());
    $rejected = excelRows($this->get("/intercambio/cargas/$id/rechazos")->streamedContent());
    foreach ([$rejected, $export] as $book) {
        expect(array_slice($book[1], 4, 3))->toBe(['', '', '']);
    }
    foreach (actionPreview($id)['rows'] as $row) {
        expect($row['fields']['effect'])->toBe('')->and($row['fields']['origin_id'])->toBe('');
    }
    $this->actingAs($this->officer)->get("/intercambio/cargas/$id/rechazos")->assertNotFound();
});

it('requiere la misma administración de controles que el catálogo original para consultar Benchmarks', function () {
    $reader = User::factory()->create();
    foreach (['control', 'exchange', 'inventory'] as $resource) {
        DB::table('privilege_requests')->insert(['user_id' => $reader->id, 'requested_by' => $this->officer->id,
            'resource' => $resource, 'action' => 'view', 'reason' => 'Consultar controles', 'status' => 'granted',
            'starts_at' => now(), 'company_id' => $this->company]);
    }
    $this->actingAs($reader)->get("/intercambio/empresas/$this->company/exportar/benchmarks")->assertForbidden();
    DB::table('privilege_requests')->where('resource', 'control')->update(['action' => 'manage', 'company_id' => null]);
    $location = $this->get("/intercambio/empresas/$this->company/exportar/benchmarks")->assertRedirect()->headers->get('Location');
    DB::table('privilege_requests')->where('resource', 'inventory')->update(['status' => 'revoked']);
    $this->get($location)->assertForbidden();
});
