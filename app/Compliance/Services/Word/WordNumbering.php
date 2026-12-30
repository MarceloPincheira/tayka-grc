<?php

namespace App\Compliance\Services\Word;

use UnexpectedValueException;

/**
 * El identificador de lista refiere a una definición abstracta con formato por nivel.
 *
 * @phpstan-type Numbering array{id:string, level:int, type:string, start:int}
 */
final class WordNumbering
{
    /** @var array<int|string,array<int,string>> */
    private array $formats = [];

    /** @var array<int|string,array<int,int>> */
    private array $starts = [];

    /** @var array<int|string,string> */
    private array $definitions = [];

    /** @var array<int|string,array<int,int>> */
    private array $next = [];

    public function __construct(?WordElement $root)
    {
        if (! $root) {
            return;
        }
        foreach ($root->elements('abstractNum') as $definition) {
            $key = $definition->attribute('abstractNumId');
            foreach ($definition->elements('lvl') as $level) {
                $index = (int) $level->attribute('ilvl');
                $this->formats[$key][$index] = $level->value('numFmt') ?? 'decimal';
                $this->starts[$key][$index] = (int) ($level->value('start') ?? 1);
            }
        }
        foreach ($root->elements('num') as $num) {
            $id = $num->attribute('numId');
            $this->definitions[$id] = $num->value('abstractNumId') ?? '';
            foreach ($num->elements('lvlOverride') as $override) {
                if ($override->value('startOverride') !== null) {
                    $this->next[$id][(int) $override->attribute('ilvl')] = (int) $override->value('startOverride');
                }
            }
        }
    }

    /** @return Numbering|null */
    public function next(?WordElement $numbering): ?array
    {
        $id = $numbering?->value('numId');
        if (! $id) {
            return null;
        }
        $level = (int) $numbering->value('ilvl');
        if ($level < 0 || $level > 8) {
            throw new UnexpectedValueException;
        }
        $key = $this->definitions[$id] ?? '';
        $format = $this->formats[$key][$level] ?? 'bullet';
        if ($format === 'none') {
            return null;
        }
        $type = $format === 'bullet' ? 'bulletList' : 'orderedList';
        $start = max(1, $this->next[$id][$level] ?? $this->starts[$key][$level] ?? 1);
        $this->next[$id][$level] = $start + 1;
        for ($i = $level + 1; $i <= 8; $i++) {
            unset($this->next[$id][$i]);
        }

        return compact('id', 'level', 'type', 'start');
    }

    /**
     * @param  list<array<string,mixed>>  $blocks
     * @param  array<string,mixed>  $paragraph
     * @param  Numbering  $number
     */
    public static function append(array &$blocks, array $paragraph, array $number, bool $continuation): void
    {
        // El nivel anidado pertenece al último elemento de la lista anterior.
        $target = &$blocks;
        for ($i = 0; $continuation && $i < $number['level']; $i++) {
            $last = array_key_last($target);
            if (! in_array($target[$last]['type'] ?? '', ['orderedList', 'bulletList'], true)) {
                break;
            }
            $item = array_key_last($target[$last]['content']);
            $target = &$target[$last]['content'][$item]['content'];
        }
        $index = array_key_last($target);
        if (! $continuation || ($target[$index]['type'] ?? '') !== $number['type']) {
            $list = ['type' => $number['type']];
            if ($number['type'] === 'orderedList') {
                $list['attrs'] = ['start' => $number['start']];
            }
            $target[] = $list;
            $index = array_key_last($target);
        }
        $target[$index]['content'][] = ['type' => 'listItem', 'content' => [$paragraph]];
    }
}
