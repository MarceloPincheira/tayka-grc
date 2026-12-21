<?php

namespace App\Workspace\Actions;

use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\IndicatorData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveIndicator
{
    public function execute(User $actor, IndicatorData $input, ?int $id = null): void
    {
        DB::transaction(function () use ($actor, $input, $id) {
            $current = $id === null ? null : DB::table('indicators')->where('id', $id)->lockForUpdate()->firstOrFail();
            $company = $current->company_id ?? $input->company_id;
            abort_unless($actor->allows('manage', 'dashboard', null, $company), 403);
            if ($company !== $input->company_id || ! DB::table('companies')->where('id', $company)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['company_id' => 'Selecciona una empresa válida. La empresa de un indicador existente se conserva.']);
            }
            if (DB::table('indicators')->where('company_id', $company)->where('name', $input->name)
                ->when($id !== null, fn ($q) => $q->where('id', '<>', $id))->exists()) {
                throw ValidationException::withMessages(['name' => 'Ya existe un indicador con este nombre en la empresa.']);
            }
            if ($current && DB::table('measurements')->where('indicator_id', $id)->exists()) {
                foreach (['unit', 'kind'] as $field) {
                    if ($current->$field !== $input->$field) {
                        throw ValidationException::withMessages([$field => 'El indicador ya tiene mediciones. Conserva el tipo y la unidad originales.']);
                    }
                }
            }
            $fields = $input->toArray();
            if ($input->kind !== 'OKR') {
                $fields['objective'] = null;
            }
            if ($id === null) {
                $id = DB::table('indicators')->insertGetId($fields + ['created_at' => now(), 'updated_at' => now()]);
                Audit::record('indicator.created', 'indicators', $id, $fields);

                return;
            }
            DB::table('indicators')->where('id', $id)->update($fields + ['updated_at' => now()]);
            Audit::record('indicator.updated', 'indicators', $id, $fields);
        });
    }
}
