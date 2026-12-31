<?php

use App\Compliance\Services\TemplatePresentation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\Support\DocumentArchive;

beforeEach(function () {
    $this->travelTo('2026-12-21 09:00:00');
    Storage::fake('private');
    $this->officer = User::factory()->create(['name' => 'Oficial ficticio'])->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->base = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Empresa ficticia', 'country' => 'CL']),
        'kind' => 'procedure', 'title' => 'Vigencia y alcance', 'valid_from' => '2026-12-21', 'valid_until' => '2027-12-20',
        'source_note' => 'Nota privada de la carga', 'reader_ids' => [$this->reader->id],
    ];
    $this->layout = [
        'paper' => 'Letter', 'orientation' => 'landscape', 'margins' => ['top' => 20, 'left' => 25, 'right' => 20, 'bottom' => 20],
        'fontFamily' => 'Times New Roman', 'fontSize' => 12, 'color' => '#0e7860',
        'header' => '{{grupo.nombre}} · {{documento.codigo}} · v{{documento.version}}',
        'footer' => 'Reserva · Página {{pagina.actual}} de {{pagina.total}}',
        'before' => "Ámbito obligatorio de {{documento.titulo}}\n{{documento.vigencia}}",
        'after' => "Aprueba {{documento.aprobador}}\n{{documento.historial}}",
        'logoPosition' => 'header', 'logoAlign' => 'right', 'logoWidth' => 90,
    ];
    $this->template = ['name' => 'Manual de ejemplo', 'kind' => 'procedure', 'layout' => $this->layout, 'body' => templateExportBody()];
});

/**
 * @return array{
 *     type: 'doc',
 *     content: list<array{type: string, attrs?: array<string, scalar>, content?: list<array{type: string, ...}>}>
 * }
 */
function templateExportBody(): array
{
    $p = fn (string $text) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
    $cell = fn (string $text, int $rowspan = 1, int $colspan = 1) => ['type' => 'tableCell', 'attrs' => compact('rowspan', 'colspan'), 'content' => [$p($text)]];
    $image = UploadedFile::fake()->image('interna.png', 240, 120);

    return ['type' => 'doc', 'content' => [
        ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => [['type' => 'text', 'text' => 'Propósito']]],
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'center', 'lineHeight' => 1.5], 'content' => [
            ['type' => 'text', 'text' => 'El equipo revisa {{documento.codigo}}.', 'marks' => [
                ['type' => 'bold'], ['type' => 'underline'], ['type' => 'textStyle', 'attrs' => ['fontFamily' => 'Arial', 'fontSize' => 14, 'color' => '#006644']],
            ]],
        ]],
        ['type' => 'image', 'attrs' => ['src' => 'data:image/png;base64,'.base64_encode($image->get()), 'align' => 'right', 'width' => 160, 'alt' => 'Esquema']],
        ['type' => 'pageBreak'],
        ['type' => 'table', 'attrs' => ['border' => 'horizontal'], 'content' => [
            ['type' => 'tableRow', 'content' => [$cell('Área', 2), $cell('Fechas', 1, 2)]],
            ['type' => 'tableRow', 'content' => [$cell('Inicio'), $cell('Cierre')]],
        ]],
    ]];
}

function templatePdfText(string $bytes): string
{
    $pdf = new Process(['pdftotext', '-', '-']);
    $pdf->setInput($bytes)->mustRun();

    return preg_replace('/\s+/u', ' ', $pdf->getOutput());
}

it('compone el PDF de diseño con datos de ejemplo y dos páginas sin grabar una emisión', function () {
    $bytes = TemplatePresentation::sample($this->layout, $this->template['body'], $this->template['name'], 'procedure');
    expect($bytes)->toStartWith('%PDF-')->toContain('/Subtype /Image');
    expect($bytes)->not->toContain('/JavaScript', '/URI');
    $text = templatePdfText($bytes);
    expect($text)->toContain('Manual de ejemplo', 'Propósito', 'El equipo revisa DOC-001.', 'Cierre', 'Página 1 de 2', 'Página 2 de 2', 'Organización');
    expect($text)->not->toContain('{{', 'Nombre del grupo');
    $this->assertDatabaseCount('document_issues', 0);
});

