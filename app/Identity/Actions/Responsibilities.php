<?php

namespace App\Identity\Actions;

use App\Identity\Data\RaciData;
use App\Identity\Models\Position;
use App\Identity\Services\PositionSeparation;
use App\Identity\Services\RaciDistribution;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Responsibilities
{
    public static function raci(RaciData $data): void
    {
        DB::transaction(function () use ($data) {
            PositionSeparation::ensure($data->accountable_position_id, $data->responsible_position_id, 'accountable_position_id');
            Position::require($data->responsible_position_id, 'responsible_position_id');
            Position::require($data->accountable_position_id, 'accountable_position_id');
            $item = in_array($data->type, RaciData::TYPES, true) ? DB::table($data->type)->lockForUpdate()->find($data->resource_id) : null;
            if (! is_object($item)) {
                throw ValidationException::withMessages(['resource_id' => 'Elige un registro del inventario indicado.']);
            }
            $scope = $data->only('type', 'resource_id', 'activity')->toArray();
            $current = DB::table('raci')->where($scope)->whereNull('ends_at');
            $prior = (clone $current)->lockForUpdate()->first(['id', 'inform_all_others', 'responsible_position_id', 'accountable_position_id', 'consulted_position_id', 'informed_position_id']);
            if ($prior?->id !== $data->previous_id) {
                throw ValidationException::withMessages(['previous_id' => 'La actividad cambió. Cierra el editor y revisa los cargos vigentes antes de volver a guardar.']);
            }

            $before = $prior ? RaciDistribution::read('raci', $prior) : null;
            $lists = $data->distribution();
            if ($data->consulted_position_ids !== null) {
                RaciDistribution::validate($lists, $data->inform_all_others, $data->responsible_position_id, $data->accountable_position_id);
            } else {
                // Un formulario anterior no muestra los cargos adicionales ni las excepciones.
                if ($before && (count($before['consulted_position_ids']) > 1 || count($before['informed_position_ids']) > 1 || $before['excluded_position_ids'])) {
                    throw ValidationException::withMessages(['previous_id' => 'Actualiza la matriz para revisar todos los cargos de la actividad.']);
                }
                foreach (['consulted_position_id', 'informed_position_id'] as $role) {
                    if ($data->{$role} !== null) {
                        Position::require($data->{$role}, $role);
                    }
                }
            }
            if ($before === $lists && $prior->inform_all_others === $data->inform_all_others
                && $prior->responsible_position_id === $data->responsible_position_id
                && $prior->accountable_position_id === $data->accountable_position_id) {
                return;
            }

            $at = now();
            $previousRoles = [];
            if ($prior) {
                $previousRoles = array_filter([$prior->responsible_position_id, $prior->accountable_position_id,
                    ...$before['consulted_position_ids'], ...$before['informed_position_ids']]);
                $closing = ['ends_at' => $at];
                if ($prior->inform_all_others) {
                    $others = Position::query()->whereNotIn('id', [...$previousRoles, ...$before['excluded_position_ids']])->orderBy('id')->pluck('id');
                    $closing['informed_snapshot'] = json_encode($others, JSON_THROW_ON_ERROR);
                }
                $current->update($closing);
            }
            $fields = $data->only('responsible_position_id', 'accountable_position_id', 'inform_all_others')->toArray() + RaciDistribution::primary($lists);
            $id = DB::table('raci')->insertGetId($scope + $fields + ['starts_at' => $at]);
            RaciDistribution::sync('raci', $id, $lists);

            // Solo los titulares explícitos de las dos versiones participan en la revisión de accesos.
            $affected = [...$previousRoles, $data->responsible_position_id, $data->accountable_position_id,
                ...$lists['consulted_position_ids'], ...$lists['informed_position_ids']];
            $holders = Position::current()->whereIn('a.position_id', array_unique($affected))
                ->when($item->company_id ?? null, fn ($q, $company) => $q->where('a.company_id', $company))
                ->orderBy('a.person_id')->distinct()->pluck('a.person_id');
            foreach ($holders as $person) {
                Account::reviewAfterChange($person);
            }
            Audit::record('raci.created', 'raci', $id, $fields + $lists + [
                'type' => $data->type, 'resource_id' => $data->resource_id, 'previous_id' => $data->previous_id,
                'before' => $prior ? (array) $prior + $before : null,
            ]);
        });
    }
}
