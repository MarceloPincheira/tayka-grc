<?php

namespace App\Compliance\Services\Word;

/** @phpstan-import-type Numbering from WordNumbering */
final class WordParagraph
{
    /** @var list<array<string,mixed>> */
    private array $inlines = [];

    private string $text = '';

    private bool $bold = true;

    public function __construct(private WordElement $paragraph)
    {
        foreach ($paragraph->visible() as $run) {
            $properties = $run->child('rPr');
            if ($run->localName !== 'r' || $properties?->enabled('vanish')) {
                continue;
            }
            $marks = [];
            foreach (['b' => 'bold', 'i' => 'italic', 'u' => 'underline', 'strike' => 'strike'] as $key => $type) {
                if ($properties?->enabled($key)) {
                    $marks[] = ['type' => $type];
                }
            }
            foreach ($run->elements('t', 'tab', 'br', 'cr', 'noBreakHyphen') as $node) {
                $value = match ($node->localName) {
                    't' => $node->textContent, 'tab' => "\t", 'noBreakHyphen' => '‑', default => "\n",
                };
                if ($value === '') {
                    continue;
                }
                $this->text .= $value;
                if ($value === "\n") {
                    $this->inlines[] = ['type' => 'hardBreak'];

                    continue;
                }
                if (trim($value) !== '' && ! $properties?->enabled('b')) {
                    $this->bold = false;
                }
                $last = array_key_last($this->inlines);
                if (isset($this->inlines[$last]['text']) && ($this->inlines[$last]['marks'] ?? []) === $marks) {
                    $this->inlines[$last]['text'] .= $value;
                } else {
                    $this->inlines[] = ['type' => 'text', 'text' => $value, 'marks' => $marks];
                }
            }
        }
    }

    public function text(): string
    {
        return trim($this->text);
    }

    /** @param  Numbering|null  $number */
    private function heading(?array $number): ?int
    {
        $properties = $this->paragraph->child('pPr');
        $style = $properties?->value('pStyle') ?? '';
        $outline = $properties?->value('outlineLvl');
        if ($outline !== null && (int) $outline < 9) {
            return min(3, (int) $outline + 1);
        }
        if (preg_match('/^(?:heading|title|t[ií]tulo)\s*([0-9])?$/iu', $style, $match)) {
            return min(3, (int) ($match[1] ?? 1));
        }
        if (! $this->bold || mb_strlen($this->text) > 240) {
            return null;
        }
        if (preg_match('/^(\d+(?:\.\d+)*)(?:[.)])?\s+\p{L}/u', $this->text(), $label)) {
            return min(3, substr_count($label[1], '.') + 1);
        }
        if ($number && $number['type'] === 'orderedList' && $number['level'] === 0
            && ($number['start'] > 1 || mb_strtoupper($this->text) === $this->text)) {
            return 1;
        }

        return null;
    }

    /**
     * @param  Numbering|null  $number
     * @return array<string,mixed>
     */
    public function block(bool $insideCell, ?array $number): array
    {
        $level = $insideCell ? null : $this->heading($number);
        $content = $this->inlines;
        $attrs = [];
        $align = $this->paragraph->child('pPr')?->value('jc');
        if (in_array($align, ['left', 'center', 'right', 'both'], true)) {
            $attrs['textAlign'] = $align === 'both' ? 'justify' : $align;
        }
        if ($level !== null) {
            $attrs['level'] = $level;
            if ($number && $number['type'] === 'orderedList') {
                array_unshift($content, ['type' => 'text', 'text' => $number['start'].'. ']);
            }
        }

        return ['type' => $level ? 'heading' : 'paragraph', 'attrs' => $attrs, 'content' => $content];
    }
}
