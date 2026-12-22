<?php

namespace App\Compliance\Services;

use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * Solo admite el esquema del editor. Ningún destino, estilo CSS o HTML viene del cliente.
 *
 * El contenido de cada nodo se valida con el mismo esquema de forma recursiva.
 *
 * @phpstan-type ImageAttributes array{src: string, align: string, width: int, alt?: string}
 * @phpstan-type Attributes array<string, string|int|float>
 * @phpstan-type EditorNode array{
 *     type: string, text?: string, attrs?: Attributes,
 *     marks?: list<array{type: string, attrs?: Attributes, ...}>, content?: list<mixed>
 * }
 */
final class RichDocument
{
    private const MAX_BYTES = 4 * 1024 * 1024;

    private const BLOCKS = ['paragraph', 'heading', 'bulletList', 'orderedList', 'blockquote', 'image', 'horizontalRule', 'pageBreak', 'table'];

    private const MARKS = ['bold', 'italic', 'underline', 'strike', 'textStyle'];

    private int $nodes = 0;

    private function __construct(private readonly string $field) {}

    /** @return EditorNode */
    public static function decode(string $json): array
    {
        try {
            $doc = strlen($json) <= self::MAX_BYTES ? json_decode($json, true, 128, JSON_THROW_ON_ERROR) : null;
        } catch (JsonException) {
            $doc = null;
        }

        return self::validated(is_array($doc) ? $doc : []);
    }

    /**
     * @param  array<array-key, mixed>  $body
     * @return EditorNode
     */
    public static function validated(array $body, string $field = 'editor_json'): array
    {
        $validator = new self($field);
        $encoded = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES, 128);
        $validator->require(is_string($encoded) && strlen($encoded) <= self::MAX_BYTES, 'El documento debe ser JSON válido de hasta 4 MiB.');

