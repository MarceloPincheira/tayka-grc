<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\AssessmentData;
use App\Compliance\Models\ControlDecision;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssessControl
{
    public function execute(User $actor, int $id, AssessmentData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            // Las altas, ediciones y vinculaciones de medidas bloquean esta decisión en modo compartido.
            $decision = ControlDecision::query()->with('scope')->where('applicable', true)->lockForUpdate()->findOrFail($id);
            $scope = $decision->scope;
            abort_unless($actor->allows('update', 'control', $decision->control_id, $scope->company_id, 'control.assess'), 403);

            if ($scope->period_until < today()->toDateString()) {
                throw ValidationException::withMessages([
                    'measure' => 'El alcance ya terminó. Selecciona un período abierto para registrar la evaluación.',
                ]);
            }

            Position::require($data->owner_position_id);
            if ($data->version_id !== null) {
                Coverage::requireSupport($actor, $id, $data->version_id);
            }
            if ($data->document_version_id !== null) {
                $this->requirePublication($actor, $data->document_version_id);
            }

            // Las evaluaciones conservan los nombres que tenían las medidas al guardar.
            // Solo los clientes anteriores envían una descripción cuando aún no hay vínculos.
            $names = $decision->measures()->orderBy('control_measures.id')->pluck('control_measures.name');
            $assessment = $decision->assessments()->create([
                ...$data->toArray(),
                'measure' => $names->isNotEmpty() ? $names->implode("\n") : ($data->measure ?? ''),
                'author_id' => $actor->id,
                'created_at' => now(),
            ]);
            Audit::record('control.assess', 'control_decision', $id, ['assessment_id' => $assessment->id]);
        });
    }

    private function requirePublication(User $actor, int $versionId): void
    {
        $policy = DocumentPolicy::current()->where('v.id', $versionId)->first();
        if (! $policy || ! DocumentPolicy::download($actor, $policy)) {
            throw ValidationException::withMessages([
                'document_version_id' => 'Selecciona un documento publicado y vigente al que tengas acceso.',
            ]);
        }
    }
}
