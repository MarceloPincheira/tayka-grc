<?php

namespace App\Workspace\Actions;

use App\Identity\Models\Company;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\IndicatorData;
use App\Workspace\Data\MeasurementData;
use App\Workspace\Models\Indicator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveIndicator
{
    /** @param array<string, mixed> $input */
    public function measure(User $actor, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $id, $input) {
            $indicator = Indicator::lockForUpdate()->findOrFail($id);
            abort_unless($actor->allows('manage', 'dashboard', null, $indicator->company_id), 403);

            $data = MeasurementData::validateAndCreate(['indicator_id' => $id] + $input);
            $fields = $data->only('period', 'value')->toArray();
            $indicator->history()->create($fields + ['user_id' => $actor->id]);
            Audit::record('indicator.measured', 'indicators', $id, $fields);
        });
    }

    public function execute(User $actor, IndicatorData $input, ?int $id = null): void
    {
        DB::transaction(function () use ($actor, $input, $id) {
            $indicator = $id === null ? new Indicator : Indicator::lockForUpdate()->findOrFail($id);
            $company = $indicator->company_id ?? $input->company_id;
            abort_unless($actor->allows('manage', 'dashboard', null, $company), 403);

            $this->validateCompanyAndName($input, $company, $id);
            $this->preserveHistory($indicator, $input);

            $fields = $input->toArray();
            if ($input->kind !== 'OKR') {
                $fields['objective'] = null;
            }
            $indicator->fill($fields)->save();

            $event = $id === null ? 'indicator.created' : 'indicator.updated';
            Audit::record($event, 'indicators', $indicator->id, $fields);
        });
    }

    private function validateCompanyAndName(IndicatorData $input, int $company, ?int $id): void
    {
        if ($company !== $input->company_id || ! Company::lockForUpdate()->find($company)) {
            throw ValidationException::withMessages([
                'company_id' => 'Selecciona una empresa válida. La empresa de un indicador existente se conserva.',
            ]);
        }

        $duplicate = Indicator::where('company_id', $company)
            ->where('name', $input->name)
            ->when($id !== null, fn ($query) => $query->whereKeyNot($id))
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'Ya existe un indicador con este nombre en la empresa.',
            ]);
        }
    }

    private function preserveHistory(Indicator $indicator, IndicatorData $input): void
    {
        if (! $indicator->exists || ! $indicator->history()->exists()) {
            return;
        }

        foreach (['unit', 'kind'] as $field) {
            if ($indicator->$field !== $input->$field) {
                throw ValidationException::withMessages([
                    $field => 'El indicador ya tiene mediciones. Conserva el tipo y la unidad originales.',
                ]);
            }
        }
    }
}
