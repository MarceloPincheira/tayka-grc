<?php

namespace App\Risk\Actions;

use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Risk\Data\AssessmentData;
use App\Risk\Policies\RiskPolicy;
use App\Risk\Services\RiskScoring;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssessRisk
{
    public function __construct(private RiskPolicy $policy) {}

    public function execute(User $user, int $id, AssessmentData $data): void
    {
        DB::transaction(function () use ($user, $id, $data) {
            $risk = $this->policy->manage($user, 'risks', $id, $data->kind === 'simulacion' ? 'simulate' : 'assess');
            $baseline = $this->baseline($id, $data);
            $point = RiskScoring::calculate($risk->method, $data, $baseline
                ? json_decode($baseline->factors, true, flags: JSON_THROW_ON_ERROR) : []);
            if ($data->kind === 'residual' && $baseline && $point['score'] < $baseline->score && ! $data->controls) {
                throw ValidationException::withMessages(['controls' => 'Selecciona controles verificados para justificar la reducción del riesgo.']);
            }
            $support = [];
            foreach ($data->controls as $control) {
                $this->policy->control($user, $control, $risk->company_id);
                $versions = Coverage::versions((int) $control, $risk->company_id, $data->assessed_on);
                if ($data->kind === 'residual' && ! $versions) {
                    throw ValidationException::withMessages(['controls' => "El control #$control no estaba verificado en esa fecha. Puede incluirlo en una simulación."]);
                }
                $support[$control] = $versions;
            }
            $assessment = DB::table('risk_assessments')->insertGetId([
                ...$data->only('kind', 'assessed_on', 'justification', 'baseline_id')->toArray(),
                'risk_id' => $id, 'user_id' => $user->id, 'created_at' => now(),
                ...$point,
                'factors' => $point['factors'] === null ? null : json_encode($point['factors'], JSON_THROW_ON_ERROR),
                'support' => json_encode($support, JSON_THROW_ON_ERROR),
            ]);
            $changes = ['risk_id' => $id, 'kind' => $data->kind];
            if ($data->kind !== 'simulacion') {
                $changes['score'] = $point['score'];
            }
            Audit::record('riesgo.evaluado', 'risk_assessments', $assessment, $changes);
            if ($data->kind === 'simulacion') {
                return;
            }
            foreach (array_keys($support) as $control) {
                DB::table('risk_controls')->insertOrIgnore(['risk_id' => $id, 'control_id' => $control]);
            }
            if (DB::table('risk_decisions')->where(['risk_id' => $id, 'status' => 'vigente'])->exists()) {
                Committee::informOfficers("evaluacion.$assessment", "Cambió la evaluación del riesgo #$id. Revise las condiciones de sus decisiones.", "/riesgos?id=$id");
            }
        });
    }

    private function baseline(int $risk, AssessmentData $data): ?object
    {
        if ($data->baseline_id === null) {
            return null;
        }
        $latest = DB::table('risk_assessments')->where(['risk_id' => $risk, 'kind' => 'inherente'])
            ->where('assessed_on', '<=', $data->assessed_on)
            ->orderByDesc('assessed_on')->orderByDesc('id')->first(['id', 'factors', 'score']);
        if ($latest?->id !== $data->baseline_id || ! $latest->factors) {
            throw ValidationException::withMessages(['baseline_id' => 'Revisa el último inherente de la fecha seleccionada antes de guardar.']);
        }

        return $latest;
    }
}
