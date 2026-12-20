<?php

namespace App\Identity;

use App\Models\User;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Responsibilities
{
    public static function raci(RaciData $data): void
    {
        DB::transaction(function () use ($data) {
            $people = array_unique([$data->responsible_id, $data->accountable_id, $data->consulted_id, $data->informed_id]);
            sort($people);
            foreach ($people as $person) {
                Account::activePerson($person);
            }
            if (! in_array($data->type, RaciData::TYPES, true) || ! DB::table($data->type)->lockForUpdate()->find($data->resource_id)) {
                throw ValidationException::withMessages(['resource_id' => 'Elige un registro del inventario indicado.']);
            }
            $fields = $data->toArray();
            $scope = $data->only('type', 'resource_id', 'activity')->toArray();
            DB::table('raci')->where($scope)->whereNull('ends_at')->update(['ends_at' => now()]);
            $id = DB::table('raci')->insertGetId($fields + ['starts_at' => now()]);
            Audit::record('raci.created', 'raci', $id, $fields);
        });
    }

    public static function duty(array $fields): void
    {
        DB::transaction(function () use ($fields) {
            $ids = [$fields['primary_id'], $fields['substitute_id'], $fields['escalation_id']];
            $contacts = User::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $fields['starts_at'] = CarbonImmutable::parse($fields['starts_at'])->utc()->startOfSecond();
            $fields['ends_at'] = CarbonImmutable::parse($fields['ends_at'])->utc()->startOfSecond();
            if ($fields['ends_at']->lte($fields['starts_at'])) {
                throw ValidationException::withMessages(['ends_at' => 'El turno debe terminar después de su inicio.']);
            }
            if ($contacts->count() !== 3 || $contacts->contains(fn (User $user) => ! $user->enabled() || $user->hasRole('arranque')
                || ($user->expires_at && $user->expires_at->lt($fields['ends_at'])))) {
                throw ValidationException::withMessages(['primary_id' => 'Elige tres cuentas distintas habilitadas durante todo el turno.']);
            }
            $duty = Duty::schedule($fields);
            Audit::record('duty.created', 'duty', $duty->getKey(), $fields);
        });
    }
}
