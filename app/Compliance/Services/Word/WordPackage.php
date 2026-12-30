<?php

namespace App\Compliance\Services\Word;

use DOMDocument;
use DOMElement;
use UnexpectedValueException;
use ZipArchive;

/** Lee partes XML acotadas en memoria. Nunca extrae rutas ni sigue relaciones externas. */
final class WordPackage
{
    private int $remainingBytes = 6 * 1024 * 1024;

    private int $remainingTags = 80000;

    private function __construct(private ZipArchive $archive) {}

    /** @return array{WordElement,?WordElement,list<WordElement>,list<WordElement>} */
    public static function read(string $bytes): array
    {
        $file = tmpfile();
        if (! $file) {
            throw new UnexpectedValueException;
        }
        $zip = new ZipArchive;
        try {
            if (fwrite($file, $bytes) !== strlen($bytes)
                || $zip->open(stream_get_meta_data($file)['uri'], ZipArchive::RDONLY) !== true) {
                throw new UnexpectedValueException;
            }
            try {
                return (new self($zip))->parts();
            } finally {
                $zip->close();
            }
        } finally {
            fclose($file);
        }
    }

    /** @return array{WordElement,?WordElement,list<WordElement>,list<WordElement>} */
    private function parts(): array
    {
        $body = $this->xml('document.xml', 4 * 1024 * 1024)?->child('body');
        if (! $body) {
            throw new UnexpectedValueException;
        }
        $relationships = $this->xml('_rels/document.xml.rels');
        $targets = [];
        foreach ($relationships ? $relationships->childNodes : [] as $link) {
            if ($link instanceof DOMElement && strtolower($link->getAttribute('TargetMode')) !== 'external') {
                $targets[$link->getAttribute('Id')] = $link->getAttribute('Target');
            }
        }

        return [$body, $this->xml('numbering.xml'), $this->bands($body, $targets, 'header'), $this->bands($body, $targets, 'footer')];
    }

    /**
     * @param  array<string,string>  $targets
     * @return list<WordElement>
     */
    private function bands(WordElement $body, array $targets, string $type): array
    {
        $parts = [];
        foreach ($body->getElementsByTagNameNS(WordElement::NS, $type.'Reference') as $ref) {
            $key = $ref->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            $target = $targets[$key] ?? '';
            if (preg_match('~\A(?:/word/)?('.$type.'[0-9]*\.xml)\z~', $target, $match)) {
                $parts[$match[1]] ??= $this->xml($match[1]);
            }
        }

        return array_values(array_filter($parts));
    }

    private function xml(string $path, int $limit = 524288): ?WordElement
    {
        $path = 'word/'.$path;
        $part = $this->archive->statName($path);
        if (! $part) {
            return null;
        }
        $size = $part['size'];
        if ($size <= 0 || $size > $limit || $size > $this->remainingBytes) {
            throw new UnexpectedValueException;
        }
        $this->remainingBytes -= $size;
        $xml = $this->archive->getFromName($path, $size);
        if (! $xml || strlen($xml) !== $size || str_contains($xml, "\0") || str_contains($xml, '<!DOCTYPE')) {
            throw new UnexpectedValueException;
        }
        $this->remainingTags -= substr_count($xml, '<');
        $document = new DOMDocument;
        $document->registerNodeClass(DOMElement::class, WordElement::class);
        if ($this->remainingTags < 0 || ! @$document->loadXML($xml, LIBXML_NONET | LIBXML_NO_XXE | LIBXML_COMPACT)
            || ! $document->documentElement instanceof WordElement || $document->doctype) {
            throw new UnexpectedValueException;
        }

        return $document->documentElement;
    }
}
