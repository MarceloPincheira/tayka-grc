<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    Storage::set('private', Storage::fake('intake-'.getmypid()));
    foreach (['intake_sources', 'intake_batches', 'intake_templates'] as $table) {
        DB::statement('alter sequence '.$table.'_id_seq restart with 1');
    }
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad sintética', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Responsable de prueba']);
});

/** @param array<string, list<list<string|int|null>>> $sheets */
function intakeBook(array $sheets): UploadedFile
{
    $book = new Spreadsheet;
    foreach ($sheets as $name => $rows) {
        ($name === array_key_first($sheets) ? $book->getActiveSheet() : $book->createSheet())->setTitle($name)->fromArray($rows);
    }
    $writer = new Xlsx($book);
    $writer->setPreCalculateFormulas(false);
    $stream = fopen('php://memory', 'w+');
    $writer->save($stream);
    rewind($stream);

    return UploadedFile::fake()->createWithContent('fuente.xlsx', stream_get_contents($stream));
}

it('rechaza ZIP con ruta insegura sin dejar archivos disponibles', function () {
    $path = tempnam(sys_get_temp_dir(), 'zip');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('bueno.txt', 'texto');
    $zip->addFromString('../afuera.txt', 'texto');
    $zip->close();
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [UploadedFile::fake()->createWithContent('lote.zip', file_get_contents($path))]])->assertSessionHasErrors('files');
    unlink($path);
    $this->assertDatabaseCount('intake_sources', 0);
    expect(Storage::disk('private')->allFiles())->toBe([]);
});

it('conserva homónimos, copia, versión y revisiones discordantes e impide recuperar un original sin acceso', function () {
    $doc = "Código: P-01\nVersión: 1\nFecha: 2026-01-01\n| 1 | 2026-02-02 | Cargo A |\n| 2 | 2026-03-03 | Cargo B |";
    $files = array_map(fn ($v) => UploadedFile::fake()->createWithContent('acta.txt', $v), [$doc, $doc, str_replace('Versión: 1', 'Versión: 2', $doc)]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => $files, 'paths' => ['uno/acta.txt', 'dos/acta.txt', 'tres/acta.txt']])->assertRedirect('/incorporacion/1');
    $sources = $this->get('/incorporacion/1')->assertOk()->inertiaProps('sources');
    expect($sources)->toHaveCount(3)->and($sources[0]['duplicate'])->toBeTrue()->and($sources[0]['code'])->toBe('P-01')->and($sources[2]['version'])->toBe('2')->and($sources[1]['path'])->toBe('dos/acta.txt')->and($sources[0]['pages'][0]['dates'])->toHaveCount(3);
    $this->get('/incorporacion/fuentes/1')->assertDownload('acta.txt');
    $this->officer->removeRole('oficial');
    $this->get('/incorporacion/1')->assertForbidden();
    $this->get('/incorporacion/fuentes/1')->assertForbidden();
});

it('respeta rangos, plantillas y fórmulas, confirma parcialmente y protege una edición posterior al revertir', function () {
    $book = intakeBook(['Primera' => [['extra'], ['Nombre', 'Cargo', 'Ignorar'], ['Proceso A', $this->position, 'oculto'], ['=1+2', $this->position], ['Proceso B', $this->position]], 'Segunda' => [['Otro'], ['Persona']]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect('/incorporacion/1');
    $ranges = [['sheet' => 'Primera', 'range' => 'A2:B5', 'header' => 2, 'module' => 'processes', 'columns' => ['A' => 'name', 'B' => 'owner_position_id']], ['sheet' => 'Segunda', 'range' => 'A1:A2', 'header' => 1, 'module' => 'positions', 'columns' => ['A' => 'name']]];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => $ranges, 'template_name' => 'Importación de prueba'])->assertSessionHasNoErrors()->assertRedirect();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['rows'])->toHaveCount(4)->and($plan['rows'][0]['origin']['name']['cell'])->toBe('A3')->and($plan['rows'][1]['error'])->not->toBeNull()->and($plan['rows'][3]['fields']['name'])->toBe('Persona');
    $this->assertDatabaseCount('processes', 0);
    $apply = ['revision' => $plan['revision'], 'rows' => [0, 2]];
    $this->post('/incorporacion/1/aplicar', $apply)->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseCount('processes', 2);
    $this->post('/incorporacion/1/aplicar', $apply)->assertStatus(409);
    DB::table('processes')->where('name', 'Proceso A')->update(['name' => 'Edición humana']);
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    $this->post('/incorporacion/1/revertir', ['revision' => $plan['revision'], 'rows' => [0, 2]])->assertRedirect();
    $this->assertDatabaseCount('processes', 1);
    $this->assertDatabaseHas('processes', ['name' => 'Edición humana']);
    $second = intakeBook(['Primera' => [['extra'], ['Cambio', 'Cargo'], ['Otra fila', 1]], 'Segunda' => [['Otro'], ['Texto']]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$second]])->assertRedirect();
    $this->post('/incorporacion/2/mapear', ['source' => 2, 'template' => 1])->assertSessionHasErrors('ranges');
});

