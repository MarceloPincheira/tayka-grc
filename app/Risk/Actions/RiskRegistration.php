<?php

namespace App\Risk\Actions;

use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Data\RiskData;
use App\Risk\Data\RiskOwnerData;
use App\Risk\Data\RiskTitleData;
use App\Risk\Models\Risk;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RiskRegistration
{
    public function __construct(private RiskPolicy $policy) {}

    public function register(User $actor, RiskData $data): int
    {
        return DB::transaction(function () use ($actor, $data) {
            abort_unless($actor->allows('manage', 'risks', null, $data->company_id, 'risks.create'), 403);
            if ($data->method === 'process') {
                $this->policy->inventory($actor, 'processes', (int) $data->process_id, $data->company_id);
            } else {
                $this->policy->inventory($actor, 'assets', (int) $data->asset_id, $data->company_id);
            }
            Position::require($data->owner_position_id);
            $risk = Risk::create($data->except('controls')->toArray());
            foreach ($data->controls as $control) {
                $this->policy->control($actor, $control, $data->company_id);
                DB::table('risk_controls')->insert(['risk_id' => $risk->id, 'control_id' => $control]);
            }
            Audit::record('riesgo.registrado', 'risks', $risk->id, [
                'method' => $data->method, 'controls' => $data->controls, 'owner_position_id' => $data->owner_position_id,
            ]);

            return $risk->id;
        });
    }

    public function rename(User $actor, string $resource, int $id, RiskTitleData $data): void
    {
        $event = match ($resource) {
            'risks' => 'riesgo.titulo',
            'actions' => 'accion.titulo',
            'incidents' => 'incidente.titulo',
            'audits' => 'auditoria.titulo',
            default => abort(404),
        };
        DB::transaction(function () use ($actor, $resource, $event, $id, $data) {
            $record = $this->policy->manage($actor, $resource, $id);
            if ($resource === 'audits') {
                abort_unless($actor->allows('view', $resource, $id, $record->company_id), 403);
            }
            abort_if(match ($resource) {
                'actions' => $record->progress >= 100,
                'incidents' => $record->status === 'cerrado',
                'audits' => $record->ends_on < today()->toDateString(),
                default => false,
            }, 409);
            if ($record->name !== $data->previous_name) {
                throw ValidationException::withMessages(['previous_name' => 'El título cambió. Actualiza la ficha antes de guardar.']);
            }
            if ($record->name !== $data->name) {
                DB::table($resource)->where('id', $id)->update(['name' => $data->name, 'updated_at' => now()]);
                Audit::record($event, $resource, $id, $data->toArray());
            }
        });
    }

    public function assignOwner(User $actor, int $id, RiskOwnerData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $risk = $this->policy->manage($actor, 'risks', $id);
            if ($risk->owner_position_id !== $data->previous_owner_position_id) {
                throw ValidationException::withMessages(['previous_owner_position_id' => 'El cargo propietario cambió. Revisa el cargo actual antes de guardar.']);
            }
            if ($risk->owner_position_id === $data->owner_position_id) {
                return;
            }
            Position::require($data->owner_position_id);
            Risk::whereKey($id)->update(['owner_position_id' => $data->owner_position_id, 'owner_id' => null]);
            Audit::record('riesgo.propietario', 'risks', $id, $data->toArray() + ['legacy_owner_removed' => $risk->owner_id !== null]);
        });
    }
}
