<?php

namespace App\Compliance\Actions;

use App\Compliance\Models\ControlEquivalent;
use App\Compliance\Models\ControlSupport;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\ControlDocumentQuery;
use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReuseControlEvidence
{
    public function execute(User $actor, int $decisionId, int $versionId): void
    {
        DB::transaction(function () use ($actor, $decisionId, $versionId) {
            $today = today()->toDateString();
            $target = Coverage::decisions()
                ->where('d.id', $decisionId)
                ->where('d.applicable', true)
                ->firstOrFail();

            abort_unless($actor->allows('manage', 'control', $target->control_id, $target->company_id, 'control.reuse'), 403);
            if ($target->period_until < $today) {
                throw ValidationException::withMessages([
                    'version_id' => 'El alcance ya terminó. Selecciona un período abierto.',
                ]);
            }

            $file = DocumentPolicy::versions()->where('v.id', $versionId)->first();
            if (! $file || ! DocumentPolicy::download($actor, $file)) {
                throw ValidationException::withMessages(['version_id' => 'Selecciona una versión disponible.']);
            }

            $source = ControlDocumentQuery::sourceControlFor($versionId, $target, $today);
            if (! $source || ! ControlEquivalent::matches($source, $target->control_id)) {
                throw ValidationException::withMessages([
                    'version_id' => 'Verifique la correspondencia, el servicio, la empresa y el período cubierto.',
                ]);
            }

            ControlSupport::link($decisionId, $versionId);
            Audit::record('control.reuse', 'control_decision', $decisionId, ['version_id' => $versionId]);
        });
    }
}
