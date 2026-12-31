<?php

namespace App\Exchange\Actions;

use App\Compliance\Actions\RecordBenchmark;
use App\Compliance\Data\BenchmarkData;
use App\Exchange\Models\Batch;
use App\Exchange\Policies\ExchangePolicy;
use App\Exchange\Queries\ExportQuery;
use App\Exchange\Services\Workbook;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ImportWorkbook
{
    public function __construct(private Workbook $workbook, private ExportQuery $exports) {}

    public function stageBatch(User $user, int $company, int $template, UploadedFile $file): Batch
    {
        $mapping = $this->exports->mapping($template, $company);
        $rows = $this->workbook->read($file, $mapping);

        return DB::transaction(function () use ($user, $template, $company, $rows) {
            $batch = Batch::firstOrCreate([
                'template_id' => $template,
                'user_id' => $user->id,
                'checksum' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)),
            ], [
                'company_id' => $company,
                'rows' => $rows,
            ]);
            Audit::record('exchange.uploaded', 'exchange_batches', $batch->id, [
                'rows' => count($rows),
                'reused' => ! $batch->wasRecentlyCreated,
            ]);

            return $batch;
        });
    }

    public function benchmarks(User $user, int $company, UploadedFile $file): void
    {
        $rows = $this->workbook->read($file, ExportQuery::BENCHMARKS);

        DB::transaction(function () use ($user, $company, $rows) {
            app(ExchangePolicy::class)->authorize($user->refresh(), $company, 'benchmarks', true);
            foreach ($rows as $row) {
                try {
                    $data = BenchmarkData::validateAndCreate($row['fields']);
                    $checksum = hash('sha256', json_encode($data->toArray(), JSON_THROW_ON_ERROR));
                    RecordBenchmark::execute($user, $data, $company, 'exchange.'.$checksum);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'file' => 'Fila '.$row['number'].' · '.$exception->getMessage(),
                    ]);
                }
            }

            Audit::record('exchange.benchmarks', 'companies', $company, ['rows' => count($rows)]);
        });
    }
}
