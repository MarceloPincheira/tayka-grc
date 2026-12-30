<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\BenchmarkData;
use App\Compliance\Models\Benchmark;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Models\Asset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordBenchmark
{
    public static function forAsset(User $actor, BenchmarkData $data, ?string $key = null): int
    {
        $companyId = Asset::query()->whereKey($data->asset_id)->value('company_id');
        if ($companyId === null) {
            throw self::invalidAsset();
        }

        return self::execute($actor, $data, $companyId, $key);
    }

    public static function execute(User $user, BenchmarkData $data, int $companyId, ?string $key = null): int
    {
        return DB::transaction(function () use ($user, $data, $companyId, $key) {
            abort_unless($user->allows('manage', 'control', null, $companyId, 'benchmarks.record'), 403);
            abort_unless($user->allows('view', 'inventory', $data->asset_id, $companyId), 403);

            $asset = Asset::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->find($data->asset_id);

            if (! $asset) {
                throw self::invalidAsset();
            }

            $existing = $key ? Benchmark::query()->where('import_key', $key)->first() : null;
            if ($existing) {
                abort_unless($existing->asset_id === $data->asset_id, 409);

                return $existing->id;
            }

            $benchmark = Benchmark::create([
                ...$data->toArray(),
                'author_id' => $user->id,
                'import_key' => $key,
            ]);
            Audit::record('benchmark.record', 'benchmark', $benchmark->id, [
                'asset_id' => $data->asset_id,
                'result' => $data->result,
            ]);

            return $benchmark->id;
        });
    }

    private static function invalidAsset(): ValidationException
    {
        return ValidationException::withMessages(['asset_id' => 'Selecciona un activo registrado en esta empresa.']);
    }
}
