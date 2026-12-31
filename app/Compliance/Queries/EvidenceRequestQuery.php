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
    /**
     * @param  list<int>|null  $decisions
     * @return Collection<int, stdClass>
     */
    public function visibleTo(User $actor, ?array $decisions = null): Collection
    {
        if ($decisions === []) {
            return collect();
        }
        $requests = $this->requests($actor, $decisions);
        $fileAccess = $requests->filter(fn ($task) => $task->is_mine || $task->grant_file)->pluck('id');
        $events = $this->eventsByRequest($requests->pluck('id'), $requests->filter(fn ($task) => $task->is_mine || $task->grant_history)->pluck('id'));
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
            $task->control_url = $task->control_visible && $task->scope_from <= $today
                && $task->scope_until >= $today && $task->decided_on <= $today
                ? '/controles?tab=cobertura&decision_id='.$task->decision_id : null;
            unset($task->grant_file, $task->grant_history,$task->grant_assign,$task->extension_role, $task->segregation, $task->control_visible, $task->decided_on,
                $task->scope_from, $task->scope_until, $task->grant_view, $task->grant_upload,
                $task->grant_approve, $task->grant_manage, $task->grant_extend);
        }

        return $requests;
    }

    /**
     * Una solicitud visible iniciada cuenta una vez. Los vínculos reutilizados no crean solicitudes.
     *
     * @param  list<int>  $decisions
     * @return array<int, array{approved: int, required: int}>
     */
    public static function summaryByDecision(User $actor, array $decisions, string $date): array
    {
        if ($decisions === []) {
            return [];
        }
        $approved = Coverage::valid($date)
            ->join('control_support as cs', 'cs.version_id', 'v.id')
            ->whereColumn('cs.decision_id', 'r.decision_id')
            ->whereColumn('v.company_id', 'r.company_id')
            ->whereDate('cs.created_at', '<=', $date)
            ->where('r.status', 'approved')
            ->whereIntegerInRaw('r.decision_id', $decisions)
            ->select('r.id')->distinct();
        $groups = EvidencePolicy::visibleTo($actor)
            ->leftJoinSub($approved, 'valid', 'valid.id', 'r.id')
            ->whereIntegerInRaw('r.decision_id', $decisions)
            ->where('r.period_from', '<=', $date)
            ->groupBy('r.decision_id')
            ->selectRaw('r.decision_id, count(valid.id) as approved, count(*) as required')
            ->get();
        $result = [];
        foreach ($groups as $group) {
            $result[$group->decision_id] = ['approved' => $group->approved, 'required' => $group->required];
        }

        return $result;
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

    /**
     * @param  list<int>|null  $decisions
     * @return Collection<int, stdClass>
     */
    private function requests(User $actor, ?array $decisions): Collection
    {
        $visible = Coverage::visibleDecisions($actor)->select(['d.id', 'k.name'])->reorder();
        $query = EvidencePolicy::visibleTo($actor)
            ->when($decisions !== null, fn ($q) => $q->whereIntegerInRaw('r.decision_id', $decisions))
            ->leftJoinSub($visible, 'permitted', 'permitted.id', 'r.decision_id')
            ->join('controls as c', 'c.id', 'd.control_id')
            ->join('control_editions as edition', 'edition.id', 'd.edition_id')
            ->join('companies as k', 'k.id', 'r.company_id')
            ->leftJoin('positions as p', 'p.id', 'r.owner_position_id')
            ->orderByDesc('r.id')
            ->select([
                DB::raw("edition.framework = 'annex' and d.applicable as iso_evidence"),
                'r.id', 'r.schedule_id', 'r.decision_id', 'r.company_id',
                'r.owner_position_id', 'r.title', 'r.period_from', 'r.period_until',
                'r.original_due_on', 'r.due_on', 'r.status', 'c.code', 'k.name as company', 's.service',
                'permitted.name as control_name', 's.period_from as scope_from', 's.period_until as scope_until',
                DB::raw('permitted.id IS NOT NULL as control_visible'),
                DB::raw('date(d.created_at) as decided_on'),
                DB::raw('coalesce(rule.segregation, true) as segregation'),
                DB::raw("coalesce(p.name, 'Cargo pendiente') as owner"),
                DB::raw("coalesce(s.extension_role, rule.extension_role, 'oficial') as extension_role"),
            ]);

        return EvidencePolicy::projectGrants($actor, $query)->get();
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
        $task->can_submit = $task->is_mine || $task->grant_upload;
        $task->can_extend = $task->extension_role === 'oficial' ? (bool) $task->grant_extend : $actor->hasRole($task->extension_role);
        $task->can_assign = $task->owner_position_id === null
            && $task->status !== 'approved'
            && ($task->grant_manage || $task->grant_assign) && $task->control_visible;
        $task->can_review = $task->grant_approve
            && $task->versions->isNotEmpty()
            && (! $task->segregation || $actor->id !== $task->versions->first()['author_id']);
        $task->can_follow = (bool) $task->grant_manage;

        foreach ($task->events as $event) {
            $event->can_decide = $task->can_extend
                && $event->kind === 'extension'
                && $event->approved === null
                && (! $task->segregation || $actor->id !== $event->author_id);
        }
    }
}