it('marca en la vista previa los cargos iguales de un activo nuevo y de un proceso con custodio anterior', function () {
    $custodian = DB::table('positions')->insertGetId(['name' => 'Custodia de prueba']);
    $process = DB::table('processes')->insertGetId(['name' => 'Proceso existente', 'company_id' => $this->company,
        'owner_position_id' => $this->position, 'custodian_position_id' => $custodian]);
    $assets = ['name', 'kind', 'sensitivity', 'criticality', 'owner_position_id', 'custodian_position_id'];
    $processes = ['target_id', 'name', 'owner_position_id'];
    $book = intakeBook([
        'Activos' => [$assets, ['Activo nuevo', 'Sistema', 'Confidencial', 'Alta', $this->position, $this->position]],
        'Procesos' => [$processes, [$process, 'Cambio de propietario', $custodian]],
    ]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [
        ['module' => 'assets', 'sheet' => 'Activos', 'header' => 1, 'range' => 'A1:F2', 'columns' => array_combine(range('A', 'F'), $assets)],
        ['module' => 'processes', 'sheet' => 'Procesos', 'header' => 1, 'range' => 'A1:C2', 'columns' => array_combine(range('A', 'C'), $processes)],
    ]])->assertValid()->assertRedirect();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['rows'])->toHaveCount(2);
    foreach ($plan['rows'] as $index => $row) {
        expect($row['state'])->toBe('pending')->and($row['error'])->toContain('cargos distintos');
        $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [$index]])->assertStatus(409);
    }
    $this->assertDatabaseCount('assets', 0);
    $this->assertDatabaseHas('processes', ['id' => $process, 'owner_position_id' => $this->position, 'name' => 'Proceso existente']);
});

it('detecta en la incorporación una I específica principal o adicional sin aplicar los otros cambios', function () {
    $informed = DB::table('positions')->insertGetId(['name' => 'Información de prueba']);
    $other = DB::table('positions')->insertGetId(['name' => 'Difusión de prueba']);
    $base = ['company_id' => $this->company, 'owner_position_id' => $this->position, 'informed_position_id' => $informed];
    $asset = DB::table('assets')->insertGetId(['name' => 'Activo de prueba'] + $base);
    $process = DB::table('processes')->insertGetId(['name' => 'Proceso de prueba'] + $base);
    DB::table('raci_position_links')->insert(['asset_id' => $asset, 'role' => 'I', 'position_id' => $other]);
    $assets = ['target_id', 'name', 'kind', 'sensitivity', 'criticality', 'owner_position_id', 'custodian_position_id'];
    $processes = ['target_id', 'name', 'owner_position_id'];
    $book = intakeBook([
        'Activos' => [$assets, [$asset, 'Cambio de activo', 'Sistema', 'Confidencial', 'Alta', $this->position, $other]],
        'Procesos' => [$processes, [$process, 'Cambio de proceso', $informed]],
    ]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [
        ['module' => 'assets', 'sheet' => 'Activos', 'header' => 1, 'range' => 'A1:G2', 'columns' => array_combine(range('A', 'G'), $assets)],
        ['module' => 'processes', 'sheet' => 'Procesos', 'header' => 1, 'range' => 'A1:C2', 'columns' => array_combine(range('A', 'C'), $processes)],
    ]])->assertValid()->assertRedirect();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['rows'])->toHaveCount(2);
    foreach ($plan['rows'] as $index => $row) {
        expect($row['state'])->toBe('pending')->and($row['error'])->toContain('matriz RACI');
        $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [$index]])->assertStatus(409);
    }
    $this->assertDatabaseCount('intake_effects', 0)
        ->assertDatabaseHas('assets', ['id' => $asset, 'name' => 'Activo de prueba', 'custodian_position_id' => null] + $base)
        ->assertDatabaseHas('processes', ['id' => $process, 'name' => 'Proceso de prueba'] + $base);
});

it('impide que la reversión de la incorporación vuelva a solapar propietario e I específica', function () {
    $owner = DB::table('positions')->insertGetId(['name' => 'Nueva propiedad']);
    $process = DB::table('processes')->insertGetId(['name' => 'Proceso de prueba', 'company_id' => $this->company,
        'owner_position_id' => $this->position, 'informed_position_id' => $this->position]);
    $fields = ['target_id', 'name', 'owner_position_id'];
    $book = intakeBook(['Datos' => [$fields, [$process, 'Proceso de prueba', $owner]]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [
        ['module' => 'processes', 'sheet' => 'Datos', 'header' => 1, 'range' => 'A1:C2', 'columns' => array_combine(range('A', 'C'), $fields)],
    ]])->assertValid()->assertRedirect();
    $plan = fn () => $this->get('/incorporacion/1')->inertiaProps('plan');
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan()['revision'], 'rows' => [0]])->assertValid()->assertRedirect();
    $this->post('/incorporacion/1/revertir', ['revision' => $plan()['revision'], 'rows' => [0]])->assertValid()->assertRedirect();
    $row = $plan()['rows'][0];
    expect($row['state'])->toBe('conflict')->and($row['error'])->toContain('matriz RACI');
    $this->assertDatabaseHas('processes', ['id' => $process, 'owner_position_id' => $owner, 'informed_position_id' => $this->position]);
});

