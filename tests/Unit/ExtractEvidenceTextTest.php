<?php

use App\Compliance\Services\ExtractDocumentText;
use App\Compliance\Services\ExtractEvidenceText;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Writer\Word2007;
use Tests\Support\SyntheticEvidence;
use Tests\TestCase;

uses(TestCase::class);

it('lee páginas digitales y escaneadas del mismo PDF sin modificar los bytes', function () {
    $bytes = SyntheticEvidence::mixedPdf();
    $before = hash('sha256', $bytes);
    $pages = app(ExtractEvidenceText::class)->extract('application/pdf', $bytes);
    expect($pages)->toHaveCount(2)
        ->and(array_column($pages, 'page'))->toBe([1, 2])
        ->and(array_column($pages, 'method'))->toBe(['text', 'ocr'])
        ->and($pages[0]['text'])->toContain('Registro digital de pruebas')
        ->and($pages[1]['text'])->toContain('RESPALDO DIARIO VERIFICADO')
        ->and(hash('sha256', $bytes))->toBe($before);
});

it('reconoce una captura con el motor local en español', function (string $mime) {
    $bytes = SyntheticEvidence::image(jpeg: $mime === 'image/jpeg');
    expect(app(ExtractEvidenceText::class)->extract($mime, $bytes))->toBe([
        ['page' => 1, 'text' => 'RESPALDO DIARIO VERIFICADO', 'method' => 'ocr'],
    ]);
})->with(['image/png', 'image/jpeg']);

it('lee texto y CSV como una unidad sin evaluar las celdas', function (string $mime) {
    $text = "Día,Resultado\nlunes,=3+5";
    expect(app(ExtractEvidenceText::class)->extract($mime, "\xEF\xBB\xBF".$text."\n"))->toBe([
        ['page' => 1, 'text' => $text, 'method' => 'text'],
    ]);
})->with(['text/plain', 'text/csv']);

it('lee Word sin recuperar vínculos externos', function () {
    $word = new PhpWord;
    $word->addSection()->addLink('https://example.invalid/oculto', 'Copia de respaldo');
    ob_start();
    (new Word2007($word))->save('php://output');
    $bytes = ob_get_clean();
    $pages = app(ExtractEvidenceText::class)->extract(ExtractDocumentText::DOCX, $bytes);
    expect($pages)->toBe([['page' => 1, 'text' => 'Copia de respaldo', 'method' => 'text']]);
});

it('conserva el número de hoja de Excel y omite el código de las fórmulas', function () {
    $book = new Spreadsheet;
    $book->getActiveSheet()->setCellValue('A1', 'Cifrado de discos')->setCellValue('A2', '=34+56');
    $book->createSheet();
    $book->createSheet()->setCellValue('A1', 'Revisión de accesos')->setCellValue('B1', 93);
    ob_start();
    (new Xlsx($book))->setPreCalculateFormulas(false)->save('php://output');
    $bytes = ob_get_clean();
    $pages = app(ExtractEvidenceText::class)->extract('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $bytes);
    expect(array_column($pages, 'page'))->toBe([1, 3])
        ->and(array_column($pages, 'method'))->toBe(['text', 'text'])
        ->and($pages[0]['text'])->toContain('Cifrado de discos')
        ->and($pages[1]['text'])->toContain('Revisión de accesos', '93');
    expect($pages[0]['text'])->not->toContain('34+56');
});

it('rechaza la versión completa al exceder los límites o si no hay lectura y oculta los diagnósticos', function () {
    $reader = app(ExtractEvidenceText::class);
    $pdf = new Dompdf;
    $pdf->loadHtml(str_repeat('<p style="page-break-after: always">Informe</p>', 41));
    $pdf->render();
    $tooManyPixels = substr_replace(SyntheticEvidence::image(), pack('NN', 14000, 12000), 16, 8);
    foreach ([
        ['application/pdf', $pdf->output()],
        ['application/pdf', '%PDF-1.4 DATO RESERVADO'],
        ['image/png', $tooManyPixels],
        ['image/jpeg', SyntheticEvidence::image('')],
        ['image/png', SyntheticEvidence::image('')],
        ['text/plain', str_repeat('a', 262145)],
        ['text/plain', " \t\n "],
        ['text/plain', "Texto\x00binario"],
        ['text/csv', "DATO RESERVADO\xFE"],
        ['application/octet-stream', 'DATO RESERVADO'],
        ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'DATO RESERVADO'],
        ['application/pdf', str_repeat('a', 10485761)],
    ] as [$mime, $bytes]) {
        try {
            $reader->extract($mime, $bytes);
            test()->fail('Debe rechazar una evidencia inválida.');
        } catch (RuntimeException $e) {
            expect($e->getMessage())->toBe('No se pudo extraer el texto de la evidencia.')
                ->and($e->getPrevious())->toBeNull();
        }
    }
});