it('antepone el control de versiones al Markdown compuesto y mantiene la fuente original', function () {
    $this->officer->update(['name' => 'Equipo | <Prueba>']);
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->base + [
        'template_revision_id' => $template['revision_id'], 'classification' => 'internal',
        'editor_json' => json_encode($this->template['body'], JSON_THROW_ON_ERROR),
    ])->assertValid();
    $url = '/evidencias/versiones/'.DB::table('document_versions')->sole()->id;
    $source = $this->get($url)->assertOk()->getContent();
    $labels = '| Versión | Elaboró | Aprobó | Fecha de aprobación | Clasificación de la información |';
    $table = $labels."\n| --- | --- | --- | --- | --- |\n";
    expect($source)->not->toContain($labels, 'Equipo', 'Interna');
    $draft = $this->get("$url?plantilla=1")->assertOk()->getContent();
    expect($draft)->toContain("# Vigencia y alcance\n\n".$table.'| 1 | Equipo \| &lt;Prueba&gt; | Pendiente | Pendiente | Interna |')
        ->toContain("Hash del contenido · Markdown original v1 · SHA-256  \n".hash('sha256', $source)."\n\nÁmbito obligatorio");
    expect(substr_count($draft, $labels))->toBe(1);

    $approver = User::factory()->create(['name' => 'Aprobador de prueba'])->assignRole('oficial');
    $this->post("$url/transicion", ['action' => 'review'])->assertValid();
    $this->actingAs($approver)->post("$url/transicion", ['action' => 'approve'])->assertValid();
    $this->travel(1)->day();
    $this->post("$url/transicion", ['action' => 'publish'])->assertValid();
    $this->actingAs($this->reader)->get("$url?plantilla=1")->assertOk()
        ->assertSee($table.'| 1 | Equipo \| &lt;Prueba&gt; | Aprobador de prueba | 21/12/2026 | Interna |', false)
        ->assertSee(hash('sha256', $source));
    $this->get($url)->assertContent($source);
});

it('distingue la huella de una copia si solo cambia el nombre visible del elaborador', function () {
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->base + [
        'template_revision_id' => $template['revision_id'], 'editor_json' => json_encode($this->template['body']),
    ])->assertValid();
    $url = '/evidencias/versiones/'.DB::table('document_versions')->sole()->id.'/exportar/docx';
    $first = $this->get($url)->assertOk()->getContent();
    $this->officer->update(['name' => 'Nombre actualizado']);
    $this->get($url)->assertOk();
    $this->assertDatabaseCount('document_issues', 2);
    $this->officer->update(['name' => 'Oficial ficticio']);
    $this->get($url)->assertContent($first);
});

it('previsualiza una versión autorizada sin emitir ni empaquetar', function () {
    $this->post('/evidencias/documentos', $this->base + ['markdown' => 'Texto de consulta'])->assertValid();
    $id = DB::table('document_versions')->sole()->id;
    $url = "/evidencias/versiones/$id/exportar/pdf";
    $response = $this->get("$url?vista=1")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
    $this->assertDatabaseCount('document_issues', 0);
    $this->getJson("$url?vista=1&markdown=1")->assertUnprocessable();
    $this->getJson("/evidencias/versiones/$id/exportar/docx?vista=1")->assertUnprocessable();
    $this->getJson("/evidencias/versiones/$id?plantilla=dos")->assertUnprocessable();
    $this->actingAs($this->reader)->get("$url?vista=1")->assertForbidden();
});