it('intercambia ambos cargos de un activo en una sola actualización sin coincidencias transitorias', function () {
    $custodian = DB::table('positions')->insertGetId(['name' => 'Custodia de prueba']);
    $entry = ['name' => 'Equipo de ensayo', 'kind' => 'Sistema', 'sensitivity' => 'Confidencial', 'criticality' => 'Alta'];
    $initial = ['owner_position_id' => $this->position, 'custodian_position_id' => $custodian];
    $asset = DB::table('assets')->insertGetId($entry + $initial + ['company_id' => $this->company]);
    $assignment = ['owner_position_id' => $custodian, 'custodian_position_id' => $this->position];
    $data = ['target_id' => $asset] + $entry + $assignment;
    $book = intakeBook(['Datos' => [array_keys($data), array_values($data)]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [
        ['module' => 'assets', 'sheet' => 'Datos', 'header' => 1, 'range' => 'A1:G2', 'columns' => array_combine(range('A', 'G'), array_keys($data))],
    ]])->assertValid()->assertRedirect();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['rows'][0]['state'])->toBe('update');
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [0]])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('assets', ['id' => $asset] + $assignment);
    $this->assertDatabaseCount('intake_effects', 1);
    $events = DB::table('audit_events')->where(['event' => 'inventory.reassigned', 'object_type' => 'assets', 'object_id' => (string) $asset])
        ->pluck('changes')->map(fn ($changes) => json_decode($changes, true))->keyBy('field');
    foreach ($assignment as $field => $next) {
        expect($events[$field])->toMatchArray(['previous_id' => $initial[$field], 'new_id' => $next]);
    }
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    $this->post('/incorporacion/1/revertir', ['revision' => $plan['revision'], 'rows' => [0]])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('assets', ['id' => $asset] + $initial);
});

it('permite corregir una coincidencia anterior pero no restaurarla al revertir el lote', function () {
    $owner = DB::table('positions')->insertGetId(['name' => 'Propiedad de prueba']);
    $process = DB::table('processes')->insertGetId(['name' => 'Proceso anterior', 'company_id' => $this->company,
        'owner_position_id' => $this->position, 'custodian_position_id' => $this->position]);
    $fields = ['target_id', 'name', 'owner_position_id'];
    $book = intakeBook(['Datos' => [$fields, [$process, 'Proceso anterior', $owner]]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [
        ['module' => 'processes', 'sheet' => 'Datos', 'header' => 1, 'range' => 'A1:C2', 'columns' => array_combine(range('A', 'C'), $fields)],
    ]])->assertValid()->assertRedirect();
    $plan = fn () => $this->get('/incorporacion/1')->inertiaProps('plan');
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan()['revision'], 'rows' => [0]])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('processes', ['id' => $process, 'owner_position_id' => $owner]);
    $this->post('/incorporacion/1/revertir', ['revision' => $plan()['revision'], 'rows' => [0]])->assertValid()->assertRedirect();
    $row = $plan()['rows'][0];
    expect($row['state'])->toBe('conflict')->and($row['error'])->toContain('cargos distintos');
    $this->assertDatabaseHas('processes', ['id' => $process, 'owner_position_id' => $owner, 'custodian_position_id' => $this->position]);
});

it('distingue la importación de controles del mantenimiento manual y revalida al aplicar', function () {
    $operator = User::factory()->create();
    $grant = fn (string $code) => DB::table('privilege_requests')->insertGetId([
        'user_id' => $operator->id, 'requested_by' => $this->officer->id, 'resource' => 'permission',
        'action' => 'grant', 'scope_kind' => 'G', 'permission_code' => $code,
        'status' => 'granted', 'reason' => 'Ensayo de importación', 'starts_at' => now(),
    ]);
    foreach (['intake.view', 'intake.upload', 'intake.review', 'intake.apply', 'frameworks.view'] as $code) {
        $grant($code);
    }
    $manual = $grant('frameworks.catalog');
    $control = ['code' => 'A-2', 'name' => 'Medida sintética', 'framework' => 'annex', 'edition' => '2026'];
    $book = intakeBook(['Hoja' => [array_keys($control), array_values($control)]]);
    $mapping = ['source' => 1, 'ranges' => [['module' => 'controls', 'sheet' => 'Hoja', 'header' => 1,
        'columns' => array_combine(range('A', 'D'), array_keys($control)), 'range' => 'A1:D2']]];
    $this->actingAs($operator)->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', $mapping)->assertForbidden();
    DB::table('privilege_requests')->where('id', $manual)->update(['status' => 'revoked']);
    $import = $grant('frameworks.import');
    $this->post('/controles', $control + ['import' => true])->assertForbidden();
    $this->post('/incorporacion/1/mapear', $mapping)->assertValid()->assertRedirect();
    $plan = $this->get('/incorporacion/1')->assertOk()->inertiaProps('plan');
    $apply = ['revision' => $plan['revision'], 'rows' => [0]];
    DB::table('privilege_requests')->where('id', $import)->update(['status' => 'revoked']);
    $this->post('/incorporacion/1/aplicar', $apply)->assertStatus(409);
    $this->assertDatabaseCount('controls', 0);
    $grant('frameworks.import');
    $this->post('/incorporacion/1/aplicar', $apply)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('controls', ['code' => 'A-2', 'name' => 'Medida sintética']);
});

