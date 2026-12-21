<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\BenchmarkData;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordBenchmark
{
    public static function execute(User $user, BenchmarkData $data, int $companyId, ?string $key = null): int
    {
        return DB::transaction(function () use ($user, $data, $companyId, $key) {
            abort_unless($user->allows('manage', 'control', null, $companyId)
                && $user->allows('view', 'inventory', $data->asset_id, $companyId), 403);
            $asset = DB::table('assets')->where('id', $data->asset_id)->where('company_id', $companyId)->lockForUpdate()->first();
            if (! $asset) {
                throw ValidationException::withMessages(['asset_id' => 'Selecciona un activo registrado en esta empresa.']);
            }
            if ($key && ($existing = DB::table('benchmarks')->where('import_key', $key)->first())) {
                abort_unless($existing->asset_id === $data->asset_id, 409);

                return $existing->id;
            }
            $id = DB::table('benchmarks')->insertGetId($data->toArray() + ['author_id' => $user->id, 'import_key' => $key]);
            Audit::record('benchmark.record', 'benchmark', $id, ['asset_id' => $data->asset_id, 'result' => $data->result]);

            return $id;
        });
    }
}
