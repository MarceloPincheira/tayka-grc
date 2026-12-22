<?php

use App\Compliance\Models\DocumentIssue;
use App\Compliance\Models\DocumentTemplateRevision;
use App\Compliance\Services\DocumentExport;
use App\Compliance\Services\TemplatePresentation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * @return array{
 *     type: 'doc',
 *     content: list<array{type: string, content: list<array{type: string, text: string}>}>
 * }
 */
function versionExportBody(): array
{
    return ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Contenido de referencia']]],
    ]];
}

function versionExportText(string $bytes): string
{
    $pdf = new Process(['pdftotext', '-raw', '-', '-']);
    $pdf->setInput($bytes)->mustRun();

    return preg_replace('/\s+/u', ' ', $pdf->getOutput());
}

it('ubica una sola tabla de muestra tras el título y antes del aviso protegido en el PDF de diseño', function () {
    $template = DocumentTemplateRevision::current()->where('kind', 'procedure')->firstOrFail();
    $layout = array_replace($template->layout, [
        'header' => '', 'footer' => '', 'before' => 'Aviso protegido', 'after' => '',
    ]);
    $text = versionExportText(TemplatePresentation::sample($layout, versionExportBody(), 'Guía de prueba', 'procedure'));

    expect($text)->toContain('Versión', 'Elaboró', 'Aprobó', 'Fecha de', 'Clasificación', 'Por asignar', 'Pendiente', 'Sin clasificar')
        ->and(substr_count($text, 'Elaboró'))->toBe(1)
        ->and($text)->toMatch('/Guía de prueba.*Elaboró.*Por asignar.*Hash del contenido.*SHA-256.*Pendiente de confirmar.*Aviso protegido.*Contenido de referencia/u')
        ->and($text)->not->toMatch('/[a-f0-9]{64}/');
});

function versionExportXml(string $bytes): DOMXPath
{
    $path = tempnam(sys_get_temp_dir(), 'version-');
    file_put_contents($path, $bytes);
    try {
        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue();
        $doc = new DOMDocument;
        expect($doc->loadXML($zip->getFromName('word/document.xml'), LIBXML_NONET))->toBeTrue();
        $zip->close();
        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        return $xpath;
    } finally {
        unlink($path);
    }
}

