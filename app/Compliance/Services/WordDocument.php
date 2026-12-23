<?php

namespace App\Compliance\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ThematicBreak;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableSection;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Writer\Word2007;
use RuntimeException;

final class WordDocument
{
    private PhpWord $word;

    private Section $section;

    private int $width;

    public function render(DocumentExport $document, ?DocumentLogo $logo = null): string
    {
        $this->word = new PhpWord;
        $this->word->getDocInfo()->setCreator('Tayka GRC');
        $this->word->getDocInfo()->setTitle($document->title);
        $this->word->setDefaultFontName('Arial');
        $this->word->setDefaultFontSize(11);
        $this->word->setDefaultFontColor('102F3C');
        $this->word->setDefaultParagraphStyle(['spaceAfter' => 140, 'lineHeight' => 1.15]);
        foreach ([22, 17, 14, 12, 11, 11, 11] as $depth => $size) {
            $this->word->addTitleStyle($depth, [
                'size' => $size, 'color' => $depth === 1 ? '08796B' : '102F3C', 'bold' => true,
            ], ['spaceBefore' => $depth ? 240 : 0, 'spaceAfter' => 120, 'keepNext' => true]);
        }
        $this->width = $document->landscape ? 14400 : 9500;
        $this->section = $this->word->addSection([
            'paperSize' => 'A4',
            'orientation' => $document->landscape ? 'landscape' : 'portrait',
            'marginLeft' => 1200, 'marginRight' => 1200, 'marginTop' => 1480, 'marginBottom' => 1300,
        ]);
        $this->section->addHeader()->addText('TAYKA GRC        /        '.$document->identity,
            ['bold' => true, 'size' => 9, 'color' => '08796B'],
            ['borderBottomSize' => 6, 'borderBottomColor' => 'B1CFCB', 'borderBottomSpace' => 7]);
        $this->section->addFooter()->addPreserveText('Página {PAGE} de {NUMPAGES}',
            ['size' => 9, 'color' => '526775'], ['alignment' => 'right']);
        if ($logo) {
            // PhpWord expresa la imagen en puntos. La referencia de la vista previa es de 96 px por pulgada.
            $this->section->addImage($logo->png, [
                'alignment' => $logo->alignment, 'width' => $logo->width * 72 / 96, 'height' => $logo->height * 72 / 96,
            ]);
        }
        if ($document->groupName !== null) {
            $this->section->addText($document->groupName, ['size' => 10, 'color' => '526775'], ['keepNext' => true]);
        }
        $this->section->addTitle($document->title, 0);
        $this->section->addText($document->dates, ['size' => 10, 'color' => '526775'], ['spaceAfter' => 220, 'keepNext' => true]);
        $this->blocks($document->body);

        return self::bytes($this->word);
    }

    public static function bytes(PhpWord $word): string
    {
        // No persistir una copia sin cifrar en el almacenamiento de la aplicación.
        $file = tempnam(sys_get_temp_dir(), 'tayka-');
        if ($file === false) {
            throw new RuntimeException('No se pudo preparar el documento.');
        }
        $escaping = Settings::isOutputEscapingEnabled();
        try {
            Settings::setOutputEscapingEnabled(true);
            (new Word2007($word))->save($file);

            return file_get_contents($file) ?: throw new RuntimeException('No se pudo leer el documento.');
        } finally {
            Settings::setOutputEscapingEnabled($escaping);
            unlink($file);
        }
    }

    private function blocks(Node $container, int $depth = 0, ?string $list = null, bool $quote = false): void
    {
        foreach ($container->children() as $node) {
            if ($node instanceof Table) {
                $this->table($node);
            } elseif ($node instanceof ListBlock) {
                $data = $node->getListData();
                $ordered = $data->type === ListBlock::TYPE_ORDERED;
                $name = 'Lista'.spl_object_id($node);
                $this->word->addNumberingStyle($name, ['type' => 'singleLevel', 'levels' => [[
                    'format' => $ordered ? 'decimal' : 'bullet', 'text' => $ordered ? '%1.' : '•',
                    'start' => $data->start ?? 1, 'font' => 'Arial', 'left' => 360 * ($depth + 1), 'hanging' => 320,
                ]]]);
                foreach ($node->children() as $item) {
                    $this->blocks($item, $depth + 1, $name, $quote);
                }
            } elseif ($node instanceof BlockQuote) {
                $this->blocks($node, $depth, null, true);
            } elseif ($node instanceof Heading) {
                $run = new TextRun;
                $this->text($run, $node);
                $this->section->addTitle($run, $node->getLevel());
            } elseif ($node instanceof ThematicBreak) {
                $this->section->addText('', null, ['borderBottomSize' => 6, 'borderBottomColor' => 'BBCDD1']);
            } else {
                $run = $list ? $this->section->addListItemRun(0, $list, ['spaceAfter' => 80])
                    : $this->section->addTextRun(['indentation' => ['left' => $quote ? 360 : 360 * $depth]]);
                $this->text($run, $node, $node instanceof StringContainerInterface ? ['name' => 'Courier New', 'size' => 10]
                    : ($quote ? ['italic' => true, 'color' => '526775'] : []));
            }
            $list = null;
        }
    }

    /** @param array<string, scalar> $style */
    private function text(TextRun $run, Node $node, array $style = []): void
    {
        foreach (DocumentExport::spans($node, $style) as [$text, $font]) {
            foreach (explode("\n", $text) as $line => $part) {
                if ($line) {
                    $run->addTextBreak();
                }
                if ($part !== '') {
                    $run->addText($part, $font ?: null);
                }
            }
        }
    }

    private function table(Table $node): void
    {
        $widths = DocumentExport::widths($node);
        $table = $this->section->addTable([
            'layout' => 'fixed', 'width' => $this->width, 'unit' => 'dxa', 'cellMargin' => 100,
            'borderSize' => 5, 'borderColor' => 'B8CAD0',
        ]);
        $index = 0;
        /** @var TableSection $section */
        foreach ($node->children() as $section) {
            $header = $section->isHead();
            foreach ($section->children() as $row) {
                $table->addRow(null, ['tblHeader' => $header, 'cantSplit' => true]);
                $column = 0;
                /** @var TableCell $cell */
                foreach ($row->children() as $cell) {
                    $box = $table->addCell((int) ($this->width * $widths[$column++]), [
                        'noWrap' => false,
                        'bgColor' => $header ? '153E49' : ($index % 2 ? 'FFFFFF' : 'F1F6F7'),
                    ]);
                    $run = $box->addTextRun(['alignment' => $cell->getAlign() ?? 'left', 'spaceAfter' => 0, 'keepNext' => $header]);
                    $this->text($run, $cell, ['size' => 10, 'bold' => $header, 'color' => $header ? 'FFFFFF' : '102F3C']);
                }
                $index++;
            }
        }
        $this->section->addText('', ['size' => 3], ['spaceAfter' => 60]);
    }
}
