<?php

namespace App\Risk;

use App\Compliance\Coverage;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssessRisk
{
    public function __construct(private RiskPolicy $policy) {}

    public function execute(User $user, int $id, AssessmentData $data): void
    {
        DB::transaction(function () use ($user, $id, $data) {
            $risk = $this->policy->manage($user, 'risks', $id);
            $support = [];
            foreach ($data->controls as $control) {
                $this->policy->control($user, $control, $risk->company_id);
                $versions = Coverage::versions((int) $control, $risk->company_id, $data->assessed_on);
                if ($data->kind === 'residual' && ! $versions) {
                    throw ValidationException::withMessages(['controls' => "El control #$control no estaba verificado en esa fecha. Puede incluirlo en una simulación."]);
                }
                $support[$control] = $versions;
            }
            $score = $data->likelihood * $data->impact;
            $assessment = DB::table('risk_assessments')->insertGetId([
                ...$data->except('controls')->toArray(),
                'risk_id' => $id, 'user_id' => $user->id, 'created_at' => now(),
                'score' => $score, 'support' => json_encode($support, JSON_THROW_ON_ERROR),
            ]);
            Audit::record('riesgo.evaluado', 'risk_assessments', $assessment, ['risk_id' => $id, 'kind' => $data->kind, 'score' => $score]);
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
}
