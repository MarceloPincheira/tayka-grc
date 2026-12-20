<?php

use App\Exchange\ExportQuery;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;

function exchangeFile(array $rows): UploadedFile
{
    $book = new Spreadsheet;
    $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
    ob_start();
    (new Writer($book))->setPreCalculateFormulas(false)->save('php://output');

    return UploadedFile::fake()->createWithContent('acciones.xlsx', (string) ob_get_clean());
}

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
    $mapping = ['name' => 'Actividad', 'owner_id' => 'Titular', 'corporate_code' => 'ID grupo', 'local_code' => 'Código local', 'due_on' => 'Fecha', 'origin_type' => 'Tipo', 'origin_id' => 'Registro', 'progress' => 'Avance'];
    $columns = [];
    foreach ($mapping as $field => $header) {
        $columns[] = compact('field', 'header');
    }
    test()->post('/intercambio/empresas/'.test()->company.'/plantillas', ['columns' => $columns, 'name' => 'Matriz CL'])->assertSessionHasNoErrors();

    return DB::table('exchange_templates')->value('id');
}

function loadActions(array $rows, int $template): int
{
    $file = exchangeFile([['Actividad', 'Titular', 'ID grupo', 'Código local', 'Fecha', 'Tipo', 'Registro', 'Avance'], ...$rows]);
    test()->post("/intercambio/plantillas/$template/cargas", compact('file'))->assertSessionHasNoErrors();

    return DB::table('exchange_batches')->max('id');
}

function actionPreview(int $id): array
{
    return test()->get('/intercambio?batch='.$id)->assertOk()->viewData('page')['props']['preview'];
}

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Chile', 'country' => 'CL']);
});

it('exporta columnas en el orden elegido, excluye otras filiales y escribe texto sin fórmulas', function () {
    $template = exchangeTemplate();
    $other = DB::table('companies')->insertGetId(['name' => 'Perú', 'country' => 'PE']);
    foreach ([$this->company, $other] as $company) {
        DB::table('actions')->insert(['name' => '=1+1', 'company_id' => $company, 'owner_id' => $this->officer->id, 'due_on' => today()]);
    }
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page->has('companies', 2)->where('canImport', true));
    $download = $this->get("/intercambio/empresas/$this->company/exportar/actions?template=$template")->assertRedirect();
    $content = $this->get($download->headers->get('Location'))->assertOk()->streamedContent();
    $rows = excelRows($content);
    expect($rows)->toHaveCount(2)->and($rows[0])->toBe(['Actividad', 'Titular', 'ID grupo', 'Código local', 'Fecha', 'Tipo', 'Registro', 'Avance'])
        ->and($rows[1][0])->toBe('=1+1');
    $this->get("/intercambio/empresas/$other/exportar/actions?template=$template")->assertNotFound();
    $this->assertDatabaseHas('audit_events', ['event' => 'exchange.download']);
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
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page->where('canImport', false));
    $location = $this->get($url)->assertRedirect()->headers->get('Location');
    $this->actingAs($this->officer)->get($location)->assertForbidden();
    $this->travel(2)->minutes();
    $this->actingAs($reader)->get($location)->assertForbidden();
    $this->assertDatabaseMissing('audit_events', ['event' => 'exchange.download']);
});

