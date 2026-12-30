<?php

namespace App\Compliance\Services;

use App\Compliance\Services\Word\WordElement;
use App\Compliance\Services\Word\WordNumbering;
use App\Compliance\Services\Word\WordPackage;
use App\Compliance\Services\Word\WordParagraph;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

/** @phpstan-import-type EditorNode from RichDocument */
final readonly class WordTranscription
{
    private function __construct(private WordNumbering $numbers) {}

    /** @return array{body:EditorNode,header:string,footer:string}|null */
    public static function extract(string $bytes): ?array
    {
        try {
            [$source, $numbering, $headers, $footers] = WordPackage::read($bytes);
            $reader = new self(new WordNumbering($numbering));
            $blocks = $reader->blocks($source);
            if (! $blocks) {
                return null;
            }
            $body = RichDocument::validated(['type' => 'doc', 'content' => $blocks]);

            return ['body' => $body, 'header' => self::bandText($headers), 'footer' => self::bandText($footers)];
        } catch (UnexpectedValueException|ValidationException) {
            // Los documentos sin representación segura conservan el conversor de texto.
            return null;
        }
    }

    /** @param list<WordElement> $parts */
    private static function bandText(array $parts): string
    {
        $lines = [];
        foreach ($parts as $part) {
            foreach ($part->getElementsByTagNameNS(WordElement::NS, 'p') as $node) {
                if ($node instanceof WordElement) {
                    $line = (new WordParagraph($node))->text();
                    if ($line !== '') {
                        $lines[] = $line;
                    }
                }
            }
        }

        return implode("\n", $lines);
    }

    /** @return list<array<string,mixed>> */
    private function blocks(WordElement $container): array
    {
        $insideCell = $container->localName === 'tc';
        $blocks = [];
        $previous = null;
        foreach ($container->visible() as $node) {
            if ($node->localName === 'tbl') {
                if ($insideCell) {
                    throw new UnexpectedValueException;
                }
                $blocks[] = $this->table($node);
                $previous = null;

                continue;
            }
            if ($node->localName !== 'p') {
                continue;
            }
            $paragraph = new WordParagraph($node);
            if ($paragraph->text() === '') {
                continue;
            }
            $number = $this->numbers->next($node->child('pPr')?->child('numPr'));
            $block = $paragraph->block($insideCell, $number);
            if ($number && $block['type'] === 'paragraph') {
                WordNumbering::append($blocks, $block, $number, $previous === $number['id']);
                $previous = $number['id'];
            } else {
                $blocks[] = $block;
                $previous = null;
            }
        }

        return $blocks;
    }

    /** @return array<string,mixed> */
    private function table(WordElement $table): array
    {
        $rows = [];
        $active = [];
        foreach ($table->visible() as $row) {
            if ($row->localName !== 'tr') {
                continue;
            }
            $cells = [];
            $column = 0;
            $merged = [];
            foreach ($row->visible() as $cell) {
                if ($cell->localName !== 'tc') {
                    continue;
                }
                $props = $cell->child('tcPr');
                $width = (int) ($props?->value('gridSpan') ?? 1);
                $merge = $props?->value('vMerge');
                $content = $this->blocks($cell);
                if ($merge === '' || $merge === 'continue') {
                    // Una celda de continuación no agrega otra posición a la fila.
                    if (! isset($active[$column]) || $content) {
                        throw new UnexpectedValueException;
                    }
                    [$y, $x, $span] = $active[$column];
                    if ($span !== $width) {
                        throw new UnexpectedValueException;
                    }
                    $rows[$y]['content'][$x]['attrs']['rowspan']++;
                    $merged[$column] = $active[$column];
                } else {
                    if ($merge === 'restart') {
                        $merged[$column] = [count($rows), count($cells), $width];
                    }
                    $cells[] = [
                        'type' => 'tableCell',
                        'attrs' => ['colspan' => $width, 'rowspan' => 1],
                        'content' => $content ?: [['type' => 'paragraph']],
                    ];
                }
                $column += $width;
            }
            if ($row->child('trPr')?->enabled('tblHeader') || self::emphasized($cells)) {
                foreach ($cells as $index => $cell) {
                    $cells[$index]['type'] = 'tableHeader';
                }
            }
            $active = $merged;
            $rows[] = ['type' => 'tableRow', 'content' => $cells];
        }

        return ['type' => 'table', 'content' => $rows];
    }

    /** @param list<array<string,mixed>> $cells */
    private static function emphasized(array $cells): bool
    {
        // Algunos editores omiten tblHeader incluso en las filas de títulos intermedios.
        foreach ($cells as $cell) {
            if (count($cell['content']) !== 1 || empty($cell['content'][0]['content'])) {
                return false;
            }
            foreach ($cell['content'][0]['content'] as $inline) {
                if (! in_array('bold', array_column($inline['marks'] ?? [], 'type'), true)) {
                    return false;
                }
            }
        }

        return $cells !== [];
    }
}
