<?php

namespace App\Identity\Actions;

use App\Identity\Data\RaciData;
use App\Identity\Models\Position;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Responsibilities
{
    public static function raci(RaciData $data): void
    {
        DB::transaction(function () use ($data) {
            foreach (['responsible_position_id', 'accountable_position_id', 'consulted_position_id', 'informed_position_id'] as $role) {
                Position::require($data->{$role}, $role);
            }
            if (! in_array($data->type, RaciData::TYPES, true) || ! DB::table($data->type)->lockForUpdate()->find($data->resource_id)) {
                throw ValidationException::withMessages(['resource_id' => 'Elige un registro del inventario indicado.']);
            }
            $fields = $data->toArray();
            $scope = $data->only('type', 'resource_id', 'activity')->toArray();
            $at = now();
            DB::table('raci')->where($scope)->whereNull('ends_at')->update(['ends_at' => $at]);
            $id = DB::table('raci')->insertGetId($fields + ['starts_at' => $at]);
            Audit::record('raci.created', 'raci', $id, $fields);
        });
    }
}