it('aplica la revisión elegida a Word, PDF y Markdown y conserva el original y los permisos', function () {
    $this->put('/organizacion/grupo', ['name' => 'Grupo de ejemplo', 'revision' => 0])->assertValid();
    $this->post('/organizacion/grupo/logo', ['logo' => UploadedFile::fake()->image('grupo.png', 300, 100), 'alignment' => 'left', 'width' => 160, 'revision' => 0])->assertValid();
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->base + [
        'template_revision_id' => $template['revision_id'], 'editor_json' => json_encode($this->template['body'], JSON_THROW_ON_ERROR),
    ])->assertValid()->assertRedirect();
    $id = DB::table('document_versions')->sole()->id;
    $url = "/evidencias/versiones/$id";
    $raw = $this->get($url)->assertOk()->getContent();
    $designed = $this->get("$url?plantilla=1")->assertOk()->getContent();
    expect($raw)->not->toContain('data:image', 'Ámbito obligatorio');
    expect($designed)->toContain('Grupo de ejemplo', 'Ámbito obligatorio de Vigencia y alcance', 'Esquema', 'Cierre', 'Pendiente', '# Vigencia y alcance');
    expect($designed)->not->toContain('Nota privada de la carga', '{{');
    expect(substr_count($designed, 'data:image/png;base64,'))->toBe(2);
    $docx = $this->get("$url/exportar/docx")->assertOk()->getContent();
    $parts = DocumentArchive::entries($docx);
    expect($parts['word/header1.xml'])->toContain('Grupo de ejemplo', 'imagedata');
    expect($parts['word/footer1.xml'])->toContain('PAGE', 'NUMPAGES');
    expect($parts['word/document.xml'])->toContain('w:orient="landscape"', 'Ámbito obligatorio de Vigencia y alcance', 'Times New Roman', 'w:gridSpan', 'w:vMerge', 'Cierre', 'w:type="page"', 'imagedata', '006644');
    expect($parts['word/document.xml'])->not->toContain('Nota privada de la carga', '{{');
    expect(DocumentArchive::entries($this->get("$url/exportar/docx?markdown=1")->assertOk()->getContent()))
        ->toContain($raw, $docx);
    $this->postJson('/evidencias/plantillas', array_replace($this->template, [
        'id' => $template['id'], 'base_revision_id' => $template['revision_id'], 'layout' => ['before' => 'Nueva leyenda'] + $this->layout,
    ]))->assertCreated();
    $this->get("$url/exportar/docx")->assertContent($docx);
    $this->get("$url?plantilla=1")->assertContent($designed);
    $this->assertDatabaseCount('document_issues', 1);
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("$url/transicion", compact('action'))->assertValid();
    }
    $this->actingAs($this->reader);
    $pdf = $this->get("$url/exportar/pdf")->assertOk()->getContent();
    expect(templatePdfText($pdf))->toContain('Grupo de ejemplo', 'Página 2 de 2', 'Aprueba Oficial ficticio', 'Cierre');
    expect(templatePdfText($pdf))->not->toContain('Nueva leyenda', 'Nota privada de la carga', '{{');
    $this->get("$url/exportar/pdf?vista=1")->assertContent($pdf);
    $this->get($url)->assertContent($raw);
    DB::table('document_readers')->where('user_id', $this->reader->id)->update(['revoked_at' => now()]);
    foreach (['?plantilla=1', '/exportar/docx', '/exportar/pdf?vista=1'] as $suffix) {
        $this->get($url.$suffix)->assertForbidden();
    }
});

it('conserva una emisión por formato y su huella cuando la publicación no tiene vencimiento', function (bool $designed) {
    $data = $this->base;
    unset($data['valid_until']);
    if ($designed) {
        $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
        $data['template_revision_id'] = $template['revision_id'];
        $data['editor_json'] = json_encode($template['body'], JSON_THROW_ON_ERROR);
    } else {
        $data['markdown'] = 'Revisar el alcance.';
    }
    $this->post('/evidencias/documentos', $data)->assertValid()->assertRedirect();
    $version = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$version->id";
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("$url/transicion", compact('action'))->assertValid()->assertRedirect();
    }
    $this->actingAs($this->reader);
    $dates = '21/12/2026 · Sin vencimiento';
    if ($designed) {
        expect($this->getJson("$url/vista")->assertOk()->json('fields'))->toMatchArray(['documento.vigencia' => $dates]);
        $this->get("$url?plantilla=1")->assertOk()->assertSee($dates, false);
    }
    $word = $this->get("$url/exportar/docx")->assertOk()->getContent();
    $pdf = $this->get("$url/exportar/pdf")->assertOk()->getContent();
    expect(DocumentArchive::entries($word)['word/document.xml'])->toContain($dates);
    expect(templatePdfText($pdf))->toContain($dates);
    $this->get("$url/exportar/docx")->assertContent($word);
    $this->get("$url/exportar/pdf")->assertContent($pdf);
    $this->assertDatabaseCount('document_issues', 2);
    expect(DB::table('document_issues')->whereNull('valid_until')->count())->toBe(2);
    $duplicate = DB::table('document_issues')->where('format', 'docx')->sole();
    unset($duplicate->id);
    expect(DB::table('document_issues')->insertOrIgnore((array) $duplicate))->toBe(0);
    $this->getJson("$url/huellas")->assertOk()->assertJsonCount(2, 'issues')
        ->assertJsonFragment(['sha256' => hash('sha256', $word)])
        ->assertJsonFragment(['sha256' => hash('sha256', $pdf)]);
})->with(['con plantilla' => [true], 'sin plantilla' => [false]]);

