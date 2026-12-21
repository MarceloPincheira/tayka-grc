<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\EvidenceEventData;
use App\Compliance\Data\ExtensionDecisionData;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Services\EvidenceNotices;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FollowEvidence
{
    /** @param Closure(string): EvidenceEventData $validate */
    public function record(User $actor, int $id, Closure $validate): void
    {
        DB::transaction(function () use ($actor, $id, $validate) {
            $task = $this->lockRequest($id);
            $event = $validate($task->due_on);
            $canRecord = in_array($event->kind, ['promise', 'extension'], true)
                ? EvidencePolicy::submit($actor, $task)
                : $actor->allows('manage', 'evidence', $id, $task->company_id);
            abort_unless($canRecord, 403);
            abort_if($task->status === 'approved', 409);

            if ($event->kind === 'extension') {
                $this->requireNoPendingExtension($id);
            }

            $eventId = DB::table('evidence_events')->insertGetId($event->toArray() + [
                'request_id' => $id,
                'author_id' => $actor->id,
                'created_at' => now(),
            ]);
            Audit::record('evidence.'.$event->kind, 'evidence_request', $id, ['event_id' => $eventId]);

            if ($event->kind === 'extension') {
                $this->notifyReviewers($task, $actor, $eventId);
            }
        });
    }

    /** @param Closure(): ExtensionDecisionData $validate */
    public function decideExtension(User $actor, int $id, Closure $validate): void
    {
        DB::transaction(function () use ($actor, $id, $validate) {
            $event = DB::table('evidence_events')
                ->where('id', $id)
                ->where('kind', 'extension')
                ->lockForUpdate()
                ->firstOrFail();
            $task = $this->lockRequest($event->request_id);

            abort_unless($this->canDecide($actor, $task, $event->author_id), 403);
            abort_if($event->approved !== null || $task->status === 'approved', 409);

            $this->applyDecision($actor, $task, $event, $validate());
        });
    }

    private function lockRequest(int $id): object
    {
        return DB::table('evidence_requests')->where('id', $id)->lockForUpdate()->firstOrFail();
    }

    private function requireNoPendingExtension(int $requestId): void
    {
        $pending = DB::table('evidence_events')
            ->where('request_id', $requestId)
            ->where('kind', 'extension')
            ->whereNull('approved')
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages(['kind' => 'Ya existe una prórroga pendiente.']);
        }
    }

    private function canDecide(User $actor, object $task, int $authorId): bool
    {
        return EvidencePolicy::extend($actor, $task)
            && EvidencePolicy::segregated($actor, $task->company_id, $authorId);
    }

    private function notifyReviewers(object $task, User $author, int $eventId): void
    {
        foreach (User::where('active', true)->get() as $reviewer) {
            if ($this->canDecide($reviewer, $task, $author->id)) {
                Inbox::send(
                    $reviewer->id,
                    "extension.request.$eventId",
                    "Prórroga solicitada · evidencia #$task->id",
                    "/evidencias?request_id=$task->id",
                );
            }
        }
    }

    private function applyDecision(User $actor, object $task, object $event, ExtensionDecisionData $decision): void
    {
        DB::table('evidence_events')->where('id', $event->id)->update($decision->toArray() + [
            'reviewer_id' => $actor->id,
            'reviewed_at' => now(),
        ]);
        if ($decision->approved) {
            DB::table('evidence_requests')->where('id', $task->id)->update(['due_on' => $event->date]);
        }

        Audit::record('evidence.extension.decide', 'evidence_event', $event->id, [
            'approved' => $decision->approved,
            'date' => $event->date,
        ]);
        $result = $decision->approved ? 'aprobada' : 'rechazada';
        EvidenceNotices::notify(
            $task,
            "extension.review.$event->id",
            "Prórroga $result · solicitud #$task->id",
        );
    }
}
