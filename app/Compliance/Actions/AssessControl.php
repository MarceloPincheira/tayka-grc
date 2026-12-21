<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\AssessmentData;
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
            $decision = Coverage::decisions()->where('d.id', $id)->where('applicable', true)->firstOrFail();
            abort_unless($actor->allows('update', 'control', $decision->control_id, $decision->company_id), 403);
            if ($decision->period_until < today()->toDateString()) {
                throw ValidationException::withMessages(['measure' => 'El alcance ya terminó. Selecciona un período abierto para registrar la evaluación.']);
            }
            Position::require($data->owner_position_id);
            if ($data->version_id !== null) {
                Coverage::requireSupport($actor, $id, $data->version_id);
            }
            if ($data->document_version_id !== null) {
                $policy = DocumentPolicy::current()->where('v.id', $data->document_version_id)->first();
                if (! $policy || ! DocumentPolicy::download($actor, $policy)) {
                    throw ValidationException::withMessages(['document_version_id' => 'Selecciona un documento publicado y vigente al que tengas acceso.']);
                }
            }
            $assessment = DB::table('control_assessments')->insertGetId($data->toArray() + [
                'decision_id' => $id, 'author_id' => $actor->id, 'created_at' => now(),
            ]);
            Audit::record('control.assess', 'control_decision', $id, ['assessment_id' => $assessment]);
        });
    }
}