it('conserva el título de la ficha, la leyenda del pie y los valores públicos de una versión', function () {
    $this->template['layout']['before'] = 'Contenido aprobado por {{documento.aprobador}}';
    $this->template['layout']['logoPosition'] = 'footer';
    $this->template['layout']['orientation'] = 'portrait';
    $this->template['layout']['paper'] = 'A4';
    $this->post('/organizacion/grupo/logo', ['logo' => UploadedFile::fake()->image('grupo.png', 300, 100), 'alignment' => 'left', 'width' => 80, 'revision' => 0])->assertValid();
    $sample = $this->postJson('/evidencias/plantillas/vista', $this->template)->assertOk()->getContent();
    expect(templatePdfText($sample))->toContain('Manual de ejemplo', 'Contenido aprobado por Pendiente', 'Reserva · Página 2 de 2');
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->base + ['template_revision_id' => $template['revision_id'], 'editor_json' => json_encode($template['body'], JSON_THROW_ON_ERROR)])->assertValid();
    $version = DB::table('document_versions')->sole();
    expect(TemplatePresentation::fields($version))->toMatchArray([
        'grupo.nombre' => 'Organización',
        'documento.titulo' => 'Vigencia y alcance', 'documento.version' => '1', 'documento.aprobador' => 'Pendiente de aprobación',
        'documento.codigo' => "DOC-$version->document_id", 'documento.vigencia' => '21/12/2026 al 20/12/2027',
    ]);
    $url = "/evidencias/versiones/$version->id/exportar";
    $parts = DocumentArchive::entries($this->get("$url/docx")->assertOk()->getContent());
    expect($parts['word/document.xml'])->toContain('Vigencia y alcance');
    expect($parts['word/header1.xml'])->toContain('Organización');
    expect($parts['word/header1.xml'])->not->toContain('Nombre del grupo');
    expect($parts['word/footer1.xml'])->toContain('imagedata', 'NUMPAGES');
    $pdf = $this->get("$url/pdf")->assertOk()->getContent();
    $text = templatePdfText($pdf);
    expect($text)->toContain('Vigencia y alcance', 'Organización');
    expect($text)->not->toContain('Nombre del grupo');
    $this->put('/organizacion/grupo', ['name' => 'Segundo grupo ficticio', 'revision' => 0])->assertValid();
    expect(templatePdfText($this->get("$url/pdf")->assertOk()->getContent()))->toContain('Segundo grupo ficticio');
    $this->assertDatabaseCount('document_issues', 3);
});

it('acomoda un encabezado de dos líneas con logo y conserva listas, citas y texto que parece HTML', function () {
    $this->post('/organizacion/grupo/logo', ['logo' => UploadedFile::fake()->image('grupo.png', 90, 90), 'alignment' => 'left', 'width' => 160, 'revision' => 0])->assertValid();
    $this->template['layout']['header'] = "{{grupo.nombre}} · {{documento.codigo}}\n{{documento.titulo}} · {{documento.version}}";
    $this->template['layout']['before'] = 'Vigencia · {{documento.vigencia}}';
    $this->template['layout']['after'] = 'Aprobación · {{documento.aprobador}}';
    $this->template['layout']['logoWidth'] = 180;
    $p = fn ($value) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $value, 'marks' => [['type' => 'italic'], ['type' => 'strike']]]]];
    $item = fn ($value) => ['type' => 'listItem', 'content' => [$p($value)]];
    $this->template['body']['content'] = [
        ['type' => 'blockquote', 'content' => [$p('Resumen & notas')]],
        ['type' => 'horizontalRule'],
        ['type' => 'orderedList', 'attrs' => ['start' => 3], 'content' => [$item('Paso inicial'), $item('Siguiente paso')]],
        ['type' => 'bulletList', 'content' => [$item('Parte A'), $item('Parte B')]],
        $p('<b>Formato literal</b>'),
    ];
    $sample = $this->postJson('/evidencias/plantillas/vista', $this->template)->assertOk()->getContent();
    expect(templatePdfText($sample))->toContain('Vigencia · Por definir', 'Aprobación · Pendiente', 'Resumen & notas', 'Paso inicial', 'Parte B', '<b>Formato literal</b>');
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->base + ['template_revision_id' => $template['revision_id'], 'editor_json' => json_encode($template['body'], JSON_THROW_ON_ERROR)])->assertValid();
    $version = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$version->id/exportar/docx";
    $word = DocumentArchive::entries($this->get($url)->assertOk()->getContent());
    expect($word['word/document.xml'])->toContain('w:strike', 'w:numPr', 'Resumen &amp; notas', '&lt;b&gt;Formato literal&lt;/b&gt;');
    expect($word['word/numbering.xml'])->toContain('w:start w:val="3"');
});

