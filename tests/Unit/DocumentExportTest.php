<?php

use App\Compliance\Services\DocumentExport;
use PHPUnit\Framework\Assert;
use Tests\Support\DocumentArchive;

function exportExample(): object
{
    return (object) [
        'document_id' => 41, 'number' => 3, 'kind' => 'procedure', 'current' => false, 'status' => 'draft',
        'title' => 'Revisión & cierre <interno>', 'valid_from' => '2026-05-02', 'valid_until' => '2027-03-31',
        'source_note' => 'Referencia privada de consolidación.',
    ];
}

/** @return array<string, string> */
function exportedWordParts(string $markdown): array
{
    $file = tempnam(sys_get_temp_dir(), 'prueba-');
    try {
        file_put_contents($file, DocumentExport::render(exportExample(), $markdown, 'docx'));
        $zip = new ZipArchive;
        Assert::assertTrue($zip->open($file));
        $parts = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $part = $zip->getNameIndex($i);
            if (str_ends_with($part, '.xml') || str_ends_with($part, '.rels')) {
                $xml = $zip->getFromIndex($i);
                Assert::assertTrue((new DOMDocument)->loadXML($xml, LIBXML_NONET));
                $parts[$part] = $xml;
            }
        }
        $zip->close();

        return $parts;
    } finally {
        unlink($file);
    }
}

it('exporta títulos, listas y tablas editables, con vigencia y estado de la versión en Word', function () {
    $parts = exportedWordParts(<<<'MD'
        ## Responsabilidades

        1. Verificar el **alcance**.
        2. Confirmar la revisión.

        | Tarea | Responsable |
        | --- | --- |
        | Autorizar | **Jefatura** |
        | Comprobar | Operaciones |
        MD);
    $body = $parts['word/document.xml'];
    expect($parts['word/header1.xml'])->toContain('Procedimiento 41', 'Versión 3', 'Borrador')
        ->and($parts['word/footer1.xml'])->toContain('PAGE', 'NUMPAGES')
        ->and($body)->toContain('Revisión &amp; cierre &lt;interno&gt;', '02/05/2026', '31/03/2027', 'Heading2', 'Jefatura', 'Operaciones')
        ->and($body)->toContain('<w:tbl>', '<w:tblHeader', '<w:tblBorders>', '<w:numPr>', '<w:b ')
        ->and($body)->not->toContain('**', '<w:noWrap')
        ->and(substr_count($body, '<w:tc>'))->toBe(6)
        ->and(implode('', $parts))->not->toContain(exportExample()->source_note);
});

it('identifica el inicio sin inventar una fecha final en Word sin plantilla', function () {
    $version = exportExample();
    $version->valid_until = null;
    $word = DocumentExport::render($version, 'Plan de seguimiento', 'docx');

    expect(DocumentArchive::entries($word)['word/document.xml'])
        ->toContain('Vigente desde el 02/05/2026 · Sin vencimiento');
});

it('mantiene el texto en Word sin relaciones externas ni etiquetas activas', function () {
    $parts = exportedWordParts(<<<'MD'
        [Ver guía](https://referencia.invalid/guia)

        ![Diagrama](https://imagenes.invalid/diagrama)

        <mark>Ejemplo</mark>
        MD);
    expect($parts['word/document.xml'])->toContain('Ver guía', 'Diagrama', '&lt;mark&gt;')
        ->and(implode('', $parts))->not->toContain('TargetMode="External"', 'imagenes.invalid', 'referencia.invalid', '<mark>');
});

it('pagina un PDF con encabezados y tablas sin crear enlaces ni imágenes externas', function () {
    $markdown = "# Revisión\n\n![Flujo](https://imagenes.invalid/flujo)\n\n[Plan](https://referencia.invalid/plan)\n\n"
        ."| Registro | Estado |\n| --- | --- |\n".str_repeat("| Revisión de permisos | **Pendiente** |\n", 45);
    $pdf = DocumentExport::render(exportExample(), $markdown, 'pdf');
    expect($pdf)->toStartWith('%PDF-')
        ->and($pdf)->not->toContain('/JavaScript', '/URI', '/Subtype /Image')
        ->and(preg_match_all('/\/Type\s*\/Page\b/', $pdf))->toBeGreaterThan(1);
});

it('orienta horizontalmente las tablas anchas y rechaza el exceso de columnas sin recortar datos', function () {
    $table = static fn (int $columns) => str_repeat('| Cargo ', $columns)."|\n".str_repeat('| --- ', $columns)."|\n".str_repeat('| Responsable ', $columns).'|';
    $body = exportedWordParts($table(12))['word/document.xml'];
    expect($body)->toContain('landscape')->and(substr_count($body, '<w:tc>'))->toBe(24);
    $xml = new DOMDocument;
    $xml->loadXML($body, LIBXML_NONET);
    $page = $xml->getElementsByTagName('pgSz')->item(0);
    Assert::assertInstanceOf(DOMElement::class, $page);
    Assert::assertGreaterThan((float) $page->getAttribute('w:h'), (float) $page->getAttribute('w:w'));
    foreach (['docx', 'pdf'] as $format) {
        expect(fn () => DocumentExport::render(exportExample(), $table(13), $format))->toThrow(LengthException::class);
        expect(fn () => DocumentExport::render(exportExample(), str_repeat("Línea\n", 5001), $format))->toThrow(LengthException::class);
    }
});

it('descarta el PDF si una sola celda ocuparía más de una página', function () {
    $markdown = "| Tarea | Motivo |\n| --- | --- |\n| Revisar | ".str_repeat('Comprobar el cierre. ', 180).' |';
    expect(fn () => DocumentExport::render(exportExample(), $markdown, 'pdf'))->toThrow(LengthException::class);
});