it('permite revisar, importar y revertir normas sin control en la empresa del lote', function () {
    $columns = array_combine(range('A', 'G'), ['regulation', 'article', 'duty', 'owner_position_id', 'valid_from', 'valid_until', 'status']);
    $book = intakeBook(['Normas' => [
        array_values($columns),
        ['Norma de ejemplo', 'Art. 1', 'Revisar', $this->position, '2026-01-01', '2026-12-31', 'pending'],
    ]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect('/incorporacion/1');
    $range = ['sheet' => 'Normas', 'range' => 'A1:G2', 'header' => 1, 'module' => 'legal_obligations', 'columns' => $columns];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [$range]])->assertValid();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['rows'][0]['error'])->toBeNull();
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [0]])->assertValid()->assertRedirect();
    $this->assertDatabaseHas('legal_obligations', ['company_id' => $this->company, 'decision_id' => null, 'regulation' => 'Norma de ejemplo']);
    $revision = $this->get('/incorporacion/1')->inertiaProps('plan.revision');
    $this->post('/incorporacion/1/revertir', ['revision' => $revision, 'rows' => [0]])->assertValid()->assertRedirect();
    $this->assertDatabaseCount('legal_obligations', 0);
});

it('registra ocho destinos con cargo y referencias autorizadas, conserva procedencia y reconoce una recarga', function () {
    $custodian = DB::table('positions')->insertGetId(['name' => 'Custodia de prueba']);
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Activo de origen']);
    $control = DB::table('controls')->insertGetId(['code' => 'A-1', 'name' => 'Medida de ensayo']);
    $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => 'annex', 'edition' => '2025']);
    $scope = DB::table('control_scopes')->insertGetId(['company_id' => $this->company, 'service' => 'Operación', 'period_from' => '2026-01-01', 'period_until' => '2026-12-31', 'processes' => 'A', 'stakeholders' => 'B', 'needs' => 'C']);
    $decision = DB::table('control_decisions')->insertGetId(['scope_id' => $scope, 'control_id' => $control, 'edition_id' => $edition, 'applicable' => true, 'justification' => 'Prueba', 'created_at' => now(), 'author_id' => $this->officer->id]);
    $data = [
        'assets' => ['name' => 'Activo A', 'kind' => 'Sistema', 'sensitivity' => 'Confidencial', 'criticality' => 'Alta', 'owner_position_id' => $this->position, 'custodian_position_id' => $custodian],
        'suppliers' => ['name' => 'Proveedor de prueba'],
        'clients' => ['name' => 'Entidad simulada'],
        'controls' => ['code' => 'A-2', 'name' => 'Nueva medida', 'framework' => 'annex', 'edition' => '2026'],
        'risks' => ['name' => 'Pérdida', 'owner_position_id' => $this->position, 'threat' => 'Evento', 'vulnerability' => 'Brecha', 'asset_id' => $asset, 'method' => 'simple', 'controls' => (string) $control],
        'legal_obligations' => ['decision_id' => $decision, 'regulation' => 'Norma de prueba', 'article' => 'Artículo A', 'duty' => 'Revisar', 'owner_position_id' => $this->position, 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31', 'status' => 'pending'],
        'processes' => ['name' => 'Proceso A', 'owner_position_id' => $this->position],
        'positions' => ['name' => 'Encargado de ensayo'],
    ];
    $sheets = $ranges = [];
    foreach ($data as $module => $fields) {
        $columns = array_combine(range('A', chr(64 + count($fields))), array_keys($fields));
        $sheets[$module] = [array_keys($fields), array_values($fields)];
        $ranges[] = ['module' => $module, 'sheet' => $module, 'header' => 1, 'columns' => $columns, 'range' => 'A1:'.array_key_last($columns).'2'];
    }
    foreach ([1, 2] as $id) {
        $this->post('/incorporacion', ['company' => $this->company, 'files' => [intakeBook($sheets)]])->assertRedirect();
        $this->post("/incorporacion/$id/mapear", ['source' => $id, 'ranges' => $ranges])->assertSessionHasNoErrors();
        $plan = $this->get("/incorporacion/$id")->inertiaProps('plan');
        if ($id === 1) {
            expect(array_filter(array_column($plan['rows'], 'error')))->toBe([]);
            $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => range(0, 7)])->assertSessionHasNoErrors()->assertRedirect();
            foreach ($data as $module => $fields) {
                $this->assertDatabaseHas($module, [array_key_first($fields) => reset($fields)]);
            }
            $this->assertDatabaseHas('risk_controls', ['control_id' => $control]);
        } else {
            expect(array_unique(array_column($plan['rows'], 'state')))->toBe(['omitted']);
        }
    }
});

it('distingue OCR local y texto nativo por página y señala la ilegible', function () {
    $image = imagecreatetruecolor(620, 120);
    imagefill($image, 0, 0, 0xFFFFFF);
    imagettftext($image, 40, 0, 30, 80, 0, base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf'), 'REVISION 2026');
    ob_start();
    imagepng($image);
    $scan = base64_encode(ob_get_clean());
    $pdf = new Dompdf\Dompdf;
    $pdf->loadHtml('<p>ACTA</p><div style="page-break-before:always"><img src="data:image/png;base64,'.$scan.'"></div><div style="page-break-before:always">&nbsp;</div>');
    $pdf->render();
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [UploadedFile::fake()->createWithContent('mixto.pdf', $pdf->output())]])->assertRedirect();
    $pages = $this->get('/incorporacion/'.DB::table('intake_batches')->value('id'))->inertiaProps('sources.0.pages');
    expect($pages[0]['method'])->toBe('native')->and($pages[1]['method'])->toBe('ocr')->and($pages[2]['method'])->toBe('partial');
});