/** @return array{align: string, fontFamily: string, fontSize: int, color: string, bold: bool, italic: bool} */
function sectionExportStyle(string $align = 'center'): array
{
    return [
        'align' => $align, 'fontFamily' => 'Courier New', 'fontSize' => 14,
        'color' => '#cc0000', 'bold' => true, 'italic' => true,
    ];
}

/** La posición, los tipos y los colores se comprueban en la página PDF ya maquetada. */
function sectionPdfLayout(string $pdf): string
{
    $process = new Process(['pdftohtml', '-xml', '-stdout', '-i', '-zoom', '1', '-f', '1', '-l', '1', '-', '-']);
    $process->setInput($pdf)->mustRun();

    return $process->getOutput();
}

it('compone cada franja de la muestra con su propia tipografía, color y alineación', function () {
    $layout = array_replace($this->layout, [
        'header' => 'Encabezado visual', 'headerStyle' => sectionExportStyle(),
        'footer' => 'Pie de prueba · {{pagina.actual}} de {{pagina.total}}',
        'footerStyle' => array_replace(sectionExportStyle('right'), ['fontFamily' => 'Arial', 'fontSize' => 11, 'color' => '#0000ff', 'bold' => false]),
    ]);
    $sample = TemplatePresentation::sample($layout, $this->template['body'], $this->template['name'], 'procedure');
    $xml = sectionPdfLayout($sample);
    expect($sample)->toContain('DejaVuSansMono-BoldOblique', 'DejaVuSans-Oblique');
    expect($xml)->toContain('#cc0000', '#0000ff');
    $doc = new DOMDocument;
    $doc->loadXML($xml, LIBXML_NONET);
    $xpath = new DOMXPath($doc);
    $header = $xpath->query('//text[contains(.,"Encabezado visual")]')->item(0);
    $footer = $xpath->query('//text[contains(.,"Pie de prueba")]')->item(0);
    if (! $header instanceof DOMElement || ! $footer instanceof DOMElement) {
        throw new RuntimeException('Se esperaban ambas franjas en la primera página.');
    }
    // Carta apaisada, 792 pt. Centro útil 403 pt y extremo derecho 735 pt.
    expect((int) $header->getAttribute('left') + (int) $header->getAttribute('width') / 2)->toBeBetween(401, 405);
    expect((int) $footer->getAttribute('left') + (int) $footer->getAttribute('width'))->toBeBetween(733, 737);
    expect(templatePdfText($sample))->toContain('Pie de prueba · 1 de 2', 'Pie de prueba · 2 de 2');
});

