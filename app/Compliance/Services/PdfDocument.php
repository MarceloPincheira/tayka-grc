<?php

namespace App\Compliance\Services;

use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\Frame;
use Dompdf\Options;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ThematicBreak;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableSection;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
use LengthException;
use RuntimeException;

final class PdfDocument
{
    private const CSS = <<<'CSS'
        @page { margin: 76pt 60pt 65pt; }
        body { margin: 0; font: 10.5pt/1.5 "DejaVu Sans"; color: #102f3c; overflow-wrap: break-word; }
        header { position: fixed; top: -45pt; left: 0; right: 0; border-bottom: 1pt solid #b1cfcb;
            padding-bottom: 7pt; color: #08796b; font-size: 9pt; font-weight: bold; }
        .title { font-size: 21pt; line-height: 1.2; font-weight: bold; margin-bottom: 6pt; }
        .dates { font-size: 9.5pt; color: #526775; margin-bottom: 14pt; }
        h1, h2, h3, h4, h5, h6 { page-break-after: avoid; line-height: 1.25; margin: 14pt 0 6pt; font-size: 11pt; }
        h1 { color: #08796b; font-size: 16pt; }
        h2 { font-size: 14pt; }
        h3 { font-size: 12pt; }
        p, ol, ul { margin: 0 0 8pt; }
        ol, ul { padding-left: 20pt; }
        li p { margin-bottom: 3pt; }
        blockquote { margin: 8pt 0; padding-left: 12pt; border-left: 2pt solid #08796b; color: #526775; }
        pre, code { font: 9pt/1.4 "DejaVu Sans Mono"; white-space: pre-wrap; }
        table { width: 100%; table-layout: fixed; border-collapse: collapse; margin: 6pt 0 12pt; font-size: 9pt; line-height: 1.28; }
        thead tr { page-break-after: avoid; }
        th, td { padding: 5pt; vertical-align: top; border: 0.6pt solid #b8cad0; text-align: left; overflow-wrap: break-word; }
        th { background-color: #153e49; color: white; }
        tbody tr:nth-child(even) { background-color: #f1f6f7; }
        CSS;

    public function render(DocumentExport $document): string
    {
        $options = new Options;
        $options->setAllowedProtocols([]);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', $document->landscape ? 'landscape' : 'portrait');
        // Dompdf no divide una celda entre páginas. Impide entregar una tabla recortada.
        $pdf->setCallbacks([['event' => 'begin_frame', 'f' => static function (Frame $frame, Canvas $canvas): void {
            if ($frame->get_style()->display === 'table-cell') {
                $box = $frame->get_border_box();
                if ($canvas->get_height() - 55 < $box['y'] + $box['h']) {
                    throw new LengthException;
                }
            }
        }]]);
        $html = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><style>'.self::CSS.'</style></head><body>'
            .'<header>TAYKA GRC &nbsp; / &nbsp; '.htmlspecialchars($document->identity).'</header>'
            .($document->groupName !== null ? '<div>'.htmlspecialchars($document->groupName).'</div>' : '')
            .'<div class="title">'.htmlspecialchars($document->title).'</div>'
            .'<div class="dates">'.$document->dates.'</div>'.$this->blocks($document->body).'</body></html>';
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();
        $canvas = $pdf->getCanvas();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 155, $canvas->get_height() - 45,
            'Página {PAGE_NUM} de {PAGE_COUNT}', $font, 9, [0.32, 0.4, 0.46]);

        return $pdf->output() ?: throw new RuntimeException('No se pudo generar el PDF.');
    }

    private function blocks(Node $parent): string
    {
        $html = '';
        foreach ($parent->children() as $node) {
            if ($node instanceof ListBlock) {
                $data = $node->getListData();
                $ordered = $data->type === ListBlock::TYPE_ORDERED;
                $html .= $ordered ? '<ol start="'.($data->start ?? 1).'">' : '<ul>';
                foreach ($node->children() as $item) {
                    $html .= '<li>'.$this->blocks($item).'</li>';
                }
                $html .= $ordered ? '</ol>' : '</ul>';
            } elseif ($node instanceof Table) {
                $html .= $this->table($node);
            } elseif ($node instanceof BlockQuote) {
                $html .= '<blockquote>'.$this->blocks($node).'</blockquote>';
            } elseif ($node instanceof ThematicBreak) {
                $html .= '<hr>';
            } else {
                $tag = match (true) {
                    $node instanceof Heading => 'h'.$node->getLevel(),
                    $node instanceof StringContainerInterface => 'pre',
                    default => 'p',
                };
                $html .= "<$tag>".$this->text($node)."</$tag>";
            }
        }

        return $html;
    }

    private function text(Node $node): string
    {
        $html = '';
        foreach (DocumentExport::spans($node) as [$text, $style]) {
            $span = nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
            foreach (['bold' => 'strong', 'italic' => 'em', 'strikethrough' => 's', 'name' => 'code'] as $key => $tag) {
                if (isset($style[$key])) {
                    $span = "<$tag>$span</$tag>";
                }
            }
            $html .= $span;
        }

        return $html;
    }

    private function table(Table $node): string
    {
        $widths = DocumentExport::widths($node);
        $html = '<table>';
        /** @var TableSection $section */
        foreach ($node->children() as $section) {
            $tag = $section->isHead() ? 'thead' : 'tbody';
            $cellTag = $section->isHead() ? 'th' : 'td';
            $html .= "<$tag>";
            foreach ($section->children() as $row) {
                $column = 0;
                $html .= '<tr>';
                /** @var TableCell $cell */
                foreach ($row->children() as $cell) {
                    $width = round(100 * $widths[$column++], 2);
                    $align = $cell->getAlign() ?? 'left';
                    $html .= "<$cellTag style=\"width: $width%; text-align: $align\">".$this->text($cell)."</$cellTag>";
                }
                $html .= '</tr>';
            }
            $html .= "</$tag>";
        }

        return $html.'</table>';
    }
}