        return $validator->node($body, ['doc'], 0);
    }

    private function require(bool $ok, string $error = 'Revisa los elementos y formatos del documento.'): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$this->field => $error]);
        }
    }

    /**
     * @param  array<int, string>  $allowed
     * @return EditorNode
     */
    private function node(mixed $input, array $allowed, int $depth): array
    {
        $this->require($depth <= 16 && ++$this->nodes <= 10000 && is_array($input));
        $type = $input['type'] ?? null;
        $this->require(in_array($type, $allowed, true));
        $output = ['type' => $type];
        $attrs = $input['attrs'] ?? [];
        $this->require(is_array($attrs));
        $attrs = array_filter($attrs, fn ($value) => $value !== null);
        $this->attributes($type, $attrs);
        if ($attrs) {
            $output['attrs'] = $attrs;
        }
        $children = match ($type) {
            'doc','blockquote' => self::BLOCKS,
            'paragraph','heading' => ['text', 'hardBreak'],
            'bulletList','orderedList' => ['listItem'],
            'listItem' => ['paragraph', 'orderedList', 'bulletList'],
            'table' => ['tableRow'],
            'tableRow' => ['tableCell', 'tableHeader'],
            'tableCell','tableHeader' => ['paragraph', 'orderedList', 'bulletList'],
            default => [],
        };
        $keys = ['type', 'attrs'];
        if ($children) {
            $keys[] = 'content';
            $content = $input['content'] ?? [];
            $this->require(is_array($content) && array_is_list($content));
            $this->require($content !== [] || in_array($type, ['heading', 'paragraph', 'tableRow'], true));
            foreach ($content as $child) {
                $output['content'][] = $this->node($child, $children, $depth + 1);
            }
            if ($type === 'listItem') {
                $this->require($output['content'][0]['type'] === 'paragraph');
            }
            if ($type === 'table') {
                $this->table($output['content']);
            }
        }
        if ($type === 'text') {
            $keys[] = 'text';
            $text = $input['text'] ?? null;
            $this->require(is_string($text) && $text !== '' && self::plain($text));
            $this->require(! str_contains($text, '{{pagina.actual}}') && ! str_contains($text, '{{pagina.total}}'),
                'Usa los números de página solo en el encabezado o el pie.');
            $output['text'] = $text;
        }
        if (in_array($type, ['text', 'hardBreak'], true)) {
            $keys[] = 'marks';
            $marks = $input['marks'] ?? [];
            $this->require(is_array($marks) && array_is_list($marks) && count($marks) <= count(self::MARKS));
            $remaining = self::MARKS;
            foreach ($marks as $mark) {
                $validated = $this->node($mark, $remaining, $depth + 1);
                $remaining = array_diff($remaining, [$validated['type']]);
                $output['marks'][] = $validated;
            }
        }
        $this->require(! array_diff(array_keys($input), $keys));

        return $output;
    }

    private static function plain(string $text): bool
    {
        return ! preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F-\x{9F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $text);
    }

    /** @param array<array-key, mixed> $attrs */
    private function attributes(string $type, array $attrs): void
    {
        $accepted = match ($type) {
            'paragraph' => ['textAlign', 'lineHeight'],
            'heading' => ['level', 'textAlign', 'lineHeight'],
            'textStyle' => ['fontFamily', 'fontSize', 'color'],
            'image' => ['src', 'alt', 'width', 'align'],
            'orderedList' => ['start'],
            'table' => ['border'],
            'tableCell','tableHeader' => ['colspan', 'rowspan'],
            default => [],
        };
        $this->require(! array_diff(array_keys($attrs), $accepted));
        if ($type === 'heading') {
            $this->require(in_array($attrs['level'] ?? null, [1, 2, 3], true));
        }
        if ($type === 'image') {
            $this->require(isset($attrs['src'], $attrs['align'], $attrs['width']));
        }
        foreach ($attrs as $key => $value) {
            $this->require(match ($key) {
                'textAlign' => in_array($value, ['left', 'center', 'right', 'justify'], true),
                'lineHeight' => in_array($value, [1, 1.15, 1.5, 2], true),
                'fontFamily' => in_array($value, ['Arial', 'Times New Roman', 'Courier New'], true),
                'fontSize' => is_int($value) && $value >= 8 && $value <= 48,
                'color' => is_string($value) && preg_match('/^#[a-f0-9]{6}\z/i', $value),
                'start' => is_int($value) && $value >= 1 && $value <= 999999,
                'border' => in_array($value, ['all', 'horizontal', 'none'], true),
                'colspan','rowspan' => is_int($value) && $value >= 1 && $value <= 1000,
                'align' => in_array($value, ['left', 'center', 'right'], true),
                'width' => is_int($value) && $value >= 40 && $value <= 640,
                'alt' => is_string($value) && mb_strlen($value) <= 255 && self::plain($value),
                'src' => is_string($value) && self::png($value),
                default => true,
            }, $key === 'src' ? 'Usa una imagen PNG de hasta 1 MiB y 2048 × 2048 píxeles.' : 'El formato seleccionado no está permitido.');
        }
    }

    private static function png(string $source): bool
    {
        $prefix = 'data:image/png;base64,';
        if (! str_starts_with($source, $prefix)) {
            return false;
        }
        $data = substr($source, strlen($prefix));
        $bytes = base64_decode($data, true);
        if ($bytes === false || strlen($bytes) > 1024 * 1024 || base64_encode($bytes) !== $data || ! str_ends_with($bytes, "IEND\xaeB\x60\x82")) {
            return false;
        }
        $size = @getimagesizefromstring($bytes);

        return $size && $size[2] === IMAGETYPE_PNG && max($size[0], $size[1]) <= 2048 && @imagecreatefromstring($bytes) !== false;
    }

    /** @param list<EditorNode> $rows */
    private function table(array $rows): void
    {
        $width = null;
        $occupied = [];
        $cells = 0;
        foreach ($rows as $index => $row) {
            $column = 0;
            foreach ($row['content'] ?? [] as $cell) {
                $cols = $cell['attrs']['colspan'] ?? 1;
                $height = $cell['attrs']['rowspan'] ?? 1;
                $cells += $cols * $height;
                while (isset($occupied[$index][$column])) {
                    $column++;
                }
                $this->require($column + $cols <= 12 && $cells <= 1000 && $index + $height <= count($rows), 'La tabla admite hasta 12 columnas y 1000 celdas.');
                for ($y = $index; $y < $index + $height; $y++) {
                    for ($x = $column; $x < $column + $cols; $x++) {
                        $this->require(! isset($occupied[$y][$x]));
                        $occupied[$y][$x] = true;
                    }
                }
                $column += $cols;
            }
            $width ??= $column;
            $this->require($width > 0 && count($occupied[$index] ?? []) === $width);
        }
    }
}