it('concilia una identidad corporativa, conserva una corrección con fuente documental y revierte solo cambios sin dependencias', function () {
    $book = intakeBook(['Datos' => [['Nombre', 'Cargo', 'Código'], ['Texto inicial', $this->position, 'P1'], ['Texto corregido', $this->position, 'P1'], ['Independiente', $this->position, 'P2']]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book, UploadedFile::fake()->createWithContent('carta.txt', "Texto corregido\nFirma de prueba")]])->assertRedirect();
    $range = ['sheet' => 'Datos', 'range' => 'A1:C4', 'header' => 1, 'module' => 'processes', 'columns' => ['A' => 'name', 'B' => 'owner_position_id', 'C' => 'corporate_code']];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [$range]])->assertSessionHasNoErrors();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['totals']['pending'])->toBe(2);
    $this->post('/incorporacion/1/corregir', ['revision' => $plan['revision'], 'row' => 0, 'field' => 'name', 'value' => 'Texto corregido', 'reason' => 'Consta en carta', 'source' => 2, 'page' => 1, 'fragment' => 'Texto corregido'])->assertSessionHasNoErrors()->assertRedirect();
    $new = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($new['rows'][0]['origin']['name']['support'][0]['source'])->toBe(2)->and($new['rows'][1]['state'])->toBe('omitted');
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [2]])->assertStatus(409);
    $this->post('/incorporacion/1/aplicar', ['revision' => $new['revision'], 'rows' => [0, 2]])->assertRedirect();
    $id = DB::table('processes')->where('name', 'Texto corregido')->value('id');
    DB::table('dependencies')->insert(['source' => 'processes:'.$id, 'target' => 'services:1', 'reason' => 'Relación posterior']);
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    $this->post('/incorporacion/1/revertir', ['revision' => $plan['revision'], 'rows' => [0, 2]])->assertRedirect();
    $this->assertDatabaseHas('processes', ['id' => $id]);
    $this->assertDatabaseCount('processes', 1);
    $this->assertDatabaseHas('audit_events', ['event' => 'intake.undo', 'result' => 'conflict']);
});

it('reconoce una actualización corporativa sin sobrescribir cambios posteriores, exige nueva revisión y conserva la procedencia', function () {
    $range = ['sheet' => 'Datos', 'range' => 'A1:C2', 'header' => 1, 'module' => 'processes', 'columns' => ['A' => 'name', 'B' => 'owner_position_id', 'C' => 'corporate_code']];
    foreach (['Original', 'Corregido'] as $idx => $name) {
        $n = $idx + 1;
        $this->post('/incorporacion', ['company' => $this->company, 'files' => [intakeBook(['Datos' => [['Nombre', 'Cargo', 'Código'], [$name, $this->position, 'P1']]])]])->assertRedirect();
        $this->post("/incorporacion/$n/mapear", ['source' => $n, 'ranges' => [$range]])->assertSessionHasNoErrors();
        $plan = $this->get("/incorporacion/$n")->inertiaProps('plan');
        if ($idx === 1) {
            expect($plan['rows'][0]['state'])->toBe('update')->and($plan['rows'][0]['before']['name'])->toBe('Original');
            DB::table('processes')->update(['name' => 'Cambio posterior']);
            $this->post("/incorporacion/$n/aplicar", ['revision' => $plan['revision'], 'rows' => [0]])->assertStatus(409);
            $plan = $this->get("/incorporacion/$n")->inertiaProps('plan');
        }
        $this->post("/incorporacion/$n/aplicar", ['revision' => $plan['revision'], 'rows' => [0]])->assertSessionHasNoErrors()->assertRedirect();
    }
    $this->assertDatabaseCount('processes', 1);
    $this->assertDatabaseHas('processes', ['name' => 'Corregido']);
    $plan = $this->get('/incorporacion/2')->inertiaProps('plan');
    expect($plan['rows'][0]['before']['name'])->toBe('Cambio posterior');
    $this->post('/incorporacion/2/revertir', ['revision' => $plan['revision'], 'rows' => [0]])->assertRedirect();
    $this->assertDatabaseHas('processes', ['name' => 'Cambio posterior']);
});

it('bloquea plantillas de otra empresa y celdas con enlaces activos sin ejecutar su contenido', function () {
    $second = DB::table('companies')->insertGetId(['name' => 'Empresa secundaria', 'country' => 'CL']);
    $file = intakeBook(['Hoja' => [['Título'], ['Ejemplo']]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$file]])->assertRedirect();
    $range = ['module' => 'positions', 'sheet' => 'Hoja', 'range' => 'A1:A2', 'header' => 1, 'columns' => ['A' => 'name']];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [$range], 'template_name' => 'Solo local'])->assertSessionHasNoErrors();
    $this->post('/incorporacion', ['company' => $second, 'files' => [intakeBook(['Hoja' => [['Título'], ['Otorgar']]])]])->assertRedirect();
    $this->post('/incorporacion/2/mapear', ['source' => 2, 'template' => 1])->assertNotFound();
    $this->post('/incorporacion/2/mapear', ['source' => 2, 'ranges' => [array_replace($range, ['columns' => ['A' => 'name', 'B' => 'name']])]])->assertSessionHasErrors('ranges');
});

