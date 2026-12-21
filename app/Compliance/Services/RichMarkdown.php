<?php

namespace App\Compliance\Services;

/**
 * La fuente contiene el texto alternativo. Solo la descarga compuesta incrusta los PNG.
 *
 * @phpstan-import-type EditorNode from RichDocument
 * @phpstan-import-type ImageAttributes from RichDocument
 */
final readonly class RichMarkdown
{
    private function __construct(private bool $images) {}

    /** @param EditorNode $body */
    public static function render(array $body, bool $images = false): string
    {
        return (new self($images))->block($body);
    }

    /** @param EditorNode $node */
    private function block(array $node): string
    {
        $attrs = $node['attrs'] ?? [];
        $children = $node['content'] ?? [];

        return match ($node['type']) {
            'heading' => str_repeat('#', $attrs['level']).' '.$this->inline($children),
            'paragraph' => $this->inline($children),
            'blockquote' => '> '.str_replace("\n", "\n> ", $this->blocks($children)),
            'orderedList' => $this->items($children, $attrs['start'] ?? 1),
            'bulletList' => $this->items($children, null),
            'table' => $this->table($children),
            'image' => $this->image($attrs),
            'horizontalRule','pageBreak' => '---',
            default => $this->blocks($children),
        };
    }

    /** @param list<EditorNode> $children */
    private function blocks(array $children): string
    {
        return implode("\n\n", array_map($this->block(...), $children));
    }

    /** @param list<EditorNode> $children */
    private function inline(array $children): string
    {
        $line = '';
        foreach ($children as $child) {
            if ($child['type'] === 'hardBreak') {
                $line .= "  \n";

                continue;
            }
            $text = self::escape($child['text']);
            $content = trim($text);
            if ($content === '') {
                $line .= $text;

                continue;
            }
            // Los delimitadores deben quedar junto al texto, incluso cuando la selección termina en un espacio.
            $offset = strlen($text) - strlen(ltrim($text));
            $line .= substr($text, 0, $offset);
            foreach ($child['marks'] ?? [] as $mark) {
                $token = match ($mark['type']) {
                    'bold' => '**','italic' => '*','strike' => '~~',default => '',
                };
                $content = $token.$content.$token;
            }
            $line .= $content.substr($text, strlen(rtrim($text)));
        }

        return $line;
    }

    private static function escape(string $value): string
    {
        return addcslashes(htmlspecialchars($value, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'), '\\*_~[]|`');
    }

    /** @param list<EditorNode> $items */
    private function items(array $items, ?int $start): string
    {
        $lines = [];
        foreach ($items as $index => $item) {
            $prefix = $start === null ? '- ' : ($start + $index).'. ';
            $lines[] = $prefix.str_replace("\n", "\n".str_repeat(' ', strlen($prefix)), $this->block($item));
        }

        return implode("\n", $lines);
    }

    /** @param ImageAttributes $attrs */
    private function image(array $attrs): string
    {
        $alt = ($attrs['alt'] ?? '') ?: 'Imagen';
        if (! $this->images) {
            return self::escape($alt);
        }

        return sprintf('<p align="%s"><img src="%s" alt="%s" width="%d"></p>', e($attrs['align']), e($attrs['src']), e($alt), $attrs['width']);
    }

    /** @param list<EditorNode> $rows */
    private function table(array $rows): string
    {
        // Markdown no tiene celdas combinadas. Las posiciones cubiertas quedan vacías.
        $grid = [];
        foreach ($rows as $i => $row) {
            $column = 0;
            foreach ($row['content'] ?? [] as $cell) {
                while (isset($grid[$i][$column])) {
                    $column++;
                }
                $width = $cell['attrs']['colspan'] ?? 1;
                $height = $cell['attrs']['rowspan'] ?? 1;
                for ($y = $i; $y < $i + $height; $y++) {
                    for ($x = $column; $x < $column + $width; $x++) {
                        $grid[$y][$x] = '';
                    }
                }
                $grid[$i][$column] = preg_replace('/\R+/', '<br>', $this->block($cell));
                $column += $width;
            }
        }
        $lines = [];
        foreach ($grid as $i => $columns) {
            ksort($columns);
            $lines[] = '| '.implode(' | ', $columns).' |';
            if ($i === 0) {
                $lines[] = '|'.str_repeat(' --- |', count($columns));
            }
        }

        return implode("\n", $lines);
    }
}