it('conserva el historial extenso, las fechas de aprobación y los nombres literales en la tabla de la copia', function (string $format) {
    $this->travelTo('2026-12-21 09:00:00');
    Storage::fake('private');
    $author = User::factory()->create(['name' => 'Ana & <Equipo> de revisión documental'])->assignRole('oficial');
    $reviewer = User::factory()->create(['name' => 'José de la Oficina de Aprobación']);
    $template = DocumentTemplateRevision::current()->where('kind', 'procedure')->firstOrFail();
    $this->actingAs($author)->post('/evidencias/documentos', [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Empresa de muestra', 'country' => 'CL']),
        'title' => 'Guía de prueba', 'kind' => 'procedure', 'valid_from' => '2026-12-21', 'valid_until' => '2027-12-20',
        'template_revision_id' => $template->id, 'classification' => 'restricted',
        'editor_json' => json_encode(versionExportBody(), JSON_THROW_ON_ERROR),
    ])->assertValid();
    $current = DB::table('document_versions')->sole();
    DB::table('document_versions')->where('id', $current->id)->update(['number' => 41]);
    $old = (array) $current;
    unset($old['id']);
    $previousHash = hash('sha256', 'Otra fuente publicada');
    DB::table('document_versions')->insert(array_map(fn ($number) => [
        'number' => $number, 'status' => 'obsolete', 'object_key' => 'compliance/'.Str::uuid(),
        'sha256' => $previousHash,
        'classification' => null, 'reviewer_id' => $reviewer->id, 'reviewed_at' => '2026-11-15 12:00:00',
        'published_at' => '2026-11-22 12:00:00', 'obsolete_at' => '2026-12-01 12:00:00',
    ] + $old, range(1, 40)));

    $url = "/evidencias/versiones/$current->id";
    $original = $this->get($url)->assertOk()->getContent();
    $hash = hash('sha256', $original);
    $label = 'Hash del contenido · Markdown original v41 · SHA-256';
    $bytes = $this->get($format === 'md' ? "$url?plantilla=1" : "$url/exportar/$format")->assertOk()->getContent();
    $this->get($url)->assertContent($original);
    $text = match ($format) {
        'pdf' => versionExportText($bytes),
        'docx' => versionExportXml($bytes)->evaluate('string(/w:document/w:body)'),
        default => $bytes,
    };
    expect($text)->toContain($label, $hash)
        ->and(substr_count($text, $hash))->toBe(1)
        ->and($text)->not->toContain($previousHash, hash('sha256', $bytes));
    if ($format === 'md') {
        expect($text)->toMatch('/\| 41 \|.*\| 1 \|.*Hash del contenido.*'.$hash.'.*Contenido de referencia/su');

        return;
    }
    if ($format === 'pdf') {
        expect($text)->toMatch('/Guía de prueba.*Elaboró.*41 Ana & <Equipo>.*Pendiente Pendiente Restringida.*'.$hash.'.*40 Ana.*15\/11\/2026.*Contenido de referencia/u')
            ->and(substr_count($text, 'Elaboró'))->toBeGreaterThan(1)
            ->and(substr_count($text, '15/11/2026'))->toBe(40)
            ->and(substr_count($text, 'Ana & <Equipo>'))->toBe(41);

        return;
    }

    $xml = versionExportXml($bytes);
    $table = '/w:document/w:body/w:tbl';
    $row = static fn (int $index) => array_map(
        static fn (DOMNode $cell) => $cell->textContent,
        iterator_to_array($xml->query("$table/w:tr[$index]/w:tc"))
    );
    expect($xml->query($table)->length)->toBe(1)
        ->and($xml->query("$table/w:tr")->length)->toBe(43)
        ->and($xml->query("$table/w:tr[1]/w:trPr/w:tblHeader")->length)->toBe(1)
        ->and($xml->evaluate("string($table/preceding-sibling::w:p[1])"))->toBe('Guía de prueba')
        ->and($xml->query("$table/following-sibling::w:p[.='Contenido de referencia']")->length)->toBe(1)
        ->and($row(1))->toBe(['Versión', 'Elaboró', 'Aprobó', 'Fecha de aprobación', 'Clasificación de la información'])
        ->and($row(2))->toBe(['41', $author->name, 'Pendiente', 'Pendiente', 'Restringida'])
        ->and($xml->evaluate("string($table/w:tr[3]/w:tc/w:tcPr/w:gridSpan/@w:val)"))->toBe('5')
        ->and($row(3))->toBe([$label.$hash])
        ->and($row(4))->toBe(['40', $author->name, $reviewer->name, '15/11/2026', 'Sin clasificar'])
        ->and($row(43)[0])->toBe('1');
})->with(['pdf', 'docx', 'md']);

it('conserva el ejemplar anterior y reutiliza solo la nueva presentación con hash de contenido', function (string $format) {
    Storage::fake('private');
    $author = User::factory()->create()->assignRole('oficial');
    $template = DocumentTemplateRevision::current()->where('kind', 'procedure')->firstOrFail();
    $this->actingAs($author)->post('/evidencias/documentos', [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Empresa de prueba', 'country' => 'CL']),
        'title' => 'Manual de prueba', 'kind' => 'procedure', 'valid_from' => '2026-12-21', 'valid_until' => '2027-12-20',
        'template_revision_id' => $template->id, 'editor_json' => json_encode(versionExportBody(), JSON_THROW_ON_ERROR),
    ])->assertValid();
    $version = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$version->id";
    $original = $this->get($url)->assertOk()->getContent();
    $sheet = TemplatePresentation::forVersion($version);
    // Clave de las emisiones guardadas antes de incluir la referencia de la fuente.
    $identity = DocumentIssue::identity($version, $format, null);
    $identity['logo_fingerprint'] = hash('sha256', json_encode([
        $sheet->title, $sheet->layout, $sheet->body, $sheet->logo, TemplatePresentation::VERSION_HEADERS, $sheet->versionCells(),
    ], JSON_THROW_ON_ERROR));
    $version->kind = 'procedure';
    $legacy = DocumentExport::render($version, $original, $format);
    $previous = DocumentIssue::obtain($identity, $version->sha256, $legacy, $author->id);

    $issued = $this->get("$url/exportar/$format")->assertOk()->getContent();
    expect($issued)->not->toBe($legacy);
    $this->get("$url/exportar/$format")->assertContent($issued);
    $this->assertDatabaseCount('document_issues', 2);
    expect($previous->refresh()->verifiedBytes($version->sha256))->toBe($legacy);
    $this->get($url)->assertContent($original);
})->with(['pdf', 'docx']);
