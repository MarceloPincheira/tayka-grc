<?php

namespace App\Compliance\Services\Word;

use DOMElement;
use Generator;

/** Elementos del cuerpo de Word. Los prefijos del XML pueden variar según el editor. */
final class WordElement extends DOMElement
{
    public const NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /** @return Generator<int, self> */
    public function elements(string ...$names): Generator
    {
        foreach ($this->childNodes as $node) {
            if ($node instanceof self && $node->namespaceURI === self::NS
                && (! $names || in_array($node->localName, $names, true))) {
                yield $node;
            }
        }
    }

    public function child(string $name): ?self
    {
        foreach ($this->elements($name) as $child) {
            return $child;
        }

        return null;
    }

    public function attribute(string $name): string
    {
        return $this->getAttributeNS(self::NS, $name);
    }

    public function value(string $property): ?string
    {
        return $this->child($property)?->attribute('val');
    }

    public function enabled(string $property): bool
    {
        return ! in_array($this->value($property), [null, '0', 'false', 'off', 'none'], true);
    }

    /** @return Generator<int, self> */
    public function visible(): Generator
    {
        foreach ($this->elements() as $node) {
            switch ($node->localName) {
                case 'sdt':
                case 'sdtContent':
                case 'customXml':
                case 'ins':
                case 'moveTo':
                case 'hyperlink':
                case 'smartTag':
                case 'fldSimple':
                    yield from $node->visible();
                    break;
                case 'p':
                case 'tbl':
                case 'tr':
                case 'tc':
                case 'r':
                    yield $node;
                    break;
            }
        }
    }
}
