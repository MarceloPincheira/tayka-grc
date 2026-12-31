<?php

namespace App\Risk\Actions;

use App\Models\User;
use App\Risk\Data\RiskDecisionData;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class RecordRiskDecision
{
    public function __construct(private RiskPolicy $policy) {}

    /** @param array<string, mixed> $input */
    public function execute(User $actor, int $riskId, array $input): void
    {
        DB::transaction(function () use ($actor, $riskId, $input) {
            $risk = $this->policy->manage($actor, 'risks', $riskId, ($input['kind'] ?? '') === 'excepcion' ? 'exception' : 'accept');
            $data = RiskDecisionData::validateAndCreate($input);
            $needsReview = $data->kind === 'excepcion';
            $decisionId = DB::table('risk_decisions')->insertGetId($data->toArray() + [
                'user_id' => $actor->id,
                'risk_id' => $riskId,
                'status' => $needsReview ? 'pendiente' : 'vigente',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($needsReview) {
                $this->proposeException($decisionId, $risk, $data);
            }

            Audit::record('riesgo.decision', 'risk_decisions', $decisionId, [
                'risk_id' => $riskId,
                'kind' => $data->kind,
            ]);
        });
    }

    private function proposeException(int $decisionId, object $risk, RiskDecisionData $data): void
    {
        $title = "Excepción #$decisionId para el riesgo #$risk->id";
        $details = implode("\n", [
            $risk->name,
            $data->conditions,
            'Límites · '.$data->limits,
            'Controles compensatorios · '.$data->compensation,
            'Revisión · '.$data->review_on,
            'Vencimiento · '.($data->expires_on ?? 'Sin plazo'),
        ]);
        $topic = Committee::propose('exception', $decisionId, $title, $details);
        DB::table('risk_decisions')->where('id', $decisionId)->update(['topic_id' => $topic->id]);
    }
}
