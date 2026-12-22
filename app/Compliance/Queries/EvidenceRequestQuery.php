<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class EvidenceRequestQuery
{
    /** @return Collection<int, stdClass> */
    public function visibleTo(User $actor): Collection
    {
        $requests = $this->requests($actor);
        $fileAccess = $requests->filter(fn ($task) => EvidencePolicy::file($actor, $task))->pluck('id');
        $events = $this->eventsByRequest($requests->pluck('id'), $fileAccess);
        $versions = DocumentPolicy::versions()
            ->whereIn('doc.request_id', $fileAccess)
            ->whereNotNull('v.confirmed_at')
            ->orderByDesc('v.id')
            ->get()
            ->map(fn ($version) => DocumentPolicy::summary($version))
            ->groupBy('request_id');

        $today = today()->toDateString();
        foreach ($requests as $task) {
            $task->events = $events->get($task->id, collect());
            $task->versions = $versions->get($task->id, collect());
            $task->late = $task->due_on < $today && in_array($task->status, ['open', 'observed'], true);
            $this->addPermissions($actor, $task);
            unset($task->extension_role, $task->owner_id, $task->control_id);
        }

        return $requests;
    }

    /**
     * @param  list<int>  $decisions
     * @return array<int, list<array{id: int, title: string, status: string, due_on: string}>>
     */
    public static function openByDecision(User $actor, array $decisions): array
    {
        if ($decisions === []) {
            return [];
        }

        $requests = EvidencePolicy::visibleTo($actor)
            ->whereIntegerInRaw('r.decision_id', $decisions)
            ->whereIn('r.status', ['open', 'observed', 'review'])
            ->orderBy('r.due_on')->orderBy('r.id')
            ->get(['r.decision_id', 'r.id', 'r.title', 'r.status', 'r.due_on']);
        $grouped = [];
        foreach ($requests as $request) {
            $grouped[$request->decision_id][] = [
                'id' => $request->id,
                'title' => $request->title,
                'status' => $request->status,
                'due_on' => $request->due_on,
            ];
        }

        return $grouped;
    }

    /** @return Collection<int, stdClass> */
    private function requests(User $actor): Collection
    {
        return EvidencePolicy::visibleTo($actor)
            ->join('controls as c', 'c.id', 'd.control_id')
            ->join('companies as k', 'k.id', 'r.company_id')
            ->leftJoin('positions as p', 'p.id', 'r.owner_position_id')
            ->orderByDesc('r.id')
            ->get([
                'r.id', 'r.schedule_id', 'r.decision_id', 'd.control_id', 'r.company_id',
                'r.owner_id', 'r.owner_position_id', 'r.title', 'r.period_from', 'r.period_until',
                'r.original_due_on', 'r.due_on', 'r.status', 'c.code', 'k.name as company', 's.service',
                DB::raw("coalesce(p.name, 'Cargo pendiente') as owner"),
                DB::raw("coalesce(s.extension_role, rule.extension_role, 'oficial') as extension_role"),
            ]);
    }

    /**
     * Quien solo decide prórrogas ve las solicitudes pendientes, sin historial ni adjuntos.
     *
     * @param  Collection<int, int>  $requests
     * @param  Collection<int, int>  $fileAccess
     * @return Collection<array-key, Collection<int, stdClass>>
     */
    private function eventsByRequest(Collection $requests, Collection $fileAccess): Collection
    {
        return DB::table('evidence_events')
            ->whereIn('request_id', $requests)
            ->where(fn ($events) => $events
                ->whereIn('request_id', $fileAccess)
                ->orWhere(fn ($pending) => $pending->where('kind', 'extension')->whereNull('approved')))
            ->orderByDesc('id')
            ->get([
                'id', 'request_id', 'kind', 'note', 'date', 'author_id',
                'created_at', 'approved', 'comment', 'reviewed_at',
            ])
            ->groupBy('request_id');
    }

    private function addPermissions(User $actor, object $task): void
    {
        $task->can_submit = EvidencePolicy::submit($actor, $task);
        $task->can_extend = EvidencePolicy::extend($actor, $task);
        $task->can_assign = $task->owner_position_id === null
            && $task->status !== 'approved'
            && EvidencePolicy::assign($actor, $task);
        $task->can_review = $actor->allows('approve', 'evidence', $task->id, $task->company_id)
            && $task->versions->isNotEmpty()
            && EvidencePolicy::segregated($actor, $task->company_id, $task->versions->first()['author_id']);
        $task->can_follow = $actor->allows('manage', 'evidence', $task->id, $task->company_id);

        foreach ($task->events as $event) {
            $event->can_decide = $task->can_extend
                && $event->kind === 'extension'
                && $event->approved === null
                && EvidencePolicy::segregated($actor, $task->company_id, $event->author_id);
        }
    }
}
