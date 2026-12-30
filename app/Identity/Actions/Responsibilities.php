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
            $roles = ['responsible_position_id', 'accountable_position_id', 'consulted_position_id', 'informed_position_id'];
            foreach ($roles as $role) {
                Position::require($data->{$role}, $role);
            }
            $item = in_array($data->type, RaciData::TYPES, true) ? DB::table($data->type)->lockForUpdate()->find($data->resource_id) : null;
            if (! is_object($item)) {
                throw ValidationException::withMessages(['resource_id' => 'Elige un registro del inventario indicado.']);
            }
            $fields = $data->toArray();
            $scope = $data->only('type', 'resource_id', 'activity')->toArray();
            $at = now();
            $current = DB::table('raci')->where($scope)->whereNull('ends_at');
            $prior = (clone $current)->first($roles);
            $current->update(['ends_at' => $at]);
            $id = DB::table('raci')->insertGetId($fields + ['starts_at' => $at]);
            $affected = array_merge(array_values((array) $prior), array_values($data->only(...$roles)->toArray()));
            $holders = Position::current()->whereIn('a.position_id', array_unique($affected))
                ->when($item->company_id ?? null, fn ($q, $company) => $q->where('a.company_id', $company))
                ->orderBy('a.person_id')->distinct()->pluck('a.person_id');
            foreach ($holders as $person) {
                Account::reviewAfterChange($person);
            }
            Audit::record('raci.created', 'raci', $id, $fields);
        });
    }
}
