<?php

namespace App\Assistance\Services;

use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

final class DocumentReader
{
    private const DATE = '~\b(?:\d{4}[-/]\d\d[-/]\d\d|\d\d[-/]\d\d[-/]\d{4})\b~u';

    /**
     * Solo atribuir datos por encabezados explícitos y sin columnas repetidas.
     *
     * @param  list<string>  $columns
     * @return array<string,int>
     */
    private function headers(array $columns): array
    {
        $positions = [];
        foreach ($columns as $index => $value) {
            $field = match (strtolower(Str::ascii(trim($value)))) {
                'revision', 'version', 'rev.', 'nro. revision', 'nro. version' => 'version',
                'fecha', 'fecha de revision', 'fecha de version' => 'date',
                'autor', 'responsable', 'cargo', 'elaborado por' => 'owner',
                default => null,
            };
            if ($field === null) {
                continue;
            }
            if (isset($positions[$field])) {
                return [];
            }
            $positions[$field] = $index;
        }

        return isset($positions['version'], $positions['date']) ? $positions : [];
    }

    /** @return list<array<string,mixed>> */
    private function revisions(string $text): array
    {
        $map = [];
        $width = 0;
        $lines = [];
        foreach (explode("\n", $text) as $i => $line) {
            if (! trim($line)) {
                $map = [];

                continue;
            }
            $columns = preg_split('/\h*\|\h*|\t|\h{2,}/u', trim($line, " |\r"));
            $hasDate = preg_match(self::DATE, $line) === 1;
            if (! $hasDate && count($columns) > 1 && preg_match('/fecha|versi[oó]n|revisi[oó]n/iu', $line)) {
                $map = $this->headers($columns);
                $width = count($columns);

                continue;
            }
            if (! $hasDate && ! preg_match('/responsable|autor/iu', $line)) {
                continue;
            }

            $owner = $version = $date = $warning = null;
            if (count($columns) === 1) {
                if (preg_match('/^(?:responsable|autor)\h*:\h*(.+)/iu', trim($line), $label)) {
                    $owner = $label[1];
                }
                if (preg_match(self::DATE, $line, $found)) {
                    $date = $found[0];
                }
            } elseif ($map && count($columns) === $width && preg_match(self::DATE, $columns[$map['date']], $found)
                && $found[0] === $columns[$map['date']]) {
                $version = $columns[$map['version']];
                $date = $found[0];
                $owner = isset($map['owner']) ? $columns[$map['owner']] : null;
                if (! $owner || ! $version) {
                    $warning = 'Revisa la versión y el responsable en el original.';
                }
            } else {
                $warning = 'No se distinguen las columnas con certeza. Verifica el encabezado en el original.';
            }
            $lines[] = ['line' => $i + 1, 'value' => $line] + compact('columns', 'version', 'date', 'owner', 'warning');
        }

        return $lines;
    }

    private function run(string $bytes, string ...$command): string
    {
        $process = new Process(['prlimit', '--as=500000000', '--cpu=6', '--', ...$command], env: ['OMP_THREAD_LIMIT' => '1'], input: $bytes, timeout: 9);
        $process->run();

        return $process->isSuccessful() ? $process->getOutput() : '';
    }

    /** @return array<string,mixed> */
    public function read(string $format, string $bytes): array
    {
        if ($format === 'xlsx') {
            return ['sheets' => WorkbookReader::sheets($bytes), 'status' => 'ready'];
        }
        if ($format === 'zip' || $format === 'unknown') {
            return ['status' => $format === 'zip' ? 'container' : 'unreadable'];
        }
        $pages = [];
        $limit = microtime(true) + 45;
        $count = 1;
        if ($format === 'pdf') {
            $stats = $this->run($bytes, 'pdfinfo', '-');
            if (! preg_match('/^Pages:\s+(\d+)/m', $stats, $m)) {
                return ['status' => 'unreadable'];
            }
            $count = (int) $m[1];
        }
        $status = $count > 40 ? 'partial' : 'ready';
        $remaining = 150000;
        for ($page = 1; $page <= min($count, 40); $page++) {
            if (microtime(true) > $limit || $remaining <= 0) {
                $status = 'partial';
                break;
            }
            $text = match ($format) {
                'text' => $bytes,
                'docx' => self::docx($bytes),
                'pdf' => $this->run($bytes, 'pdftotext', '-layout', '-f', (string) $page, '-l', (string) $page, '-', '-'),
                default => '',
            };
            $method = 'native';
            if (trim($text, "\n\r\t \f") === '' && in_array($format, ['pdf', 'image'], true)) {
                $image = $format === 'pdf' ? $this->run($bytes, 'pdftoppm', '-f', (string) $page, '-l', (string) $page, '-scale-to', '2200', '-singlefile', '-png', '-') : $bytes;
                $text = $image !== '' ? $this->run($image, 'tesseract', 'stdin', 'stdout', '-l', 'spa') : '';
                $method = 'ocr';
            }
            if (trim($text, "\n\r\t \f") === '' || mb_strlen($text) > $remaining) {
                $status = $method = 'partial';
            }
            $text = mb_substr(trim($text, "\n\r\t \f"), 0, $remaining);
            $remaining -= mb_strlen($text);
            preg_match_all(self::DATE, $text, $matches);
            $dates = $matches[0];
            $revisions = $this->revisions($text);
            $pages[] = compact('page', 'method', 'text', 'dates', 'revisions');
        }
        $header = $pages[0]['text'] ?? '';
        preg_match('/\bc[oó]digo\h*[:#]\h*([\pL\d._-]{1,120})/iu', $header, $code);
        preg_match('/\bversi[oó]n\h*[:#]\h*([\pL\d._-]{1,80})/iu', $header, $version);
        $conflicts = [];
        if (isset($version[1]) && preg_match('~\bfecha\h*[:#]\h*([\d/-]{10})~iu', $header, $date)) {
            $compared = [$date[1]];
            foreach ($pages as $part) {
                foreach ($part['revisions'] as $revision) {
                    if ($revision['version'] === $version[1] && $revision['date']) {
                        $compared[] = $revision['date'];
                    }
                }
            }
            $unique = array_values(array_unique($compared));
            if (count($unique) > 1) {
                $conflicts[] = ['version' => $version[1], 'dates' => $unique];
            }
        }

        return compact('status', 'pages', 'count', 'conflicts') + ['code' => $code[1] ?? null, 'version' => $version[1] ?? null];
    }

    private static function docx(string $bytes): string
    {
        $xml = SourceArchive::entries($bytes)['word/document.xml'];
        $xml = preg_replace('~</w:p>\s*</w:tc>~', "\t", $xml);
        $xml = preg_replace('~</w:(p|tr)>~', "\n", $xml);

        return html_entity_decode(strip_tags($xml), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
