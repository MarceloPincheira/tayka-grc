<?php

namespace App\Exchange\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnexpectedValueException;
use ZipArchive;

final class Workbook
{
    public const REJECTION = 'Motivo del rechazo';

    /**
     * Solo se admiten datos. Nunca evaluar fórmulas, referencias o vínculos del archivo.
     *
     * @param  array<string, string>  $mapping
     * @return list<array{number: int, fields: array<string, string>}>
     */
    public function read(UploadedFile $file, array $mapping): array
    {
        $path = $file->getRealPath();
        try {
            $zip = new ZipArchive;
            if ($zip->open($path) !== true || $zip->numFiles > 200) {
                throw new UnexpectedValueException;
            }
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 12000000 || str_ends_with($zip->getNameIndex($i), '.bin')) {
                    throw new UnexpectedValueException;
                }
            }
            $zip->close();
            $reader = (new Reader)->setReadDataOnly(true)->setReadEmptyCells(false);
            $info = $reader->listWorksheetInfo($path);
            if (count($info) !== 1 || $info[0]['totalColumns'] > count($mapping) + 1 || $info[0]['totalRows'] > 1001 || $info[0]['totalRows'] < 2) {
                throw new UnexpectedValueException;
            }
            $workbook = $reader->load($path);
            $sheet = $workbook->getActiveSheet();
            foreach ($sheet->getCoordinates() as $position) {
                if ($sheet->getCell($position)->isFormula()) {
                    throw ValidationException::withMessages(['file' => 'Sustituye las fórmulas por valores antes de subir el archivo.']);
                }
            }
            $rows = $sheet->toArray('', false, false);
            $workbook->disconnectWorksheets();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Elige un libro XLSX válido con una hoja y entre 1 y 1000 filas de datos.']);
        }
        $headers = array_shift($rows);
        $expected = array_values($mapping);
        if ($headers !== $expected && $headers !== [...$expected, self::REJECTION]) {
            throw ValidationException::withMessages(['file' => 'Comprueba los encabezados y su orden. Se espera '.implode(' · ', $expected).'.']);
        }
        $result = [];
        foreach ($rows as $i => $values) {
            $fields = [];
            foreach (array_keys($mapping) as $column => $key) {
                $value = $values[$column] ?? '';
                if (in_array($key, ['due_on', 'tested_on'], true) && (is_int($value) || is_float($value)) && $value > 0 && $value < 2958466) {
                    $value = Date::excelToDateTimeObject($value)->format('Y-m-d');
                }
                $data = trim((string) $value);
                if (mb_strlen($data) > 2000 || str_contains($data, "\0")) {
                    throw ValidationException::withMessages(['file' => 'Revisa la extensión y los caracteres de la fila '.($i + 2).'.']);
                }
                $fields[$key] = $data;
            }
            if (implode('', $fields) !== '') {
                $result[] = ['number' => $i + 2, 'fields' => $fields];
            }
        }
        if (! $result) {
            throw ValidationException::withMessages(['file' => 'Añade al menos una fila con datos.']);
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $mapping
     * @param  iterable<array<string, scalar|null>>  $records
     */
    public function download(string $name, array $mapping, iterable $records): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $writer = static function (array $values, int $line) use ($sheet): void {
            foreach (array_values($values) as $index => $value) {
                $sheet->setCellValueExplicit([$index + 1, $line], (string) $value, DataType::TYPE_STRING);
            }
        };
        $writer($mapping, 1);
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF08796B');
        $sheet->getDefaultColumnDimension()->setWidth(26);
        $line = 2;
        foreach ($records as $record) {
            $writer(array_map(fn (string $field) => $record[$field] ?? '', array_keys($mapping)), $line++);
        }
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        return response()->streamDownload(function () use ($book) {
            try {
                (new Writer($book))->setPreCalculateFormulas(false)->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $name.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }
}
