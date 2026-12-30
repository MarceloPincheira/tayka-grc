<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\OwnerPositionData;
use App\Compliance\Models\ControlDecision;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Services\EvidenceNotices;
use App\Compliance\Services\Participants;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssignPendingOwner
{
    public function decision(User $actor, int $id, OwnerPositionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $decision = ControlDecision::query()->with('scope')->lockForUpdate()->findOrFail($id);

            abort_unless($actor->allows('manage', 'control', $decision->control_id, $decision->scope->company_id, 'control.owner'), 403);
            if ($decision->scope->period_until < today()->toDateString()) {
                throw ValidationException::withMessages(['owner_position_id' => 'El alcance ya terminó.']);
            }
            if ($decision->owner_position_id !== null || $decision->assessments()->whereNotNull('owner_position_id')->exists()) {
                throw ValidationException::withMessages([
                    'owner_position_id' => 'El control ya tiene un cargo responsable. Actualiza la vista.',
                ]);
            }

            Position::require($data->owner_position_id);
            $previousOwner = $decision->owner_id;
            $decision->owner_id = null;
            $decision->owner_position_id = $data->owner_position_id;
            $decision->save();

            Audit::record('control.decision.owner', 'control_decision', $id, [
                'previous_owner_id' => $previousOwner,
                'owner_position_id' => $data->owner_position_id,
            ]);
        });
    }

    public function evidence(User $actor, int $id, OwnerPositionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $task = DB::table('evidence_requests as r')
                ->join('control_decisions as d', 'd.id', 'r.decision_id')
                ->where('r.id', $id)
                ->lock('for update of r')
                ->firstOrFail(['r.*', 'd.control_id']);
            abort_unless(EvidencePolicy::assign($actor, $task), 403);
            if ($task->owner_position_id !== null || $task->status === 'approved') {
                throw ValidationException::withMessages(['owner_position_id' => 'Solo puedes completar el cargo de una solicitud sin asignar que siga pendiente.']);
            }
            Position::require($data->owner_position_id);
            Participants::lockPositionHolders($data->owner_position_id, [$task->company_id]);
            if (! Position::holders($task->company_id, $data->owner_position_id)) {
                throw ValidationException::withMessages(['owner_position_id' => 'Selecciona un cargo con un titular habilitado en esta empresa.']);
            }
            DB::table('evidence_requests')->where('id', $id)->update([
                'owner_id' => null,
                'owner_position_id' => $data->owner_position_id,
            ]);
            Audit::record('evidence.request.owner', 'evidence_request', $id,
                ['previous_owner_id' => $task->owner_id, 'owner_position_id' => $data->owner_position_id]);
            $task->owner_position_id = $data->owner_position_id;
            EvidenceNotices::notify($task, EvidenceNotices::batchKey($task),
                "$task->title · Revisa las solicitudes asignadas a tu cargo para el período del $task->period_from.", '/evidencias');
        });
    }
}
