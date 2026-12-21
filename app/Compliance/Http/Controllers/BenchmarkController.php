<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\RecordBenchmark;
use App\Compliance\Data\BenchmarkData;
use App\Exchange\Queries\ExportQuery;
use App\Exchange\Services\Workbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    public function import(Request $request, Workbook $workbook): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $file = $request->validate(['file' => 'required|file|extensions:xlsx|max:2048'])['file'];
        $rows = $workbook->read($file, ExportQuery::BENCHMARKS);
        $hash = hash_file('sha256', $file->getRealPath());
        DB::transaction(function () use ($request, $hash, $rows) {
            $actor = $request->user()->refresh();
            abort_unless($actor->allows('manage', 'control'), 403);
            foreach ($rows as $row) {
                try {
                    $item = BenchmarkData::validateAndCreate($row['fields']);
                    $company = DB::table('assets')->where('id', $item->asset_id)->value('company_id');
                    RecordBenchmark::execute($actor, $item, $company, $hash.'.'.($row['number'] - 2));
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(['file' => 'Fila '.$row['number'].' · '.$error->getMessage()]);
                }
            }
        });

        return back();
    }
}
