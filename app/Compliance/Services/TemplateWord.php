<?php

namespace App\Compliance\Services;

use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\PhpWord;

/**
 * @phpstan-import-type EditorNode from RichDocument
 * @phpstan-import-type ImageAttributes from RichDocument
 */
final class TemplateWord
{
    private PhpWord $word;

    private Section $section;

    private string $accent;

    private int $listNumber = 0;

    public function __construct(private readonly TemplatePresentation $sheet)
    {
        $this->word = new PhpWord;
        $layout = $sheet->layout;
        $this->accent = substr($layout['color'], 1);
        $this->word->getDocInfo()->setCreator('Tayka GRC');
        $this->word->getDocInfo()->setTitle($sheet->title);
        $this->word->setDefaultFontName($layout['fontFamily']);
        $this->word->setDefaultFontSize($layout['fontSize']);
        $this->word->setDefaultFontColor('132932');
        $this->word->setDefaultParagraphStyle(['spaceAfter' => 160, 'lineHeight' => 1.3]);

        $style = ['paperSize' => $layout['paper'], 'orientation' => $layout['orientation'], 'headerHeight' => 160, 'footerHeight' => 160];
        foreach ($sheet->margins as $key => $pt) {
            $style['margin'.ucfirst($key)] = (int) round($pt * 20);
        }
        $this->section = $this->word->addSection($style);
    }

    public function render(): string
    {
        $this->zone('header');
        $this->zone('footer');
        $this->section->addText($this->sheet->title, [
            'size' => round($this->sheet->layout['fontSize'] * 1.65), 'color' => $this->accent, 'bold' => true,
        ], ['keepNext' => true, 'lineHeight' => 1.1, 'spaceAfter' => 220]);
        $this->versionTable();
        $this->zone('before');
        $this->blocks($this->section, $this->sheet->body);
        $this->zone('after');

        return WordDocument::bytes($this->word);
    }

    private function versionTable(): void
    {
        $width = (int) round($this->sheet->width * 20);
        $widths = TemplatePresentation::VERSION_WIDTHS;
        $table = $this->section->addTable([
            'layout' => 'fixed', 'width' => $width, 'unit' => 'dxa', 'cellMargin' => 80,
            'borderSize' => 4, 'borderColor' => 'BECFD4',
        ]);
        foreach ([TemplatePresentation::VERSION_HEADERS, ...$this->sheet->versionCells()] as $index => $row) {
            $heading = $index === 0;
            $table->addRow(null, ['cantSplit' => true, 'tblHeader' => $heading]);
            foreach ($row as $column => $text) {
                $cell = $table->addCell((int) round($width * $widths[$column] / 100), [
                    'valign' => 'center', 'bgColor' => $heading ? 'EDF5F5' : 'FFFFFF',
                ]);
                $cell->addText($text, ['name' => 'Arial', 'size' => 9, 'bold' => $heading || $column === 0], [
                    'alignment' => in_array($column, [0, 3], true) ? 'center' : 'left',
                    'keepNext' => $index <= 1, 'spaceAfter' => 0, 'lineHeight' => 1.15,
                ]);
            }
            if ($index === 1) {
                $table->addRow(null, ['cantSplit' => true]);
                $cell = $table->addCell($width, ['gridSpan' => count($widths)]);
                $cell->addText($this->sheet->contentHashLabel, ['name' => 'Arial', 'size' => 9, 'bold' => true], ['spaceAfter' => 0]);
                $cell->addText($this->sheet->contentHash, ['name' => 'Courier New', 'size' => 9], ['spaceAfter' => 0]);
            }
        }
        $this->section->addText('', ['size' => 3], ['spaceAfter' => 150]);
    }

