<?php

namespace App\Compliance\Services;

use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\Frame;
use Dompdf\Options;
use LengthException;
use RuntimeException;

/**
 * Genera HTML solo desde los nodos validados, nunca desde HTML del navegador.
 *
 * @phpstan-import-type EditorNode from RichDocument
 * @phpstan-import-type ImageAttributes from RichDocument
 */
final readonly class TemplatePdf
{
    public function __construct(private TemplatePresentation $sheet) {}

    private static function family(string $name): string
    {
        return match ($name) {
            'Times New Roman' => 'DejaVu Serif',
            'Courier New' => 'DejaVu Sans Mono',
            default => 'DejaVu Sans',
        };
    }

    public function render(): string
    {
        $layout = $this->sheet->layout;
        $options = new Options;
        $options->setAllowedProtocols(['data://']);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $pdf = new Dompdf($options);
        $pdf->setPaper($layout['paper'], $layout['orientation']);
        $bottom = $this->sheet->margins['bottom'];
        $pdf->setCallbacks([['event' => 'begin_frame', 'f' => static function (Frame $frame, Canvas $canvas) use ($bottom): void {
            if ($frame->get_style()->display === 'table-cell') {
                $box = $frame->get_border_box();
                if ($canvas->get_height() - $bottom + 1 < $box['y'] + $box['h']) {
                    throw new LengthException;
                }
            }
        }]]);
        $html = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><style>'.$this->styles().'</style></head><body>'
            .$this->zone('header').$this->zone('footer')
            .'<div class="title">'.e($this->sheet->title).'</div>'.$this->versionTable().$this->zone('before')
            .$this->nodes($this->sheet->body).$this->zone('after').'</body></html>';
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        // Los contadores definitivos solo se conocen después de paginar el documento completo.
        $metrics = $pdf->getFontMetrics();
        $pdf->getCanvas()->page_script(function (int $page, int $total, Canvas $canvas) use ($layout, $metrics): void {
            foreach (['header', 'footer'] as $zone) {
                $style = $layout[$zone.'Style'] ?? [];
                $family = self::family($style['fontFamily'] ?? $layout['fontFamily']);
                $bold = $style['bold'] ?? ($zone === 'header');
                $variant = ($style['italic'] ?? false) ? ($bold ? 'bold_italic' : 'italic') : ($bold ? 'bold' : 'normal');
                $this->pageText($canvas, $metrics->getFont($family, $variant), $zone, $page, $total);
            }
        });

        return $pdf->output() ?: throw new RuntimeException('No se pudo generar el PDF.');
    }

    private function versionTable(): string
    {
        $widths = TemplatePresentation::VERSION_WIDTHS;
        $html = '<table class="versions"><thead><tr>';
        foreach (TemplatePresentation::VERSION_HEADERS as $index => $title) {
            $html .= '<th style="width:'.$widths[$index].'%">'.e($title).'</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($this->sheet->versionCells() as $index => $row) {
            $html .= '<tr>';
            foreach ($row as $value) {
                $html .= '<td>'.e($value).'</td>';
            }
            $html .= '</tr>';
            if ($index === 0) {
                $html .= '<tr><td class="source" colspan="'.count($widths).'">'
                    .e($this->sheet->contentHashLabel).'<br><span>'.e($this->sheet->contentHash).'</span></td></tr>';
            }
        }

        return $html.'</tbody></table>';
    }

    private function styles(): string
    {
        $layout = $this->sheet->layout;
        $font = self::family($layout['fontFamily']);
        $color = $layout['color'];
        $size = $layout['fontSize'];
        $m = $this->sheet->margins;

        return <<<CSS
            @page { margin: {$m['top']}pt {$m['right']}pt {$m['bottom']}pt {$m['left']}pt; }
            body { margin:0; font: {$size}pt/1.3 "$font"; color: #132932; overflow-wrap: break-word; }
            .title { font-size:1.65em; font-weight:bold; color:$color; line-height:1.1; margin:0 0 12pt; page-break-after:avoid; }
            h1, h2, h3 { page-break-after:avoid; color:$color; margin:12pt 0 6pt; }
            h1 { font-size:1.6em; } h2 { font-size:1.35em; } h3 { font-size:1.15em; }
            p, ul, ol, .picture { margin:0 0 8pt; }
            ul, ol { padding-left:20pt; } li p { margin-bottom:2pt; }
            hr { border:0; border-bottom:1pt solid $color; }
            blockquote { margin:8pt 0; padding-left:10pt; border-left:2pt solid $color; color:#456071; }
            .protected { font-size:0.9em; margin:0 0 9pt; }
            .picture { line-height:0; }
            .picture img { vertical-align:top; }
            table { width:100%; table-layout:fixed; border-collapse:collapse; margin:6pt 0 12pt; }
            th, td { vertical-align:top; padding:4pt; text-align:left; overflow-wrap:break-word; }
            th { background:#edf5f5; }
            td p, th p { margin:0; }
            .all td, .all th { border:0.7pt solid #97aabc; }
            .horizontal td, .horizontal th { border-top:0.7pt solid #97aabc; border-bottom:0.7pt solid #97aabc; }
            .versions { font:9pt/1.15 "DejaVu Sans"; }
            .versions td, .versions th { border:0.5pt solid #becfd4; vertical-align:middle; }
            .versions th { font-weight:bold; font-size:8.5pt; }
            .versions tr > :first-child, .versions tr > :nth-child(4) { text-align:center; }
            .versions td:first-child { font-weight:bold; }
            .versions tbody tr:first-child { page-break-after:avoid; }
            .versions tr > td.source:first-child { text-align:left; }
            .versions .source span { font:9pt/1.3 "DejaVu Sans Mono"; }
            CSS;
    }

    private function zone(string $zone): string
    {
        $logo = $this->sheet->logoAt($zone);
        $text = $this->sheet->layout[$zone];
        if (in_array($zone, ['header', 'footer'], true)) {
            if (! $logo) {
                return '';
            }
            $header = $zone === 'header';
            $edge = $header ? 'top' : 'bottom';
            $space = $this->sheet->margins[$edge];
            $offset = $header ? 8 - $space : $this->sheet->height + 8;
            $maxHeight = $this->sheet->logoHeight($zone);
            [,,$height] = $this->sheet->image($logo, $maxHeight);
            $free = $space - 16 - $height;
            $offset += match ($this->sheet->logoPlacement($zone)) {
                'below' => $free,
                'beside' => $free / 2,
                default => 0,
            };

            return '<div style="position:fixed;left:0;right:0;top:'.$offset.'pt">'.$this->picture($logo, $maxHeight).'</div>';
        }

        return ($logo ? $this->picture($logo) : '').($text !== '' ? '<div class="protected">'.nl2br(e($text)).'</div>' : '');
    }

    private function pageText(Canvas $canvas, string $font, string $zone, int $page, int $total): void
    {
        $layout = $this->sheet->layout;
        $text = strtr($layout[$zone], ['{{pagina.actual}}' => (string) $page, '{{pagina.total}}' => (string) $total]);
        $style = $layout[$zone.'Style'] ?? [];
        $rgb = static fn (string $color) => array_map(fn ($hex) => hexdec($hex) / 255, str_split(substr($color, 1), 2));
        $accent = $rgb($layout['color']);
        $color = isset($style['color']) ? $rgb($style['color']) : [0.07, 0.16, 0.20];
        $m = $this->sheet->margins;
        $top = $zone === 'header';
        $space = $top ? $m['top'] : $m['bottom'];
        if ($text !== '' || $this->sheet->logoAt($zone)) {
            $y = $top ? $space - 4 : $canvas->get_height() - $space + 4;
            $canvas->line($m['left'], $y, $m['left'] + $this->sheet->width, $y, $accent, 0.5);
        }
        if ($text === '') {
            return;
        }
        $height = $space - 16;
        $occupied = 0;
        $column = $this->sheet->logoColumn($zone);
        $width = $this->sheet->width - $column;
        $left = $m['left'] + ($layout['logoAlign'] === 'left' ? $column : 0);
        if (! $column && ($logo = $this->sheet->logoAt($zone))) {
            [,,$h] = $this->sheet->image($logo, $this->sheet->logoHeight($zone));
            $occupied = $h + 2;
            $height -= $occupied;
        }
        $size = $style['fontSize'] ?? 9;
        do {
            $lines = [];
            foreach (explode("\n", $text) as $paragraph) {
                $line = '';
                foreach (explode(' ', $paragraph) as $word) {
                    $expanded = trim($line.' '.$word);
                    if ($line !== '' && $canvas->get_text_width($expanded, $font, $size) > $width) {
                        $lines[] = $line;
                        $line = $word;
                    } else {
                        $line = $expanded;
                    }
                }
                $lines[] = $line;
            }
            $textHeight = count($lines) * $size * 1.3;
            if ($textHeight <= $height) {
                break;
            }
        } while (--$size >= 6);
        if ($size < 6) {
            throw new LengthException;
        }
        $start = $top ? 8 : $canvas->get_height() - $space + 8;
        $y = match ($this->sheet->logoPlacement($zone)) {
            'beside' => $start + ($height - $textHeight) / 2,
            'below' => $start,
            default => $top ? $space - $textHeight - 7 : $start + $occupied,
        };
        foreach ($lines as $line) {
            $w = $canvas->get_text_width($line, $font, $size);
            if ($w > $width) {
                throw new LengthException;
            }
            $offset = match ($style['align'] ?? 'left') {
                'right' => $width - $w,
                'center' => ($width - $w) / 2,
                default => 0,
            };
            $canvas->text($left + $offset, $y, $line, $font, $size, $color);
            $y += $size * 1.3;
        }
    }

    /** @param ImageAttributes $attrs */
    private function picture(array $attrs, ?float $height = null): string
    {
        [, $w, $h] = $this->sheet->image($attrs, $height);

        return '<div class="picture" style="text-align:'.$attrs['align'].($height !== null ? ';margin:0' : '')
            .'"><img alt="'.e($attrs['alt'] ?? '').'" src="'.e($attrs['src']).'" style="width:'.$w.'pt;height:'.$h.'pt"></div>';
    }

    /** @param EditorNode $parent */
    private function nodes(array $parent): string
    {
        $html = '';
        foreach ($parent['content'] ?? [] as $node) {
            $attrs = $node['attrs'] ?? [];
            $inner = $this->nodes($node);
            $html .= match ($node['type']) {
                'text' => $this->text($node),
                'hardBreak' => '<br>',
                'pageBreak' => '<div style="page-break-after:always"></div>',
                'horizontalRule' => '<hr>',
                'paragraph','heading' => $this->paragraph($node, $inner),
                'image' => $this->picture($attrs),
                'blockquote' => '<blockquote>'.$inner.'</blockquote>',
                'bulletList' => '<ul>'.$inner.'</ul>',
                'orderedList' => '<ol start="'.($attrs['start'] ?? 1).'">'.$inner.'</ol>',
                'listItem' => '<li>'.$inner.'</li>',
                'table' => '<table class="'.($attrs['border'] ?? 'all').'">'.$inner.'</table>',
                'tableRow' => '<tr>'.$inner.'</tr>',
                'tableCell','tableHeader' => $this->cell($node, $inner),
                default => throw new \UnexpectedValueException('Bloque no admitido.'),
            };
        }

        return $html;
    }

    /** @param EditorNode $node */
    private function cell(array $node, string $inner): string
    {
        $tag = $node['type'] === 'tableHeader' ? 'th' : 'td';
        $attrs = $node['attrs'] ?? [];

        return '<'.$tag.' colspan="'.($attrs['colspan'] ?? 1).'" rowspan="'.($attrs['rowspan'] ?? 1).'">'.$inner.'</'.$tag.'>';
    }

    /** @param EditorNode $node */
    private function paragraph(array $node, string $inner): string
    {
        $attrs = $node['attrs'] ?? [];
        $tag = $node['type'] === 'heading' ? 'h'.$attrs['level'] : 'p';
        $style = 'text-align:'.($attrs['textAlign'] ?? 'left').';line-height:'.($attrs['lineHeight'] ?? ($tag === 'p' ? 1.5 : 1.25));

        return '<'.$tag.' style="'.$style.'">'.($inner !== '' ? $inner : '&nbsp;').'</'.$tag.'>';
    }

    /** @param EditorNode $node */
    private function text(array $node): string
    {
        $html = nl2br(e($node['text']));
        foreach ($node['marks'] ?? [] as $mark) {
            $attrs = $mark['attrs'] ?? [];
            $style = match ($mark['type']) {
                'bold' => 'font-weight:bold',
                'italic' => 'font-style:italic',
                'underline' => 'text-decoration:underline',
                'strike' => 'text-decoration:line-through',
                'textStyle' => (isset($attrs['fontFamily']) ? 'font-family:'.self::family($attrs['fontFamily']).';' : '')
                    .(isset($attrs['fontSize']) ? 'font-size:'.$attrs['fontSize'].'pt;' : '')
                    .(isset($attrs['color']) ? 'color:'.$attrs['color'].';' : ''),
                default => throw new \UnexpectedValueException('Formato de texto no admitido.'),
            };
            $html = '<span style="'.$style.'">'.$html.'</span>';
        }

        return $html;
    }
}
