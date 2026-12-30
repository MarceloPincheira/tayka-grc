<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\BenchmarkData;
use App\Compliance\Policies\BenchmarkPolicy;
use App\Exchange\Queries\ExportQuery;
use App\Exchange\Services\Workbook;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ImportBenchmarks
{
    public function __construct(private Workbook $workbook) {}

    public function execute(User $actor, UploadedFile $file): void
    {
        $rows = $this->workbook->read($file, ExportQuery::BENCHMARKS);
        $hash = hash_file('sha256', $file->getRealPath());

        DB::transaction(function () use ($actor, $hash, $rows) {
            abort_unless(BenchmarkPolicy::import($actor->refresh()), 403);

            foreach ($rows as $row) {
                $number = $row['number'];
                try {
                    $data = BenchmarkData::validateAndCreate($row['fields']);
                    RecordBenchmark::forAsset($actor, $data, $hash.'.'.($number - 2));
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(['file' => "Fila $number · ".$error->getMessage()]);
                }
            }
        });
    }
}