    private function zone(string $zone): void
    {
        $logo = $this->sheet->logoAt($zone);
        $text = $this->sheet->layout[$zone];
        if ($text === '' && ! $logo) {
            return;
        }
        $container = match ($zone) {
            'header' => $this->section->addHeader(),
            'footer' => $this->section->addFooter(),
            default => $this->section,
        };
        $edge = in_array($zone, ['header', 'footer'], true);
        $maxHeight = $edge ? $this->sheet->logoHeight($zone) : null;
        $after = $this->sheet->logoFollowsText($zone);
        $column = $this->sheet->logoColumn($zone);
        $graphic = $container;
        if ($column > 0) {
            [$graphic, $container] = $this->logoCells($container, $zone, $column, $after);
        }
        if ($logo && ! $after) {
            $this->picture($graphic, $logo, $maxHeight);
        }
        if ($text !== '') {
            $style = ['size' => $edge ? 9 : round($this->sheet->layout['fontSize'] * 0.9), 'bold' => $zone === 'header'];
            $p = ['spaceAfter' => $edge ? 0 : 180, 'lineHeight' => 1.1];
            $custom = $this->sheet->layout[$zone.'Style'] ?? null;
            if ($custom) {
                $p['alignment'] = $custom['align'];
                $style = [
                    'name' => $custom['fontFamily'], 'size' => $custom['fontSize'],
                    'color' => substr($custom['color'], 1), 'bold' => $custom['bold'], 'italic' => $custom['italic'],
                ];
            }
            if ($zone === 'header' && ! $column && ! $after) {
                $p += ['borderBottomSize' => 5, 'borderBottomColor' => $this->accent, 'borderBottomSpace' => 3];
            }
            if ($zone === 'footer' && ! $column && (! $logo || $after)) {
                $p += ['borderTopSize' => 5, 'borderTopColor' => $this->accent, 'borderTopSpace' => 3];
            }
            $run = $container->addTextRun($p);
            // Solo PAGE y NUMPAGES generan campos de Word. Todo el resto se escribe como texto.
            $parts = preg_split('/(\{\{pagina\.(?:actual|total)\}\}|\R)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
            foreach ($parts as $part) {
                if ($part === '{{pagina.actual}}' || $part === '{{pagina.total}}') {
                    $field = $run->addField($part === '{{pagina.actual}}' ? 'PAGE' : 'NUMPAGES');
                    if ($custom) {
                        $field->setFontStyle($style);
                    }
                } elseif (in_array($part, ["\n", "\r", "\r\n"], true)) {
                    $run->addTextBreak();
                } else {
                    $run->addText($part, $style);
                }
            }
        }
        if ($logo && $after) {
            $this->picture($graphic, $logo, $maxHeight);
        }
    }

    /**
     * Word conserva dos columnas editables. La leyenda puede ocupar más de una línea.
     *
     * @return array{Cell, Cell}
     */
    private function logoCells(AbstractContainer $container, string $zone, float $column, bool $after): array
    {
        $width = (int) round($this->sheet->width * 20);
        $image = (int) round($column * 20);
        $border = $zone === 'header' ? 'borderBottom' : 'borderTop';
        $table = $container->addTable([
            'layout' => 'fixed', 'width' => $width, 'unit' => 'dxa', 'cellMargin' => 0,
            $border.'Size' => 5, $border.'Color' => $this->accent,
        ]);
        $table->addRow(null, ['cantSplit' => true]);
        $first = $table->addCell($after ? $width - $image : $image, ['valign' => 'center']);
        $second = $table->addCell($after ? $image : $width - $image, ['valign' => 'center']);

        return $after ? [$second, $first] : [$first, $second];
    }

    /** @param ImageAttributes $attrs */
    private function picture(AbstractContainer $container, array $attrs, ?float $height = null): void
    {
        [$bytes,$w,$h] = $this->sheet->image($attrs, $height);
        $run = $container->addTextRun(['alignment' => $attrs['align'], 'spaceAfter' => $height ? 0 : 160, 'lineHeight' => 1]);
        $run->addImage($bytes, ['width' => $w, 'height' => $h]);
    }

    /** @param EditorNode $parent */
    private function blocks(AbstractContainer $container, array $parent, int $depth = 0, ?string $list = null, bool $quote = false, bool $header = false): void
    {
        foreach ($parent['content'] ?? [] as $node) {
            $attrs = $node['attrs'] ?? [];
            switch ($node['type']) {
                case 'table':
                    $this->table($node);
                    break;
                case 'image':
                    $this->picture($container, $attrs);
                    break;
                case 'pageBreak':
                    $this->section->addPageBreak();
                    break;
                case 'horizontalRule':
                    $container->addText('', null, ['borderBottomSize' => 6, 'borderBottomColor' => $this->accent]);
                    break;
                case 'blockquote':
                    $this->blocks($container, $node, $depth, null, true, $header);
                    break;
                case 'bulletList':
                case 'orderedList':
                    $ordered = $node['type'] === 'orderedList';
                    $name = 'Lista'.(++$this->listNumber);
                    $this->word->addNumberingStyle($name, ['type' => 'singleLevel', 'levels' => [[
                        'format' => $ordered ? 'decimal' : 'bullet', 'text' => $ordered ? '%1.' : '•',
                        'start' => $attrs['start'] ?? 1, 'font' => 'Arial', 'left' => 360 * ($depth + 1), 'hanging' => 320,
                    ]]]);
                    foreach ($node['content'] as $item) {
                        $this->blocks($container, $item, $depth + 1, $name, $quote, $header);
                    }
                    break;
                case 'paragraph':
                case 'heading':
                    $alignment = $attrs['textAlign'] ?? 'left';
                    $pt = $this->sheet->layout['fontSize'];
                    $style = ['alignment' => $alignment === 'justify' ? 'both' : $alignment, 'lineHeight' => $attrs['lineHeight'] ?? ($node['type'] === 'heading' ? 1.25 : 1.5),
                        'spaceAfter' => $container === $this->section ? 150 : 0];
                    $font = $header ? ['bold' => true] : [];
                    if ($quote) {
                        $style['indentation'] = ['left' => 360];
                        $style['borderLeftSize'] = 12;
                        $style['borderLeftColor'] = $this->accent;
                        $style['borderLeftSpace'] = 8;
                    }
                    if ($node['type'] === 'heading') {
                        $style += ['keepNext' => true, 'spaceBefore' => 220, 'outlineLevel' => $attrs['level'] - 1];
                        $font += ['size' => round($pt * [1 => 1.6, 2 => 1.35, 3 => 1.15][$attrs['level']]), 'color' => $this->accent, 'bold' => true];
                    }
                    $run = $list ? $container->addListItemRun(0, $list, $style) : $container->addTextRun($style);
                    $this->text($run, $node, $font + ['name' => $this->sheet->layout['fontFamily'], 'size' => $pt]);
                    break;
            }
            $list = null;
        }
    }

    /**
     * @param  EditorNode  $node
     * @param  array{name: string, size: int|float|numeric-string, bold?: bool, color?: string}  $defaults
     */
    private function text(TextRun $run, array $node, array $defaults): void
    {
        foreach ($node['content'] ?? [] as $span) {
            if ($span['type'] === 'hardBreak') {
                $run->addTextBreak();

                continue;
            }
            $font = $defaults;
            foreach ($span['marks'] ?? [] as $mark) {
                $attrs = $mark['attrs'] ?? [];
                $font = match ($mark['type']) {
                    'bold' => ['bold' => true],
                    'italic' => ['italic' => true],
                    'underline' => ['underline' => 'single'],
                    'strike' => ['strikethrough' => true],
                    'textStyle' => array_filter([
                        'name' => $attrs['fontFamily'] ?? null, 'size' => $attrs['fontSize'] ?? null,
                        'color' => isset($attrs['color']) ? substr($attrs['color'], 1) : null,
                    ]),
                    default => throw new \UnexpectedValueException('Formato de texto no admitido.'),
                } + $font;
            }
            foreach (explode("\n", $span['text']) as $line => $value) {
                if ($line) {
                    $run->addTextBreak();
                }
                $run->addText($value, $font);
            }
        }
    }

    /** @param EditorNode $node */
    private function table(array $node): void
    {
        $width = (int) round($this->sheet->width * 20);
        $columns = array_sum(array_map(fn ($cell) => $cell['attrs']['colspan'] ?? 1, $node['content'][0]['content']));
        $border = $node['attrs']['border'] ?? 'all';
        $table = $this->section->addTable([
            'layout' => 'fixed', 'width' => $width, 'unit' => 'dxa', 'cellMargin' => 80,
            'borderSize' => $border === 'all' ? 5 : 0, 'borderColor' => '97AABC',
        ]);
        // En Word el tramo vertical se representa con una celda de continuación en cada fila.
        $pending = [];
        foreach ($node['content'] as $row) {
            $cells = $row['content'] ?? [];
            $table->addRow(null, ['tblHeader' => ($cells[0]['type'] ?? null) === 'tableHeader', 'cantSplit' => true]);
            $i = 0;
            for ($col = 0; $col < $columns; $col += $span) {
                $style = $border === 'horizontal' ? ['borderBottomSize' => 5, 'borderBottomColor' => '97AABC', 'borderTopSize' => 5, 'borderTopColor' => '97AABC'] : [];
                if (isset($pending[$col])) {
                    $span = $pending[$col]['span'];
                    $table->addCell((int) ($width * $span / $columns), $style + ['gridSpan' => $span, 'vMerge' => 'continue'])->addText('');
                    if (--$pending[$col]['rows'] === 0) {
                        unset($pending[$col]);
                    }

                    continue;
                }
                $cell = $cells[$i++];
                $span = $cell['attrs']['colspan'] ?? 1;
                $rows = $cell['attrs']['rowspan'] ?? 1;
                $header = $cell['type'] === 'tableHeader';
                if ($span > 1) {
                    $style['gridSpan'] = $span;
                }
                if ($rows > 1) {
                    $pending[$col] = ['span' => $span, 'rows' => $rows - 1];
                    $style['vMerge'] = 'restart';
                }
                if ($header) {
                    $style['bgColor'] = 'EDF5F5';
                }
                $box = $table->addCell((int) ($width * $span / $columns), $style);
                $this->blocks($box, $cell, header: $header);
            }
        }
        $this->section->addText('', ['size' => 3], ['spaceAfter' => 60]);
    }
}