it('agrupa vínculos por identificador corporativo y no repite las filas procesadas', function () {
    $template = exchangeTemplate();
    $asset = DB::table('assets')->insertGetId(['name' => 'Red', 'company_id' => $this->company]);
    $rows = [];
    foreach (['Agua', 'Incendio'] as $threat) {
        $risk = DB::table('risks')->insertGetId(['name' => 'Continuidad', 'asset_id' => $asset, 'company_id' => $this->company, 'owner_id' => $this->officer->id, 'threat' => $threat, 'vulnerability' => 'Sala']);
        $rows[] = ['Alarmas', $this->officer->id, 'AC-1', 'S-10', '2027-01-20', 'risk', $risk, 30];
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

it('exige confirmar coincidencias débiles y permite mantener acciones separadas', function () {
    $template = exchangeTemplate();
    $rows = [['Red', $this->officer->id, '', 'X1', '2027-01-01'], ['Red', $this->officer->id, '', 'X1', '2027-01-01']];
    $id = loadActions($rows, $template);
    $plan = actionPreview($id);
    expect($plan['rows'][1]['error'])->toContain('Confirma');
    $this->post("/intercambio/cargas/$id/corregir", ['rows' => [3], 'choice' => 'row:2', 'revision' => $plan['revision']])->assertSessionHasNoErrors();
    $this->post("/intercambio/cargas/$id/aplicar", ['rows' => [2, 3], 'changes' => [], 'revision' => actionPreview($id)['revision']])->assertSessionHasNoErrors();
    expect(DB::table('actions')->count())->toBe(1);
    $id = loadActions([['Actualización', $this->officer->id, '', 'X1', '2027-01-02']], $template);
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
        $rows[] = [$code, $this->officer->id, $code, '', '31/31/2027'];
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
        DB::table('actions')->insert(['company_id' => $this->company, 'owner_id' => $this->officer->id, 'corporate_code' => $code, 'name' => 'Original '.$code, 'due_on' => '2026-12-01']);
    }
    $id = loadActions([['Nuevo A', $this->officer->id, 'A', '', '2027-02-01'], ['Nuevo B', $this->officer->id, 'B', '', '2027-02-01']], $template);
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

it('ofrece libros descargables para cada módulo autorizado y deniega al perder el permiso de intercambio', function () {
    foreach (array_keys(ExportQuery::MODULES) as $module) {
        $location = $this->get("/intercambio/empresas/$this->company/exportar/$module")->assertRedirect()->headers->get('Location');
        $file = $this->get($location)->assertOk()->assertDownload()->streamedContent();
        expect(excelRows($file)[0])->not->toBeEmpty();
    }
    $reader = User::factory()->create();
    $grant = [
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'action' => 'view', 'reason' => 'Validar permisos',
        'status' => 'granted', 'starts_at' => now(), 'company_id' => $this->company,
    ];
    DB::table('privilege_requests')->insert([$grant + ['resource' => 'exchange'], $grant + ['resource' => 'control']]);
    $this->actingAs($reader)->get("/intercambio/empresas/$this->company/exportar/benchmarks")->assertForbidden();
    $this->get("/intercambio/empresas/$this->company/exportar/actions")->assertForbidden();
    $link = $this->get("/intercambio/empresas/$this->company/exportar/legal")->assertRedirect()->headers->get('Location');
    DB::table('privilege_requests')->where('resource', 'exchange')->update(['status' => 'revoked']);
    $this->get($link)->assertForbidden();
});

it('protege los cambios posteriores de vínculos y códigos de una acción durante la reversión', function () {
    $template = exchangeTemplate();
    $id = loadActions([['001', $this->officer->id, 'AC-52', 'cli', '2027-05-01']], $template);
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
    $risk = DB::table('risks')->insertGetId(['name' => 'Riesgo interno', 'company_id' => $this->company, 'asset_id' => $asset, 'owner_id' => $actor->id, 'threat' => 'Caída', 'vulnerability' => 'Dependencia']);
    $mapping = ['name' => 'Actividad', 'owner_id' => 'Cuenta', 'corporate_code' => 'Código', 'due_on' => 'Plazo', 'origin_type' => 'Tipo', 'origin_id' => 'Origen', 'effect' => 'Efecto'];
    $columns = [];
    foreach ($mapping as $field => $header) {
        $columns[] = compact('field', 'header');
    }
    $this->actingAs($actor)->post("/intercambio/empresas/$this->company/plantillas", ['name' => 'Visibilidad', 'columns' => $columns])->assertSessionHasNoErrors();
    $template = DB::table('exchange_templates')->value('id');
    $file = exchangeFile([array_values($mapping), ['Acción A', $actor->id, 'A', '2030-01-01', 'risk', $risk, 'Información reservada'],
        ['Acción B', $actor->id, 'B', 'fecha inválida', 'risk', $risk, 'Información reservada']]);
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