it('detecta incompatibilidad entre fecha de cabecera y revisión, conserva el motivo y separa otras versiones', function () {
    $doc = "Código: PR-7\nVersión: 1\nFecha: 2026-01-01\n| Revisión | Fecha | Responsable |\n| 1 | 2026-01-12 | Encargado de ensayo |\n| 2 | 2026-02-28 | Segundo cargo |";
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [UploadedFile::fake()->createWithContent('tabla.txt', $doc)]])->assertRedirect();
    $source = $this->get('/incorporacion/1')->inertiaProps('sources.0');
    expect($source['conflicts'][0]['dates'])->toBe(['2026-01-01', '2026-01-12'])->and($source['pages'][0]['revisions'][1]['owner'])->toBe('Encargado de ensayo');
    $this->post('/incorporacion/1/fechas', ['source' => $source['id'], 'sha256' => $source['sha256'], 'choice' => '2026-01-12', 'reason' => 'La tabla incluye la última corrección.'])->assertRedirect();
    $this->get('/incorporacion/1')->assertSee('La tabla incluye');
    $this->assertDatabaseCount('document_versions', 0);
});

it('bloquea una corrección si se altera el documento que la respalda antes de la confirmación', function () {
    $book = intakeBook(['Datos' => [['Nombre', 'Cargo'], ['Proceso', $this->position]]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book, UploadedFile::fake()->createWithContent('nota.txt', 'Revisión de ensayo')]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [['sheet' => 'Datos', 'range' => 'A1:B2', 'header' => 1, 'module' => 'processes', 'columns' => ['A' => 'name', 'B' => 'owner_position_id']]]])->assertSessionHasNoErrors();
    $revision = $this->get('/incorporacion/1')->inertiaProps('plan.revision');
    $this->post('/incorporacion/1/corregir', ['revision' => $revision, 'row' => 0, 'field' => 'name', 'value' => 'Revisión de ensayo', 'source' => 2, 'page' => 1, 'fragment' => 'Revisión de ensayo', 'reason' => 'Cotejado'])->assertRedirect();
    $revision = $this->get('/incorporacion/1')->inertiaProps('plan.revision');
    Storage::disk('private')->put(DB::table('intake_sources')->where('id', 2)->value('object_key'), 'alterado');
    $this->post('/incorporacion/1/aplicar', ['revision' => $revision, 'rows' => [0]])->assertStatus(409);
    $this->assertDatabaseCount('processes', 0);
});

it('exige conciliar coincidencias débiles dentro del lote antes de enviar al catálogo', function () {
    $other = DB::table('positions')->insertGetId(['name' => 'Otro cargo']);
    $book = intakeBook(['Datos' => [
        ['Nombre', 'Cargo'], ['Actividad de prueba', $this->position], ['Actividad de prueba', $other],
    ]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $range = ['sheet' => 'Datos', 'range' => 'A1:B3', 'header' => 1, 'module' => 'processes', 'columns' => ['A' => 'name', 'B' => 'owner_position_id']];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [$range]])->assertSessionHasNoErrors();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['totals'])->toBe(['pending' => 2]);
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [0]])->assertStatus(409);
    $this->post('/incorporacion/1/corregir', [
        'revision' => $plan['revision'], 'row' => 1, 'field' => 'name', 'value' => 'Actividad separada',
        'reason' => 'El segundo registro corresponde a un proceso distinto.',
    ])->assertRedirect();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['totals'])->toBe(['create' => 2]);
});