it('exporta los cambios de franja de la versión sin cambiar el modelo, el logo ni las leyendas', function () {
    $this->post('/organizacion/grupo/logo', ['logo' => UploadedFile::fake()->image('grupo.png', 120, 120), 'alignment' => 'left', 'width' => 160, 'revision' => 0])->assertValid();
    $this->template['layout']['header'] = 'Cabecera del modelo';
    $this->template['layout']['footer'] = 'Pie del modelo';
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $sections = [
        'header' => 'Uso restringido · {{documento.titulo}}', 'headerStyle' => sectionExportStyle('right'),
        'footer' => 'Referencia · Página {{pagina.actual}} de {{pagina.total}}',
        'footerStyle' => array_replace(sectionExportStyle(), ['fontSize' => 10, 'color' => '#009933', 'italic' => false]),
    ];
    $this->post('/evidencias/documentos', $this->base + ['template_revision_id' => $template['revision_id'],
        'editor_json' => json_encode($template['body'], JSON_THROW_ON_ERROR), 'page_sections' => json_encode($sections, JSON_THROW_ON_ERROR)])->assertValid();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $sheet = TemplatePresentation::forVersion($v);
    expect($sheet->layout['header'])->toBe('Uso restringido · Vigencia y alcance');
    $this->getJson("$url/vista")->assertJsonPath('template.layout.header', 'Cabecera del modelo');
    $parts = DocumentArchive::entries($this->get("$url/exportar/docx")->assertOk()->getContent());
    expect($parts['word/header1.xml'])->toContain('Uso restringido · Vigencia y alcance', 'w:jc w:val="right"', 'Courier New', 'w:sz w:val="28"', 'cc0000', 'w:i', 'imagedata');
    expect($parts['word/footer1.xml'])->toContain('Referencia', 'w:jc w:val="center"', 'w:sz w:val="20"', '009933', 'PAGE', 'NUMPAGES');
    expect(substr_count($parts['word/footer1.xml'], '009933'))->toBeGreaterThanOrEqual(4);
    expect($parts['word/document.xml'])->toContain('Ámbito obligatorio de Vigencia y alcance');
    $pdf = $this->get("$url/exportar/pdf?vista=1")->assertOk()->getContent();
    expect(templatePdfText($pdf))->toContain('Uso restringido · Vigencia y alcance', 'Referencia · Página 2 de 2');
    expect(sectionPdfLayout($pdf))->toContain('#009933')->toMatch('/<fontspec[^>]+size="14"[^>]+color="#cc0000"/');
    $markdown = $this->get("$url?plantilla=1")->assertOk()->getContent();
    expect($markdown)->toContain('Uso restringido · Vigencia y alcance', 'Referencia', 'Ámbito obligatorio', 'Logo de la organización');
    expect($markdown)->not->toContain('Cabecera del modelo', 'Pie del modelo', '{{pagina.', 'Página 1 de');
    $this->assertDatabaseCount('document_issues', 1);
});

it('mantiene la franja que se hereda y respeta una franja vacía en los tres formatos', function () {
    $this->template['layout']['header'] = 'Cabecera heredada';
    $this->template['layout']['footer'] = 'Texto suprimido';
    $this->template['layout']['headerStyle'] = sectionExportStyle('center');
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->base + ['template_revision_id' => $template['revision_id'],
        'editor_json' => json_encode($template['body'], JSON_THROW_ON_ERROR), 'page_sections' => '{"footer":""}'])->assertValid();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $parts = DocumentArchive::entries($this->get("$url/exportar/docx")->assertOk()->getContent());
    expect($parts['word/header1.xml'])->toContain('Cabecera heredada', 'w:jc w:val="center"', 'cc0000');
    expect($parts['word/footer1.xml'] ?? '')->not->toContain('Texto suprimido');
    $pdf = $this->get("$url/exportar/pdf")->assertOk()->getContent();
    $markdown = $this->get("$url?plantilla=1")->assertOk()->getContent();
    foreach ([templatePdfText($pdf), $markdown] as $text) {
        expect($text)->toContain('Cabecera heredada');
        expect($text)->not->toContain('Texto suprimido');
    }
});

function installTemplateLogo(): void
{
    // El color identifica el rectángulo real en el PDF, sin asumir posiciones del renderizador.
    $image = imagecreatetruecolor(300, 90);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 255));
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    test()->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->createWithContent('marca.png', $bytes),
        'alignment' => 'left', 'width' => 160, 'revision' => 0,
    ])->assertValid();
}

/**
 * Límites del logo y del texto en el orden izquierda, arriba, derecha y abajo.
 *
 * @return array{array{int, int, int, int}, array{int, int, int, int}}
 */
function logoExportPositions(string $bytes, string $zone): array
{
    $xml = new DOMDocument;
    $xml->loadXML(sectionPdfLayout($bytes), LIBXML_NONET);
    $label = (new DOMXPath($xml))->query('//text[contains(.,"Paginado")]')->item(0);
    if (! $label instanceof DOMElement) {
        throw new RuntimeException('No se encontró la leyenda de la página.');
    }
    $x = (int) $label->getAttribute('left');
    $y = (int) $label->getAttribute('top');
    $text = [$x, $y, $x + (int) $label->getAttribute('width'), $y + (int) $label->getAttribute('height')];

    $png = new Process(['pdftoppm', '-png', '-singlefile', '-r', '72', '-']);
    $png->setInput($bytes)->mustRun();
    $page = imagecreatefromstring($png->getOutput());
    $start = $zone === 'header' ? 0 : imagesy($page) - 60;
    $left = imagesx($page);
    $top = imagesy($page);
    $right = $bottom = 0;
    for ($y = $start; $y < $start + 60; $y++) {
        for ($x = 0; $x < imagesx($page); $x++) {
            $rgb = imagecolorat($page, $x, $y);
            if (($rgb & 0xFF00) < 0x1000 && ($rgb & 255) > 220 && (($rgb >> 16) & 255) > 220) {
                $left = min($x, $left);
                $top = min($y, $top);
                $right = max($x, $right);
                $bottom = max($y, $bottom);
            }
        }
    }
    expect($right)->toBeGreaterThan($left);
    expect(($right - $left) / max(1, $bottom - $top))->toBeBetween(3, 3.7);

    return [[$left, $top, $right, $bottom], $text];
}

