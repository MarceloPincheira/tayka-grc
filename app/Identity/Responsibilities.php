<?php

namespace App\Identity;

use App\Compliance\Participants;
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

    public static function duty(DutyData $data): void
    {
        DB::transaction(function () use ($data) {
            $fields = $data->toArray();
            $fields['starts_at'] = CarbonImmutable::parse($data->starts_at)->utc()->startOfSecond();
            $fields['ends_at'] = CarbonImmutable::parse($data->ends_at)->utc()->startOfSecond();
            if ($fields['ends_at']->lte($fields['starts_at'])) {
                throw ValidationException::withMessages(['ends_at' => 'El turno debe terminar después de su inicio.']);
            }
            self::checkContacts($data, $fields['ends_at']);
            $duty = Duty::schedule($fields);
            Audit::record('duty.created', 'duty', $duty->getKey(), $fields);
        });
    }

    public static function relieve(int $id, DutyContactsData $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $duty = Duty::lockForUpdate()->findOrFail($id);
            $end = CarbonImmutable::parse($duty->ends_at);
            self::checkContacts($data, $end);
            $time = CarbonImmutable::now()->startOfSecond();
            if ($end->lte($time)) {
                throw ValidationException::withMessages(['primary_id' => 'El turno ya terminó. No se pueden cambiar contactos históricos.']);
            }
            $fields = $data->toArray();
            $previous = $duty->only(array_keys($fields));
            if ($previous == $fields) {
                throw ValidationException::withMessages(['primary_id' => 'Selecciona al menos un contacto nuevo.']);
            }
            if (CarbonImmutable::parse($duty->starts_at)->lt($time)) {
                // El intervalo ya transcurrido sigue resolviendo los contactos originales.
                $duty->update(['ends_at' => $time]);
                $duty = Duty::schedule($fields + $duty->only('service_id', 'severity') + ['starts_at' => $time, 'ends_at' => $end]);
            } else {
                $duty->update($fields);
            }
            Audit::record('duty.reassigned', 'duty', $duty->getKey(), ['previous_id' => $id, 'previous' => $previous, 'contacts' => $fields]);
        });
    }

    private static function checkContacts(DutyContactsData $data, CarbonImmutable $end): void
    {
        $ids = [$data->primary_id, $data->substitute_id, $data->escalation_id];
        $contacts = User::whereIn('id', $ids)->with('roles')->orderBy('id')->lockForUpdate()->get();
        if ($contacts->count() !== 3 || $contacts->contains(fn (User $user) => ! $user->enabled() || $user->hasRole('arranque')
            || ($user->expires_at && $user->expires_at->lt($end)))) {
            throw ValidationException::withMessages(['primary_id' => 'Elige tres cuentas distintas habilitadas durante todo el turno.']);
        }
        Participants::require($ids, 'primary_id');
    }
}
