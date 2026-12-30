<?php

namespace App\Identity\Actions;

use App\Identity\Data\AssignmentData;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use App\Support\Services\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Assignment
{
    public static function finish(int $id): void
    {
        DB::transaction(function () use ($id) {
            $item = DB::table('assignments')->lockForUpdate()->where('id', $id)->firstOrFail();
            $start = CarbonImmutable::parse($item->starts_at);
            $time = CarbonImmutable::now()->startOfSecond();
            $end = $time->max($start);
            if ($item->ends_at && CarbonImmutable::parse($item->ends_at)->lte($end)) {
                throw ValidationException::withMessages(['assignment' => 'La asignación ya terminó o se canceló.']);
            }
            DB::table('assignments')->where('id', $id)->update(['ends_at' => $end]);
            Account::reviewAfterChange($item->person_id);
            Audit::record('assignment.ended', 'assignment', $id, [
                'person_id' => $item->person_id, 'company_id' => $item->company_id, 'previous_end' => $item->ends_at, 'ends_at' => $end,
            ]);
        });
    }

    public static function record(AssignmentData $data): void
    {
        DB::transaction(function () use ($data) {
            $start = CarbonImmutable::parse($data->starts_at)->utc()->startOfSecond();
            $end = $data->ends_at ? CarbonImmutable::parse($data->ends_at)->utc()->startOfSecond() : null;
            if ($end && $end->lte($start)) {
                throw ValidationException::withMessages(['ends_at' => 'Indica una fecha final posterior al inicio.']);
            }
            Account::activePerson($data->person_id);
            $account = User::where('person_id', $data->person_id)->lockForUpdate()->first();
            if ($account && AuditReaderPolicy::conflicts($account->id, $start, $end) && (
                DB::table('evidence_requests')->where(['company_id' => $data->company_id, 'owner_position_id' => $data->position_id])->exists()
                || Position::scheduledResponsibilities()->where(['s.company_id' => $data->company_id, 'e.owner_position_id' => $data->position_id])->exists()
            )) {
                throw ValidationException::withMessages(['person_id' => 'La lectura de auditoría coincide con encargos de evidencia del cargo.']);
            }
            $scope = $data->only('company_id', 'area_id', 'position_id', 'function_id')->toArray();
            if ($data->replaces_id) {
                $previous = DB::table('assignments')->where($scope)->lockForUpdate()->find($data->replaces_id);
                if (! is_object($previous) || $previous->person_id === $data->person_id || CarbonImmutable::parse($previous->starts_at)->gt($start)
                    || ($previous->ends_at && CarbonImmutable::parse($previous->ends_at)->lte($start->max(now())))) {
                    throw ValidationException::withMessages(['replaces_id' => 'Selecciona otro titular y comprueba la empresa, el cargo, el área, la función y las fechas.']);
                }
                DB::table('assignments')->where('id', $previous->id)->update(['ends_at' => $start]);
                Account::reviewAfterChange($previous->person_id);
            }
            $overlap = DB::table('assignments')->where($scope)->where('person_id', $data->person_id)
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhereColumn('ends_at', '>', 'starts_at'))
                ->when($end, fn ($q) => $q->where('starts_at', '<', $end))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $start))->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['person_id' => 'La persona ya tiene esa asignación en el período indicado.']);
            }
            $fields = $scope + ['person_id' => $data->person_id, 'replaces_id' => $data->replaces_id, 'starts_at' => $start, 'ends_at' => $end];
            $id = DB::table('assignments')->insertGetId($fields);
            Account::reviewAfterChange($data->person_id);
            Audit::record('assignment.created', 'assignment', $id, $fields);
        });
    }
}