it('exige editar el riesgo existente al vincular controles por incorporación y al revertir', function () {
    $operator = User::factory()->create();
    $grant = fn (string $code) => DB::table('privilege_requests')->insertGetId([
        'user_id' => $operator->id, 'requested_by' => $this->officer->id, 'resource' => 'permission',
        'action' => 'grant', 'scope_kind' => 'E', 'company_id' => $this->company, 'permission_code' => $code,
        'status' => 'granted', 'reason' => 'Ensayo de incorporación', 'starts_at' => now(),
    ]);
    foreach (['intake.view', 'intake.upload', 'intake.review', 'intake.apply', 'intake.revert', 'risks.view', 'risks.create', 'control.view', 'assets.view'] as $code) {
        $grant($code);
    }
    $update = $grant('risks.update');
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Activo de ensayo']);
    $control = DB::table('controls')->insertGetId(['code' => 'C1', 'name' => 'Medida de ensayo']);
    $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => 'annex', 'edition' => '2026']);
    $scope = DB::table('control_scopes')->insertGetId(['company_id' => $this->company, 'service' => 'Servicio', 'period_from' => '2026-01-01', 'period_until' => '2026-12-31', 'processes' => 'A', 'stakeholders' => 'B', 'needs' => 'C']);
    DB::table('control_decisions')->insert(['scope_id' => $scope, 'control_id' => $control, 'edition_id' => $edition, 'applicable' => true, 'justification' => 'Prueba', 'created_at' => now(), 'author_id' => $this->officer->id]);
    $values = ['name' => 'Retraso de prueba', 'owner_position_id' => $this->position, 'threat' => 'Evento', 'vulnerability' => 'Brecha', 'asset_id' => $asset, 'method' => 'simple'];
    $risk = DB::table('risks')->insertGetId(['company_id' => $this->company] + $values);
    $values += ['target_id' => $risk, 'controls' => $control];
    $book = intakeBook(['Datos' => [array_keys($values), array_values($values)]]);
    $this->actingAs($operator)->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $range = ['sheet' => 'Datos', 'range' => 'A1:H2', 'header' => 1, 'module' => 'risks', 'columns' => array_combine(range('A', 'H'), array_keys($values))];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [$range]])->assertValid()->assertRedirect();
    $plan = $this->get('/incorporacion/1')->assertOk()->inertiaProps('plan');
    expect($plan['rows'][0]['state'])->toBe('update');
    $apply = ['revision' => $plan['revision'], 'rows' => [0]];
    DB::table('privilege_requests')->where('id', $update)->update(['status' => 'revoked']);
    $this->post('/incorporacion/1/aplicar', $apply)->assertForbidden();
    $this->assertDatabaseCount('risk_controls', 0);
    $update = $grant('risks.update');
    $this->post('/incorporacion/1/aplicar', $apply)->assertValid()->assertRedirect();
    $undo = ['revision' => $this->get('/incorporacion/1')->inertiaProps('plan.revision'), 'rows' => [0]];
    DB::table('privilege_requests')->where('id', $update)->update(['status' => 'revoked']);
    $this->post('/incorporacion/1/revertir', $undo)->assertForbidden();
    $this->assertDatabaseHas('risk_controls', ['risk_id' => $risk, 'control_id' => $control]);
    $grant('risks.update');
    $this->post('/incorporacion/1/revertir', $undo)->assertValid()->assertRedirect();
    $this->assertDatabaseCount('risk_controls', 0);
});

it('conserva la celda de cada uno de los vínculos complementarios y rechaza identificadores mal formados', function () {
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Activo de origen']);
    $scope = DB::table('control_scopes')->insertGetId([
        'company_id' => $this->company, 'service' => 'Operación', 'period_from' => '2026-01-01',
        'period_until' => '2026-12-31', 'processes' => 'A', 'stakeholders' => 'B', 'needs' => 'C',
    ]);
    $links = [];
    foreach (['C1', 'C2'] as $code) {
        $control = DB::table('controls')->insertGetId(['code' => $code, 'name' => 'Medida '.$code]);
        $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => 'annex', 'edition' => '2025']);
        DB::table('control_decisions')->insert([
            'scope_id' => $scope, 'control_id' => $control, 'edition_id' => $edition, 'applicable' => true,
            'justification' => 'Prueba', 'created_at' => now(), 'author_id' => $this->officer->id,
        ]);
        $links[] = $control;
    }
    $fields = ['name', 'owner_position_id', 'threat', 'vulnerability', 'asset_id', 'method', 'corporate_code', 'controls'];
    $values = ['Pérdida', $this->position, 'Evento', 'Brecha', $asset, 'simple', 'R-1'];
    $book = intakeBook(['Datos' => [
        $fields, [...$values, $links[0]], [...$values, $links[1]],
        ['Segundo', $this->position, 'Evento', 'Brecha', $asset, 'simple', 'R-2', $links[0].'abc'],
    ]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $range = ['sheet' => 'Datos', 'range' => 'A1:H4', 'header' => 1, 'module' => 'risks', 'columns' => array_combine(range('A', 'H'), $fields)];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [$range]])->assertSessionHasNoErrors();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['rows'][2]['state'])->toBe('pending')
        ->and($plan['rows'][0]['values']['controls'])->toBe($links)
        ->and($plan['rows'][0]['origin']['controls']['related'][0]['cell'])->toBe('H3');
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [0]])->assertRedirect();
    $this->assertDatabaseCount('risk_controls', 2);
    $this->get('/incorporacion/1')->assertInertia(fn ($page) => $page
        ->where('plan.rows.0.origin.controls.related.0.cell', 'H3'));
});

