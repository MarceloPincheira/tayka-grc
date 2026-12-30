<?php

use App\Compliance\Services\RichMarkdown;
use App\Compliance\Services\WordTranscription;
use Tests\TestCase;

uses(TestCase::class);

/** @param array<string,string> $parts */
function transcriptionWordPackage(string $body, array $parts = []): string
{
    $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
    $tmp = tmpfile();
    $path = stream_get_meta_data($tmp)['uri'];
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', "<w:document $ns><w:body>$body</w:body></w:document>");
    foreach ($parts as $name => $xml) {
        $zip->addFromString('word/'.$name, str_replace('NS_HERE', $ns, $xml));
    }
    $zip->close();
    $bytes = file_get_contents($path);
    fclose($tmp);

    return $bytes;
}

function transcriptionWordItem(string $text, int $level = 0, int $num = 1, bool $bold = false): string
{
    $mark = $bold ? '<w:rPr><w:b/></w:rPr>' : '';

    return "<w:p><w:pPr><w:numPr><w:ilvl w:val=\"$level\"/><w:numId w:val=\"$num\"/></w:numPr></w:pPr><w:r>$mark<w:t>$text</w:t></w:r></w:p>";
}

it('recupera jerarquía, énfasis y franjas sin interpretar instrucciones, vínculos ni texto eliminado', function () {
    $bytes = transcriptionWordPackage(<<<'XML'
        <w:p><w:pPr><w:pStyle w:val="Heading2"/></w:pPr><w:r><w:t>Tareas</w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>1. Revisión</w:t></w:r></w:p>
        <w:p><w:pPr><w:jc w:val="center"/></w:pPr>
            <w:r><w:rPr><w:i/><w:b w:val="0"/><w:u w:val="single"/></w:rPr><w:t>Texto</w:t><w:br/></w:r>
            <w:hyperlink w:anchor="oculto"><w:r><w:t>Etiqueta</w:t></w:r></w:hyperlink>
            <w:del><w:r><w:delText>Descartado</w:delText></w:r></w:del>
            <w:r><w:instrText>INCLUDETEXT oculto</w:instrText></w:r>
        </w:p>
        <w:sectPr xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
          <w:headerReference r:id="h"/><w:footerReference r:id="f"/>
        </w:sectPr>
        XML, [
        '_rels/document.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="h" Target="header3.xml"/><Relationship Id="f" Target="footer1.xml"/></Relationships>',
        'header3.xml' => '<w:hdr NS_HERE><w:tbl><w:tr><w:tc><w:p><w:r><w:t>Cabecera</w:t></w:r></w:p></w:tc></w:tr></w:tbl></w:hdr>',
        'header2.xml' => '<w:hdr NS_HERE><w:p><w:r><w:t>Huérfano</w:t></w:r></w:p></w:hdr>',
        'footer1.xml' => '<w:ftr NS_HERE><w:p><w:r><w:t>Distribución</w:t></w:r></w:p></w:ftr>',
    ]);
    $doc = WordTranscription::extract($bytes);
    expect($doc)->not->toBeNull();
    $blocks = $doc['body']['content'];
    expect($doc['header'])->toBe('Cabecera')->and($doc['footer'])->toBe('Distribución')
        ->and(array_column($blocks, 'type'))->toBe(['heading', 'heading', 'paragraph'])
        ->and($blocks[0]['attrs']['level'])->toBe(2)
        ->and($blocks[1]['attrs']['level'])->toBe(1)
        ->and($blocks[2]['attrs']['textAlign'])->toBe('center')
        ->and(array_column($blocks[2]['content'][0]['marks'], 'type'))->toEqualCanonicalizing(['italic', 'underline'])
        ->and($blocks[2]['content'][1]['type'])->toBe('hardBreak')
        ->and(RichMarkdown::render($doc['body']))->toContain('Etiqueta');
    expect(RichMarkdown::render($doc['body']))->not->toContain('Cabecera', 'oculto', 'Descartado');
});

