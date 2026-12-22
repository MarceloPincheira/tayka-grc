<?php

namespace App\Assistance\Services;

use App\Assistance\Models\IntakeSource;
use DOMElement;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use XMLReader;

final class WorkbookReader
{
    /** @return iterable<DOMElement> */
    private static function elements(string $xml, string $name): iterable
    {
        if ($xml === '' || strlen($xml) > 6000000 || ! mb_check_encoding($xml, 'UTF-8') || str_contains($xml, "\0") || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
            SourceArchive::unsafe();
        }
        $reader = new XMLReader;
        $reader->XML($xml, null, LIBXML_NONET | LIBXML_NO_XXE);
        $count = 0;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === $name) {
                if (++$count > 30000) {
                    self::invalid();
                }
                $node = $reader->expand();
                if ($node instanceof DOMElement) {
                    yield $node;
                }
            }
        }
        $reader->close();
    }

    /** @param array<string,string> $entries
     * @return array<string,string>
     */
    private static function sheetsByPath(array $entries): array
    {
        $links = [];
        foreach (self::elements($entries['xl/_rels/workbook.xml.rels'] ?? '', 'Relationship') as $rel) {
            $target = $rel->getAttribute('Target');
            if (preg_match('~^(?:/xl/)?(worksheets/[\w.-]+\.xml)$~', $target, $m)) {
                $links[$rel->getAttribute('Id')] = 'xl/'.$m[1];
            }
        }
        $sheets = [];
        foreach (self::elements($entries['xl/workbook.xml'], 'sheet') as $sheet) {
            $key = $sheet->getAttribute('r:id');
            if (isset($links[$key],$entries[$links[$key]])) {
                $sheets[$sheet->getAttribute('name')] = $links[$key];
            }
        }

        return $sheets;
    }

    /** @return list<string> */
    public static function sheets(string $bytes): array
    {
        return array_map('strval', array_keys(self::sheetsByPath(SourceArchive::entries($bytes))));
    }

    public static function invalid(): never
    {
        throw ValidationException::withMessages(['ranges' => 'Revisa la hoja, rango, encabezados y columnas. Cada columna y cada campo deben ser únicos.']);
    }

    /** @param list<array<string,mixed>> $ranges
     * @return array{list<array<string,mixed>>,list<array<string,mixed>>}
     */
    public function map(IntakeSource $source, array $ranges): array
    {
        if ($source->format !== 'xlsx' || $source->status !== 'ready') {
            self::invalid();
        }
        $entries = SourceArchive::entries($source->bytes());
        $sheets = self::sheetsByPath($entries);
        $strings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            foreach (self::elements($entries['xl/sharedStrings.xml'], 'si') as $node) {
                $strings[] = $node->textContent;
            }
        }
        $rows = [];
        $length = 0;
        foreach ($ranges as $index => $config) {
            ['sheet' => $sheet,'module' => $module,'header' => $header,'range' => $range,'columns' => $columns] = $config;
            if (! isset($sheets[$sheet],IntakeRecords::FIELDS[$module]) ||
                ! preg_match('/^([A-Z]{1,3})([1-9]\d{0,5}):([A-Z]{1,3})([1-9]\d{0,5})$/D', $range, $bounds) ||
                $header < $bounds[2] || $header >= $bounds[4] || $bounds[4] - $header > 500 ||
                count(array_unique($columns)) !== count($columns) || array_diff($columns, [...IntakeRecords::FIELDS[$module], 'corporate_code', 'target_id'])) {
                self::invalid();
            }
            foreach (array_keys($columns) as $key) {
                if (! preg_match('/^[A-Z]{1,3}$/D', $key) || Coordinate::columnIndexFromString($key) < Coordinate::columnIndexFromString($bounds[1]) || Coordinate::columnIndexFromString($key) > Coordinate::columnIndexFromString($bounds[3])) {
                    self::invalid();
                }
            }
            $cells = [];
            foreach (self::elements($entries[$sheets[$sheet]], 'c') as $cell) {
                if (! preg_match('/^([A-Z]+)(\d+)$/D', $cell->getAttribute('r'), $ref) || ! isset($columns[$ref[1]]) || $ref[2] < $header || $ref[2] > $bounds[4]) {
                    continue;
                }
                $raw = $cell->getElementsByTagName('v')->item(0)->textContent ?? '';
                $value = match ($cell->getAttribute('t')) {
                    's' => $strings[(int) $raw] ?? '',
                    'inlineStr' => $cell->getElementsByTagName('is')->item(0)->textContent ?? '',
                    default => $raw,
                };
                $length += strlen($value);
                if ($length > 1000000 || strlen($value) > 10000) {
                    self::invalid();
                }
                $cells[$ref[2]][$ref[1]] = $cell->getElementsByTagName('f')->length || $cell->getAttribute('t') === 'e' ? null : trim($value);
            }
            foreach ($columns as $letter => $field) {
                $name = $cells[$header][$letter] ?? '';
                if ($name === '' || isset($config['expected']) && ($config['expected'][$letter] ?? null) !== $name) {
                    self::invalid();
                }
                $ranges[$index]['expected'][$letter] = $name;
            }
            for ($line = $header + 1; $line <= $bounds[4]; $line++) {
                if (! isset($cells[$line])) {
                    continue;
                }
                $fields = $origin = [];
                $blocked = false;
                foreach ($columns as $letter => $field) {
                    if (array_key_exists($letter, $cells[$line]) && $cells[$line][$letter] === null) {
                        $blocked = true;
                    }
                    $fields[$field] = $cells[$line][$letter] ?? '';
                    $origin[$field] = ['source' => $source->id, 'sha256' => $source->sha256, 'sheet' => $sheet, 'cell' => $letter.$line];
                }
                $rows[] = compact('module', 'fields', 'origin', 'blocked', 'line') + ['source' => $source->id, 'mapping' => $index];
                if (count($rows) > 500) {
                    self::invalid();
                }
            }
        }
        if (! $rows) {
            self::invalid();
        }

        return [$rows, $ranges];
    }
}
