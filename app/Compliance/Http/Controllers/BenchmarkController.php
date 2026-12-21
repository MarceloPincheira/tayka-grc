<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ImportBenchmarks;
use App\Compliance\Actions\RecordBenchmark;
use App\Compliance\Data\BenchmarkData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BenchmarkController
{
    public function create(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control'), 403);

        RecordBenchmark::forAsset($actor, BenchmarkData::validateAndCreate($request->all()));

        return back();
    }

    public function import(Request $request, ImportBenchmarks $import): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control'), 403);

        $data = $request->validate(['file' => 'required|file|extensions:xlsx|max:2048']);
        $import->execute($actor, $data['file']);

        return back();
    }
}
