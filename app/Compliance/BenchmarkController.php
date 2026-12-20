<?php

namespace App\Compliance;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Throwable;
use ZipArchive;

final class BenchmarkController
{
    public function create(Request $request): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $data = BenchmarkData::validateAndCreate($request->all());
        $company = DB::table('assets')->where('id', $data->asset_id)->value('company_id');
        RecordBenchmark::execute($request->user(), $data, $company);

        return back();
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $file = $request->validate(['file' => 'required|file|extensions:xlsx|max:2048'])['file'];
        $path = $file->getRealPath();
        try {
            $zip = new ZipArchive;
            if ($zip->open($path) !== true || $zip->numFiles > 200) {
                throw new \UnexpectedValueException;
            }
            $bytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $bytes += $zip->statIndex($i)['size'];
                if ($bytes > 12000000) {
                    throw new \UnexpectedValueException;
                }
            }
            $zip->close();
            $reader = (new Xlsx)->setReadDataOnly(true);
            $sheets = $reader->listWorksheetInfo($path);
            if (count($sheets) !== 1 || $sheets[0]['totalColumns'] !== 7 || $sheets[0]['totalRows'] > 1001 || $sheets[0]['totalRows'] < 2) {
                throw new \UnexpectedValueException;
            }
            $sheet = $reader->load($path)->getActiveSheet();
            $rows = $sheet->toArray(null, false, false);
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Use un XLSX con una hoja de siete columnas y entre 1 y 1000 pruebas.']);
        }
        $head = array_shift($rows);
        if ($head !== array_keys(BenchmarkData::rules())) {
            throw ValidationException::withMessages(['file' => 'Encabezados esperados: '.implode(', ', array_keys(BenchmarkData::rules()))]);
        }
        $hash = hash_file('sha256', $path);
        DB::transaction(function () use ($request, $hash, $head, $rows) {
            foreach ($rows as $i => $row) {
                try {
                    $item = BenchmarkData::validateAndCreate(array_combine($head, array_map(fn ($v) => trim((string) $v), $row)));
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(['file' => 'Fila '.($i + 2).' · '.$error->getMessage()]);
                }
                $company = DB::table('assets')->where('id', $item->asset_id)->value('company_id');
                RecordBenchmark::execute($request->user(), $item, $company, "$hash.$i");
            }
        });

        return back();
    }
}
