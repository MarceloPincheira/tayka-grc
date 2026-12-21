<?php

namespace App\Compliance\Services;

use DomainException;
use stdClass;

/**
 * @phpstan-type Entry array{
 *     code: string, name: string, framework: string, section: string, statement: string, page: int, end_page: int,
 *     guide_title: ?string, guide_page: ?int, guide_end_page: ?int, purpose: ?string, guidance: ?string, additional: ?string
 * }
 */
final class IsoCatalog
{
    public const EDITION = 'NCh-ISO/IEC 27001:2023';

    public const SHA27001 = '3416610c48efef7eca3887231edaedc9dbc98d2abe118def8ddbb2d042f69d99';

    public const SHA27002 = '2ccf4643be9963671c94e8579d230e0e95348f6e3bdad576cb51cfade4f619df';

    private const DIGEST = 'bf9b20fee35c6c3e5d4fb8fc6d7cf1a7228a9aac05ea5c5702b85a49a91d602a';

    private const CLAUSES = [
        '4.1', '4.2', '4.3', '4.4', '5.1', '5.2', '5.3',
        '6.1.1', '6.1.2', '6.1.3', '6.2', '6.3',
        '7.1', '7.2', '7.3', '7.4', '7.5.1', '7.5.2', '7.5.3',
        '8.1', '8.2', '8.3', '9.1', '9.2.1', '9.2.2', '9.3.1', '9.3.2', '9.3.3',
        '10.1', '10.2',
    ];

    private const FIELDS = [
        'additional', 'code', 'end_page', 'framework', 'guidance', 'guide_end_page', 'guide_page',
        'guide_title', 'name', 'page', 'purpose', 'section', 'statement',
    ];

    public function __construct(private readonly string $expectedDigest = self::DIGEST) {}

    /** @return array{entries: list<Entry>, digest: string} */
    public function verify(string $json): array
    {
        $batch = (array) json_decode($json, false, 6, JSON_THROW_ON_ERROR);
        ksort($batch, SORT_STRING);
        if (array_keys($batch) !== ['entries', 'schema', 'sha27001', 'sha27002']
            || $batch['schema'] !== 1 || $batch['sha27001'] !== self::SHA27001 || $batch['sha27002'] !== self::SHA27002) {
            throw new DomainException('Esquema o huellas de origen incorrectos.');
        }

        $expected = array_fill_keys(self::CLAUSES, 'requirement');
        foreach ([5 => 37, 6 => 8, 7 => 14, 8 => 34] as $group => $total) {
            for ($i = 1; $i <= $total; $i++) {
                $expected["A.$group.$i"] = 'annex';
            }
        }
        if (! is_array($batch['entries']) || count($batch['entries']) !== count($expected)) {
            throw new DomainException('El lote debe contener 30 requisitos y 93 controles.');
        }
        foreach ($batch['entries'] as $index => $raw) {
            $entry = (array) $raw;
            ksort($entry, SORT_STRING);
            if (! $raw instanceof stdClass || array_keys($entry) !== self::FIELDS
                || ! is_string($entry['code']) || ! isset($expected[$entry['code']])
                || $expected[$entry['code']] !== $entry['framework']) {
                throw new DomainException('Campos, código o marco incorrectos, o código repetido.');
            }
            unset($expected[$entry['code']]);
            $this->verifyEntry($entry);
            $batch['entries'][$index] = $entry;
        }

        // UTF-8 compacto con claves ordenadas y códigos en orden ASCII, sin salto de línea final.
        usort($batch['entries'], fn ($a, $b) => strcmp($a['code'], $b['code']));
        $digest = hash('sha256', json_encode($batch, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS));
        if (! hash_equals($this->expectedDigest, $digest)) {
            throw new DomainException('El contenido no coincide con el catálogo autorizado.');
        }

        return ['entries' => $batch['entries'], 'digest' => $digest];
    }

    /** @param array<string, mixed> $entry */
    private function verifyEntry(array $entry): void
    {
        $annex = $entry['framework'] === 'annex';
        if (! self::text($entry['name']) || mb_strlen($entry['name']) > 255 || ! self::text($entry['section'])
            || ! self::text($entry['statement'])
            || ! self::pages($entry['page'], $entry['end_page'], $annex ? 19 : 8, $annex ? 28 : 18)) {
            throw new DomainException("Título, sección, texto o páginas de 27001 incorrectos en {$entry['code']}.");
        }

        if ($annex) {
            if (! self::text($entry['guide_title']) || ! self::text($entry['purpose']) || ! self::text($entry['guidance'])
                || ($entry['additional'] !== null && ! self::text($entry['additional']))
                || ! self::pages($entry['guide_page'], $entry['guide_end_page'], 21, 174)) {
                throw new DomainException("Orientación o páginas de 27002 incorrectas en {$entry['code']}.");
            }
        } elseif (isset($entry['guide_title']) || isset($entry['purpose']) || isset($entry['guidance'])
            || isset($entry['additional']) || isset($entry['guide_page']) || isset($entry['guide_end_page'])) {
            throw new DomainException('Un requisito no puede tener orientación de 27002.');
        }
    }

    private static function text(mixed $value): bool
    {
        return is_string($value) && ! str_contains($value, "\0") && preg_match('/\S/u', $value) === 1;
    }

    private static function pages(mixed $from, mixed $to, int $min, int $max): bool
    {
        return is_int($from) && is_int($to) && $min <= $from && $from <= $to && $to <= $max;
    }
}
