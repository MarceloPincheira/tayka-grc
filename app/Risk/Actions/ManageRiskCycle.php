<?php

namespace App\Risk\Actions;

use App\Models\User;
use App\Risk\Data\RiskCycleData;
use App\Risk\Data\RiskReviewData;
use App\Risk\Models\Risk;
use App\Risk\Models\RiskCycle;
use App\Risk\Queries\RiskCycleQuery;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageRiskCycle
{
    public function __construct(private RiskCycleQuery $query) {}

    public function create(User $actor, RiskCycleData $data): int
    {
        return DB::transaction(function () use ($actor, $data) {
            abort_unless($actor->allows('manage', 'risks', null, $data->company_id, 'risks.cycle'), 403);
            $ids = Risk::whereIn('id', $data->risk_ids)->where('company_id', $data->company_id)->where('method', $data->method)
                ->orderBy('id')->lockForUpdate()->pluck('id');
            if ($ids->count() !== count($data->risk_ids)) {
                throw ValidationException::withMessages(['risk_ids' => 'Selecciona escenarios de la misma empresa y método.']);
            }
            $cycle = RiskCycle::create($data->except('risk_ids')->toArray() + ['created_by' => $actor->id]);
            $cycle->risks()->attach($ids);
            Audit::record('ciclo_riesgo.creado', 'risk_cycles', $cycle->id, $data->toArray());

            return $cycle->id;
        });
    }

    public function review(User $actor, int $id, int $risk, RiskReviewData $data): void
    {
        DB::transaction(function () use ($actor, $id, $risk, $data) {
            $cycle = $this->open($actor, $id, $risk);
            abort_if($data->strategy === 'accept' && ! $actor->allows('manage', 'risks', $risk, $cycle->company_id, 'risks.accept'), 403);
            $row = $this->query->rows($cycle, $risk)[0] ?? null;
            abort_if($row === null, 403);
            if (! $row['ready'] || $row['inherent']['id'] !== $data->inherent_id || $row['residual']['id'] !== $data->residual_id) {
                throw ValidationException::withMessages(['review' => 'Comprueba las evaluaciones del período y sus respaldos antes de revisar el tratamiento.']);
            }
            DB::table('risk_cycle_items')->where(['cycle_id' => $id, 'risk_id' => $risk])
                ->update($data->toArray() + ['reviewed_by' => $actor->id, 'reviewed_at' => now()]);
            Audit::record('ciclo_riesgo.revisado', 'risk_cycles', $id, ['risk_id' => $risk] + $data->toArray());
        });
    }

    public function close(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $cycle = $this->open($actor, $id);
            $cut = $this->query->cut($cycle);
            if (! collect($cut['rows'])->every('reviewed', true)) {
                throw ValidationException::withMessages(['cycle' => 'Actualiza las evaluaciones, los respaldos y los tratamientos pendientes antes de cerrar.']);
            }
            $cycle->snapshot = $cut;
            $cycle->closed_by = $actor->id;
            $cycle->closed_at = now();
            $cycle->save();
            Audit::record('ciclo_riesgo.cerrado', 'risk_cycles', $id, ['scenarios' => count($cut['rows'])]);
        });
    }

    private function open(User $actor, int $id, ?int $risk = null): RiskCycle
    {
        $cycle = $this->query->authorized($actor, $id, true, $risk);
        if ($cycle->closed_at) {
            throw ValidationException::withMessages(['cycle' => 'El ciclo cerrado conserva el resultado histórico.']);
        }

        return $cycle;
    }
}