it('distingue los títulos numerados, combina celdas y conserva los párrafos y listas anidadas dentro de una tabla', function () {
    $items = transcriptionWordItem('Primero').transcriptionWordItem('Detalle', 1).transcriptionWordItem('Segundo');
    $bytes = transcriptionWordPackage(transcriptionWordItem('Decisiones', 0, 2, true).<<<XML
        <w:sdt><w:sdtContent>
          <w:tbl>
            <w:tr><w:trPr><w:tblHeader w:val="0"/></w:trPr>
              <w:tc><w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Tipo</w:t></w:r></w:p></w:tc>
              <w:tc><w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Datos</w:t></w:r></w:p></w:tc>
            </w:tr>
            <w:tr><w:tc><w:tcPr><w:gridSpan w:val="2"/></w:tcPr>
              <w:p><w:r><w:t>Antes</w:t></w:r></w:p>$items<w:p><w:r><w:t>Después</w:t></w:r></w:p>
            </w:tc></w:tr>
            <w:tr><w:tc><w:tcPr><w:vMerge w:val="restart"/></w:tcPr><w:p><w:r><w:t>Fase</w:t></w:r></w:p></w:tc><w:tc><w:p/></w:tc></w:tr>
            <w:tr><w:tc><w:tcPr><w:vMerge/></w:tcPr><w:p/></w:tc><w:tc><w:p><w:r><w:t>Cierre</w:t></w:r></w:p></w:tc></w:tr>
          </w:tbl>
        </w:sdtContent></w:sdt>
        XML, [
        'numbering.xml' => <<<'XML'
            <w:numbering NS_HERE>
              <w:abstractNum w:abstractNumId="5"><w:lvl w:ilvl="0"><w:numFmt w:val="bullet"/></w:lvl><w:lvl w:ilvl="1"><w:numFmt w:val="bullet"/></w:lvl></w:abstractNum>
              <w:abstractNum w:abstractNumId="6"><w:lvl w:ilvl="0"><w:numFmt w:val="decimal"/><w:start w:val="3"/></w:lvl></w:abstractNum>
              <w:num w:numId="1"><w:abstractNumId w:val="5"/></w:num>
              <w:num w:numId="2"><w:abstractNumId w:val="6"/></w:num>
            </w:numbering>
            XML,
    ]);
    $doc = WordTranscription::extract($bytes);
    expect($doc)->not->toBeNull();
    [$title, $table] = $doc['body']['content'];
    $rows = $table['content'];
    $cell = $rows[1]['content'][0];
    $list = $cell['content'][1];
    expect($title['type'])->toBe('heading')
        ->and(RichMarkdown::render($doc['body']))->toContain('3. ', 'Decisiones', 'Antes', 'Detalle', 'Después', 'Cierre')
        ->and($rows)->toHaveCount(4)
        ->and($rows[0]['content'][0]['type'])->toBe('tableHeader')
        ->and($cell['type'])->toBe('tableCell')
        ->and($cell['attrs']['colspan'])->toBe(2)
        ->and(array_column($cell['content'], 'type'))->toBe(['paragraph', 'bulletList', 'paragraph'])
        ->and($list['content'])->toHaveCount(2)
        ->and($list['content'][0]['content'][1]['type'])->toBe('bulletList')
        ->and($rows[2]['content'][0]['attrs']['rowspan'])->toBe(2)
        ->and($rows[3]['content'])->toHaveCount(1);
});

it('respeta una lista decimal y no asigna cabeceras a una fila de datos sin énfasis', function () {
    $bytes = transcriptionWordPackage(transcriptionWordItem('Leer').transcriptionWordItem('Registrar')
        .'<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Final</w:t></w:r></w:p></w:tc></w:tr></w:tbl>', [
            'numbering.xml' => '<w:numbering NS_HERE><w:abstractNum w:abstractNumId="1"><w:lvl w:ilvl="0"><w:numFmt w:val="decimal"/></w:lvl></w:abstractNum><w:num w:numId="1"><w:abstractNumId w:val="1"/><w:lvlOverride w:ilvl="0"><w:startOverride w:val="7"/></w:lvlOverride></w:num></w:numbering>',
        ]);
    [$list, $table] = WordTranscription::extract($bytes)['body']['content'];
    expect($list['type'])->toBe('orderedList')->and($list['attrs']['start'])->toBe(7)
        ->and($list['content'])->toHaveCount(2)
        ->and($table['content'][0]['content'][0]['type'])->toBe('tableCell');
});

it('deja al conversor compatible los originales inválidos, imágenes sin texto, entidades o tablas fuera del esquema', function () {
    $row = '<w:tc><w:p><w:r><w:t>Celda</w:t></w:r></w:p></w:tc>';
    $source = '<w:p><w:r><w:t>Texto</w:t></w:r></w:p>';
    $entity = '<!DOCTYPE test [<!ENTITY x "Contenido">]><w:numbering NS_HERE/>';
    expect(WordTranscription::extract('archivo inválido'))->toBeNull()
        ->and(WordTranscription::extract(transcriptionWordPackage('<w:p><w:r><w:drawing/></w:r></w:p>')))->toBeNull()
        ->and(WordTranscription::extract(transcriptionWordPackage($source, ['numbering.xml' => $entity])))->toBeNull()
        ->and(WordTranscription::extract(transcriptionWordPackage('<w:tbl><w:tr>'.str_repeat($row, 13).'</w:tr></w:tbl>')))->toBeNull()
        ->and(WordTranscription::extract(transcriptionWordPackage('<w:p>')))->toBeNull()
        ->and(WordTranscription::extract(transcriptionWordPackage(str_repeat($source, 120000))))->toBeNull();
});