it('preserva la identidad de las relaciones de proveedor y cliente y permite revertirlas de forma independiente', function () {
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de ensayo']);
    $client = DB::table('clients')->insertGetId(['name' => 'Cliente ficticio']);
    $other = DB::table('clients')->insertGetId(['name' => 'Otra entidad']);
    $service = DB::table('services')->insertGetId(['company_id' => $this->company, 'name' => 'Servicio de ensayo']);
    $data = [
        'supplier_services' => ['supplier_id' => $supplier, 'service' => 'Apoyo', 'owner_position_id' => $this->position, 'corporate_code' => 'V-1'],
        'integrations' => ['client_id' => $client, 'service_id' => $service, 'api' => 'Interfaz', 'environment' => 'Prueba',
            'data' => 'Solicitudes', 'operations' => 'Listar', 'permissions' => 'Lectura', 'corporate_code' => 'V-2'],
    ];
    $sheets = $ranges = [];
    foreach ($data as $module => $fields) {
        $columns = array_combine(range('A', chr(64 + count($fields))), array_keys($fields));
        $sheets[$module] = [array_keys($fields), array_values($fields)];
        $ranges[] = ['module' => $module, 'sheet' => $module, 'header' => 1, 'columns' => $columns, 'range' => 'A1:'.array_key_last($columns).'2'];
    }
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [intakeBook($sheets)]])->assertRedirect();
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => $ranges])->assertSessionHasNoErrors();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['totals'])->toBe(['create' => 2]);
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [0, 1]])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('supplier_services', ['supplier_id' => $supplier, 'service' => 'Apoyo']);
    $this->assertDatabaseHas('integrations', ['client_id' => $client, 'service_id' => $service]);
    $sheets['integrations'][1][0] = $other;
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [intakeBook($sheets)]])->assertRedirect();
    $this->post('/incorporacion/2/mapear', ['source' => 2, 'ranges' => $ranges])->assertSessionHasNoErrors();
    $plan = $this->get('/incorporacion/2')->inertiaProps('plan');
    expect($plan['totals'])->toBe(['omitted' => 1, 'pending' => 1]);
    $revision = $this->get('/incorporacion/1')->inertiaProps('plan.revision');
    $this->post('/incorporacion/1/revertir', ['revision' => $revision, 'rows' => [0]])->assertRedirect();
    $this->assertDatabaseCount('supplier_services', 0);
    $this->assertDatabaseCount('integrations', 1);
});

it('detecta una colisión de nombre con dos códigos distintos del catálogo antes de permitir un alta', function () {
    $book = intakeBook(['Directorio' => [['Nombre', 'Código'], ['Misma entidad', 'C-1'], ['Misma entidad', 'C-2']]]);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$book]])->assertRedirect();
    $range = ['sheet' => 'Directorio', 'range' => 'A1:B3', 'header' => 1, 'module' => 'clients', 'columns' => ['A' => 'name', 'B' => 'corporate_code']];
    $this->post('/incorporacion/1/mapear', ['source' => 1, 'ranges' => [$range]])->assertSessionHasNoErrors();
    $plan = $this->get('/incorporacion/1')->inertiaProps('plan');
    expect($plan['totals'])->toBe(['pending' => 2]);
    $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [0, 1]])->assertStatus(409);
    $this->assertDatabaseCount('clients', 0);
});

it('exige conciliación corporativa de códigos usados en otra empresa sin revelar el registro ni duplicarlo', function (string $module) {
    $second = DB::table('companies')->insertGetId(['name' => 'Otra empresa', 'country' => 'CL']);
    $range = ['sheet' => 'Directorio', 'range' => 'A1:B2', 'header' => 1, 'module' => $module, 'columns' => ['A' => 'name', 'B' => 'corporate_code']];
    foreach ([1, 2] as $batch) {
        $name = $batch === 1 ? 'Identidad protegida' : 'Nombre diferente';
        $book = intakeBook(['Directorio' => [['Nombre', 'Código'], [$name, 'CORP-77']]]);
        $this->post('/incorporacion', ['company' => $batch === 1 ? $this->company : $second, 'files' => [$book]])->assertRedirect();
        $this->post("/incorporacion/$batch/mapear", ['source' => $batch, 'ranges' => [$range]])->assertSessionHasNoErrors();
        $plan = $this->get("/incorporacion/$batch")->inertiaProps('plan');
        if ($batch === 1) {
            $this->post('/incorporacion/1/aplicar', ['revision' => $plan['revision'], 'rows' => [0]])->assertRedirect();
        } else {
            expect($plan['rows'][0]['state'])->toBe('pending')
                ->and($plan['rows'][0]['target'])->toBeNull()
                ->and(json_encode($plan))->not->toContain('Identidad protegida');
            $this->post('/incorporacion/2/aplicar', ['revision' => $plan['revision'], 'rows' => [0]])->assertStatus(409);
        }
    }
    $this->assertDatabaseCount($module, 1);
})->with(['suppliers', 'clients']);

it('lee encabezados permutados de una tabla y señala el orden ambiguo sin asignar responsables ficticios', function () {
    $header = "Versión: 3\nFecha: 2026-02-10\n";
    $table = "| Responsable | Fecha | Revisión | Motivo |\n| Cargo de ensayo | 2026-02-11 | 3 | Cambio |";
    $uncertain = '| 3 | 2026-02-12 | Observación libre |';
    $files = [
        UploadedFile::fake()->createWithContent('tabla.txt', $header.$table),
        UploadedFile::fake()->createWithContent('duda.txt', $header.$uncertain),
    ];
    $this->post('/incorporacion', ['company' => $this->company, 'files' => $files])->assertRedirect();
    $sources = $this->get('/incorporacion/1')->inertiaProps('sources');
    $line = $sources[0]['pages'][0]['revisions'][1];
    expect($line['owner'])->toBe('Cargo de ensayo')
        ->and($line['version'])->toBe('3')
        ->and($line['date'])->toBe('2026-02-11')
        ->and($sources[0]['conflicts'][0]['dates'])->toBe(['2026-02-10', '2026-02-11']);
    $ambiguous = $sources[1]['pages'][0]['revisions'][1];
    expect($ambiguous['owner'])->toBeNull()
        ->and($ambiguous['warning'])->not->toBeEmpty()
        ->and($sources[1]['conflicts'])->toBe([]);
});
