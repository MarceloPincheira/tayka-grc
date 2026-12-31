<?php

namespace App\Compliance\Services;

use App\Assistance\Services\SourceArchive;
use DOMElement;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\Process\Process;
use Throwable;
use XMLReader;

final class ExtractEvidenceText
{
    private const MAX_PAGES = 40;

    private const XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /** @return list<array{page:int,text:string,method:string}> */
    public function extract(string $mime, #[SensitiveParameter] string $bytes): array
    {
        try {
            if ($bytes === '' || strlen($bytes) > 10485760) {
                throw new RuntimeException;
            }
            $deadline = microtime(true) + 42;
            $units = match ($mime) {
                'text/plain', 'text/csv', 'application/csv' => [1 => [$bytes, 'text']],
                'image/jpeg', 'image/png' => [1 => [$this->ocr($bytes, $mime, $deadline), 'ocr']],
                ExtractDocumentText::PDF => $this->pdf($bytes, $deadline),
                ExtractDocumentText::DOCX => [1 => [$this->run([
                    'pandoc', '--sandbox', '--from=docx', '--to=plain', '--wrap=none', '--strip-comments',
                    '+RTS', '-M192M', '-RTS',
                ], $bytes, $deadline), 'text']],
                self::XLSX => $this->sheets($bytes),
                default => throw new RuntimeException,
            };
            $pages = [];
            $remaining = VersionVault::MAX_TEXT_BYTES;
            foreach ($units as $page => [$text, $method]) {
                $remaining -= strlen($text);
                if ($remaining < 0 || microtime(true) > $deadline || ! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) {
                    throw new RuntimeException;
                }
                $text = trim(str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text);
                if (preg_match('/[\pL\pN]/u', $text)) {
                    $pages[] = compact('page', 'text', 'method');
                }
            }
            if ($pages) {
                return $pages;
            }
        } catch (Throwable) {
            // El diagnóstico de un conversor puede contener texto del adjunto. No encadenar la excepción.
        }

        throw new RuntimeException('No se pudo extraer el texto de la evidencia.');
    }

    /** @return iterable<int,array{string,string}> */
    private function pdf(string $bytes, float $deadline): iterable
    {
        // Poppler incluye un salto por página, también si está en blanco. Se pide una más para detectar el exceso.
        $raw = $this->run(['pdftotext', '-enc', 'UTF-8', '-layout', '-l', (string) (self::MAX_PAGES + 1), '-', '-'], $bytes, $deadline);
        if (! str_ends_with($raw, "\f") || substr_count($raw, "\f") > self::MAX_PAGES) {
            throw new RuntimeException;
        }
        foreach (explode("\f", substr($raw, 0, -1)) as $index => $text) {
            $page = $index + 1;
            if (preg_match('/[\pL\pN]/u', $text)) {
                yield $page => [$text, 'text'];

                continue;
            }
            $image = $this->run([
                'pdftoppm', '-f', (string) $page, '-l', (string) $page, '-scale-to', '2200', '-singlefile', '-png', '-',
            ], $bytes, $deadline, 16777216);
            yield $page => [$this->ocr($image, 'image/png', $deadline), 'ocr'];
        }
    }

    private function ocr(string $image, string $mime, float $deadline): string
    {
        $info = @getimagesizefromstring($image);
        if (! $info || $info['mime'] !== $mime || max($info[0], $info[1]) > 8192 || $info[0] * $info[1] > 16000000) {
            throw new RuntimeException;
        }

        return $this->run(['tesseract', 'stdin', 'stdout', '-l', 'spa'], $image, $deadline);
    }

    /** @param list<string> $command */
    private function run(array $command, string $bytes, float $deadline, int $limit = VersionVault::MAX_TEXT_BYTES): string
    {
        $timeout = min(10, $deadline - microtime(true));
        if ($timeout <= 0) {
            throw new RuntimeException;
        }
        $command[0] = '/usr/bin/'.$command[0];
        $process = new Process([
            '/usr/bin/env', '-i', 'LANG=C.UTF-8', 'OMP_THREAD_LIMIT=1', '/usr/bin/prlimit',
            '--as=536870912', '--cpu=7', '--core=0', '--', ...$command,
        ], '/tmp', null, $bytes, $timeout);
        $output = '';
        $diagnostics = 0;
        try {
            $process->start();
            foreach ($process as $type => $chunk) {
                if ($type === Process::OUT) {
                    $output .= $chunk;
                } else {
                    $diagnostics += strlen($chunk);
                }
                if (strlen($output) > $limit || $diagnostics > 65536) {
                    throw new RuntimeException;
                }
            }
            if (! $process->isSuccessful()) {
                throw new RuntimeException;
            }

            return $output;
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }
    }

    /** @return iterable<int,array{string,string}> */
    private function sheets(string $bytes): iterable
    {
        $files = SourceArchive::entries($bytes);
        $paths = [];
        foreach ($this->elements($files['xl/_rels/workbook.xml.rels'] ?? '', 'Relationship') as $link) {
            if (preg_match('~^(?:/xl/)?(worksheets/[\w.-]+\.xml)$~D', $link->getAttribute('Target'), $match)) {
                $paths[$link->getAttribute('Id')] = 'xl/'.$match[1];
            }
        }
        $strings = [];
        if (isset($files['xl/sharedStrings.xml'])) {
            foreach ($this->elements($files['xl/sharedStrings.xml'], 'si') as $string) {
                $strings[] = $string->textContent;
            }
        }
        $seen = [];
        foreach ($this->elements($files['xl/workbook.xml'] ?? '', 'sheet') as $sheet) {
            $path = $paths[$sheet->getAttribute('r:id')] ?? '';
            if (! isset($files[$path]) || isset($seen[$path]) || count($seen) >= self::MAX_PAGES) {
                throw new RuntimeException;
            }
            $seen[$path] = true;
            $text = '';
            // Solo los valores literales o ya guardados por Excel. No se ejecutan fórmulas ni se abren enlaces.
            foreach ($this->elements($files[$path], 'c') as $cell) {
                $raw = $cell->getElementsByTagName('v')->item(0)->textContent ?? '';
                $value = match ($cell->getAttribute('t')) {
                    's' => $strings[(int) $raw] ?? '',
                    'inlineStr' => $cell->getElementsByTagName('is')->item(0)->textContent ?? '',
                    'e' => '',
                    default => $raw,
                };
                if ($value !== '') {
                    $text .= $value."\n";
                    if (strlen($text) > VersionVault::MAX_TEXT_BYTES) {
                        throw new RuntimeException;
                    }
                }
            }
            yield count($seen) => [$text, 'text'];
        }
    }

    /** @return iterable<DOMElement> */
    private function elements(string $xml, string $name): iterable
    {
        if ($xml === '' || strlen($xml) > 6000000 || ! mb_check_encoding($xml, 'UTF-8')
            || str_contains($xml, "\0") || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
            throw new RuntimeException;
        }
        $reader = XMLReader::fromString($xml, 'UTF-8', LIBXML_NONET | LIBXML_NO_XXE | LIBXML_NOERROR | LIBXML_NOWARNING);
        $count = 0;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === $name) {
                $node = $reader->expand();
                if (! $node instanceof DOMElement || ++$count > 30000) {
                    throw new RuntimeException;
                }
                yield $node;
            }
        }
    }
}