it('imprime el logo en relación con la leyenda sin superponer el paginado', function (string $zone, ?string $placement, string $align) {
    installTemplateLogo();
    $layout = array_replace($this->layout, [
        'logoPosition' => $zone, 'logoAlign' => $align, 'logoWidth' => 160,
        $zone => 'Paginado · {{pagina.actual}} de {{pagina.total}}',
        $zone.'Style' => array_replace(sectionExportStyle($align), ['fontSize' => 11]),
    ]);
    if ($placement !== null) {
        $layout['logoPlacement'] = $placement;
    }
    $sample = TemplatePresentation::sample($layout, $this->template['body'], $this->template['name'], 'procedure');
    expect(templatePdfText($sample))->toContain('Paginado · 1 de 2', 'Paginado · 2 de 2');
    [[$left,$top,$right,$bottom],[$x,$y,$end,$base]] = logoExportPositions($sample, $zone);
    if ($placement === 'beside') {
        expect(($top + $bottom) / 2)->toBeBetween($y, $base);
        if ($align === 'left') {
            expect($right)->toBeLessThan($x);
        } else {
            expect($left)->toBeGreaterThan($end);
        }
    } elseif ($placement === 'below') {
        expect($top)->toBeGreaterThan($base);
    } else {
        expect($bottom)->toBeLessThan($y);
    }
})->with([
    'modelo anterior' => ['header', null, 'right'],
    'arriba' => ['footer', 'above', 'center'],
    'debajo del encabezado' => ['header', 'below', 'center'],
    'debajo del pie' => ['footer', 'below', 'left'],
    'a la izquierda' => ['header', 'beside', 'left'],
    'a la derecha' => ['footer', 'beside', 'right'],
]);

it('conserva posición y orden del logo por versión en Word y Markdown', function (string $zone, string $placement, string $align) {
    installTemplateLogo();
    $this->template['layout'][$zone] = 'Paginado · Página {{pagina.actual}} de {{pagina.total}}';
    $template = $this->postJson('/evidencias/plantillas', $this->template)->assertCreated()->json('template');
    $settings = ['logoPosition' => $zone, 'logoPlacement' => $placement, 'logoAlign' => $align, 'logoWidth' => 145];
    $this->post('/evidencias/documentos', $this->base + [
        'template_revision_id' => $template['revision_id'], 'editor_json' => json_encode($template['body'], JSON_THROW_ON_ERROR),
        'page_sections' => json_encode($settings, JSON_THROW_ON_ERROR),
    ])->assertValid();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $parts = DocumentArchive::entries($this->get("$url/exportar/docx")->assertOk()->getContent());
    $section = $parts["word/{$zone}1.xml"];
    expect($section)->toContain('Paginado', 'imagedata', 'PAGE', 'NUMPAGES');
    expect(substr_count($section, 'imagedata'))->toBe(1);
    expect(str_contains($section, '<w:tbl>'))->toBe($placement === 'beside');
    $first = $placement === 'above' || ($placement === 'beside' && $align === 'left');
    expect(strpos($section, 'imagedata') < strpos($section, 'Paginado'))->toBe($first);
    $md = $this->get("$url?plantilla=1")->assertOk()->getContent();
    expect($md)->toContain('Paginado', 'align="'.$align.'"', 'alt="Logo de la organización" width="145"');
    expect(substr_count($md, 'Logo de la organización'))->toBe(1);
    expect(strpos($md, 'Logo de la organización') < strpos($md, 'Paginado'))->toBe($first);
    expect(strpos($md, 'Logo de la organización') < strpos($md, 'Propósito'))->toBe($zone === 'header');
    expect($this->get($url)->assertOk()->getContent())->not->toContain('Logo de la organización', 'Paginado');
})->with([['header', 'above', 'center'], ['footer', 'below', 'right'], ['header', 'beside', 'left'], ['footer', 'beside', 'right']]);
