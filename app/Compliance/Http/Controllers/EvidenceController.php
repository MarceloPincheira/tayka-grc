<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\AssignPendingOwner;
use App\Compliance\Actions\ProcessEvidence;
use App\Compliance\Actions\ReviewEvidence;
use App\Compliance\Data\OwnerPositionData;
use App\Compliance\Data\ReviewData;
use App\Compliance\Data\ScheduleData;
use App\Compliance\Data\ScheduleReviewData;
use App\Compliance\Models\EvidenceSchedule;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\Coverage;
use App\Compliance\Queries\DocumentUses;
use App\Compliance\Services\EvidenceNotices;
use App\Compliance\Services\Participants;
use App\Compliance\Services\VersionVault;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class EvidenceController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $manage = $user->allows('manage', 'document');
        $officer = $user->hasRole('oficial');
        $decisions = Coverage::decisions()->where('applicable', true)->get()
            ->filter(fn ($cell) => EvidencePolicy::request($user, $cell))
            ->map(fn ($cell) => ['id' => $cell->id, 'company_id' => $cell->company_id,
                'control_id' => $cell->control_id, 'scope_id' => $cell->scope_id,
                'period_from' => $cell->period_from, 'period_until' => $cell->period_until,
                'label' => "$cell->company · $cell->service · $cell->code · $cell->period_from / $cell->period_until"])->values();
        $items = DB::table('evidence_requests as r')->join('control_decisions as d', 'd.id', 'r.decision_id')
            ->join('control_scopes as s', 's.id', 'd.scope_id')->join('controls as c', 'c.id', 'd.control_id')
            ->join('companies as k', 'k.id', 'r.company_id')->leftJoin('positions as p', 'p.id', 'r.owner_position_id')
            ->leftJoin('evidence_rules as rule', 'rule.company_id', 'r.company_id')
            ->orderByDesc('r.id')->get([
                'r.id', 'r.schedule_id', 'r.decision_id', 'd.control_id', 'r.company_id', 'r.owner_id', 'r.owner_position_id', 'r.title', 'r.period_from', 'r.period_until',
                'r.original_due_on', 'r.due_on', 'r.status', 'c.code', 'k.name as company', 's.service', DB::raw("coalesce(p.name, 'Cargo pendiente') as owner"),
                DB::raw("coalesce(s.extension_role, rule.extension_role, 'oficial') as extension_role"),
            ])
            ->filter(fn ($row) => EvidencePolicy::view($user, $row))->values();
        $ids = $items->pluck('id');
        $fileAccess = $items->filter(fn ($item) => EvidencePolicy::file($user, $item))->pluck('id');
        $events = DB::table('evidence_events')->whereIn('request_id', $ids)
            ->where(fn ($q) => $q->whereIn('request_id', $fileAccess)
                ->orWhere(fn ($pending) => $pending->where('kind', 'extension')->whereNull('approved')))
            ->orderByDesc('id')->get(['id', 'request_id', 'kind', 'note', 'date', 'author_id', 'created_at', 'approved', 'comment', 'reviewed_at'])
            ->groupBy('request_id');
        $versions = DocumentPolicy::versions()->whereIn('doc.request_id', $fileAccess)->whereNotNull('v.confirmed_at')->orderByDesc('v.id')
            ->get()->map(fn ($v) => DocumentPolicy::summary($v))->groupBy('request_id');
        foreach ($items as $item) {
            $item->events = $events->get($item->id, collect());
            $item->versions = $versions->get($item->id, collect());
            $item->can_submit = EvidencePolicy::submit($user, $item);
            $item->can_extend = EvidencePolicy::extend($user, $item);
            $item->can_assign = $item->owner_position_id === null && $item->status !== 'approved' && EvidencePolicy::assign($user, $item);
            unset($item->extension_role, $item->owner_id, $item->control_id);
            $item->can_review = $user->allows('approve', 'evidence', $item->id, $item->company_id)
                && $item->versions->isNotEmpty() && EvidencePolicy::segregated($user, $item->company_id, $item->versions->first()['author_id']);
            $item->can_follow = $user->allows('manage', 'evidence', $item->id, $item->company_id);
            foreach ($item->events as $event) {
                $event->can_decide = $item->can_extend && $event->kind === 'extension' && $event->approved === null
                    && EvidencePolicy::segregated($user, $item->company_id, $event->author_id);
            }
            $item->late = $item->due_on < today()->toDateString() && in_array($item->status, ['open', 'observed']);
        }
        $documents = DocumentPolicy::page($user);
        $hasManagedDocument = $documents['versions']->contains('can_manage', true);
        $companies = $decisions->pluck('company_id')->merge($items->where('can_assign', true)->pluck('company_id'))->unique()->values();
        Audit::record('evidence.view', 'user', $user->id);

        return Inertia::render('Compliance/Evidence', [
            'today' => today()->toDateString(), 'manage' => $manage, 'officer' => $officer,
            'schedules' => $officer ? EvidenceSchedule::query()->leftJoin('positions as p', 'p.id', 'evidence_schedules.owner_position_id')
                ->leftJoin('users as creator', 'creator.id', 'evidence_schedules.requested_by')
                ->whereNotNull('next_start')->where('interval_days', '>', 0)->orderBy('next_start')->orderBy('evidence_schedules.id')
                ->get(['evidence_schedules.id', 'title', 'owner_position_id', DB::raw("coalesce(p.name, 'Cargo pendiente') as owner"), 'creator.name as creator',
                    'decision_ids', 'interval_days', 'next_start', 'paused_reason']) : [],
            'scopes' => $officer ? DB::table('control_scopes')->get(['id', 'company_id', 'service', 'period_from', 'period_until', 'extension_role']) : [], 'items' => $items, 'decisions' => $decisions,
            'companies' => $manage || $officer ? DB::table('companies')->get(['id', 'name']) : [],
            'positions' => $manage || $officer || $companies->isNotEmpty() ? Position::options() : [],
            'staffed' => Position::staffed($companies->all()),
            'users' => $manage || $hasManagedDocument ? Participants::eligible()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => $u->only('id', 'name')) : [],
            'rules' => $officer ? DB::table('evidence_rules')->get() : [],
            'roles' => $officer ? DB::table('roles')->whereNotIn('name', ['arranque', 'tecnico'])->pluck('name') : [],
            ...$documents,
            'documentUses' => DocumentUses::forVersions($user, $documents['versions']->pluck('id')),
        ]);
    }

    public function rules(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $data = $request->validate(['company_id' => 'required|integer|exists:companies,id', 'segregation' => 'required|boolean',
            'extension_role' => 'required_without:scope_id|nullable|string|not_in:arranque,tecnico|exists:roles,name',
            'scope_id' => 'nullable|integer']);
        DB::transaction(function () use ($data) {
            if (isset($data['scope_id'])) {
                $scope = DB::table('control_scopes')->where('company_id', $data['company_id'])->where('id', $data['scope_id']);
                if (! $scope->update(['extension_role' => $data['extension_role'] ?? null])) {
                    throw ValidationException::withMessages(['scope_id' => 'Este alcance no pertenece a la empresa.']);
                }
            } else {
                unset($data['scope_id']);
                DB::table('evidence_rules')->upsert([$data], ['company_id']);
            }
            Audit::record('evidence.rules', 'company', $data['company_id'], $data);
        });

        return back();
    }

    public function schedule(Request $request): RedirectResponse
    {
        ProcessEvidence::schedule($request->user(), ScheduleData::validateAndCreate($request->all()));

        return back();
    }

    public function assignOwner(Request $request, int $id, AssignPendingOwner $assign): RedirectResponse
    {
        $assign->evidence($request->user(), $id, OwnerPositionData::validateAndCreate($request->all()));

        return back()->with('success', 'Cargo asignado a la solicitud.');
    }

    public function reviewSchedule(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        ProcessEvidence::review($request->user(), $id, ScheduleReviewData::validateAndCreate($request->all()));

        return back();
    }

    public function follow(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $task = DB::table('evidence_requests')->where('id', $id)->lockForUpdate()->firstOrFail();
            $data = $request->validate(['kind' => 'required|in:promise,extension,follow,escalate', 'note' => 'required|string|max:4000',
                'date' => 'nullable|required_if:kind,promise,extension|date_format:Y-m-d|after:'.$task->due_on]);
            abort_unless(in_array($data['kind'], ['promise', 'extension']) ? EvidencePolicy::submit($user, $task)
                : $user->allows('manage', 'evidence', $id, $task->company_id), 403);
            abort_if($task->status === 'approved', 409);
            if ($data['kind'] === 'extension' && DB::table('evidence_events')->where('request_id', $id)->where('kind', 'extension')->whereNull('approved')->exists()) {
                throw ValidationException::withMessages(['kind' => 'Ya existe una prórroga pendiente.']);
            }
            $event = DB::table('evidence_events')->insertGetId($data + ['request_id' => $id, 'author_id' => $user->id, 'created_at' => now()]);
            Audit::record('evidence.'.$data['kind'], 'evidence_request', $id, ['event_id' => $event]);
            if ($data['kind'] === 'extension') {
                foreach (User::where('active', true)->get() as $reviewer) {
                    if (EvidencePolicy::extend($reviewer, $task) && EvidencePolicy::segregated($reviewer, $task->company_id, $user->id)) {
                        Inbox::send($reviewer->id, "extension.request.$event", "Prórroga solicitada · evidencia #$id", "/evidencias?request_id=$id");
                    }
                }
            }
        });

        return back();
    }

    public function extend(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $event = DB::table('evidence_events')->where('id', $id)->where('kind', 'extension')->lockForUpdate()->firstOrFail();
            $task = DB::table('evidence_requests')->where('id', $event->request_id)->lockForUpdate()->firstOrFail();
            abort_unless(EvidencePolicy::extend($user, $task) && EvidencePolicy::segregated($user, $task->company_id, $event->author_id), 403);
            abort_if($event->approved !== null || $task->status === 'approved', 409);
            $data = $request->validate(['approved' => 'required|boolean', 'comment' => 'required|string|max:4000']);
            DB::table('evidence_events')->where('id', $id)->update($data + ['reviewer_id' => $user->id, 'reviewed_at' => now()]);
            if ($data['approved']) {
                DB::table('evidence_requests')->where('id', $task->id)->update(['due_on' => $event->date]);
            }
            Audit::record('evidence.extension.decide', 'evidence_event', $id, ['approved' => $data['approved'], 'date' => $event->date]);
            $result = $data['approved'] ? 'aprobada' : 'rechazada';
            EvidenceNotices::notify($task, "extension.review.$id", "Prórroga $result · solicitud #$task->id");
        });

        return back();
    }

    public function submit(Request $request, int $id): RedirectResponse
    {
        $task = DB::table('evidence_requests')->where('id', $id)->firstOrFail();
        $user = $request->user();
        abort_unless(EvidencePolicy::submit($user, $task), 403);
        abort_unless(in_array($task->status, ['open', 'observed']), 409);
        $file = $request->validate(['file' => VersionVault::FILE, 'valid_until' => 'required|date_format:Y-m-d|after_or_equal:today']);
        VersionVault::store($user, $file['file'], ['request_id' => $id, 'title' => $task->title, 'kind' => 'evidence', 'company_id' => $task->company_id],
            ['valid_from' => today()->toDateString(), 'valid_until' => $file['valid_until']], function () use ($id, $user) {
                $task = DB::table('evidence_requests')->where('id', $id)->lockForUpdate()->firstOrFail();
                abort_unless(EvidencePolicy::submit($user->refresh(), $task), 403);
                abort_unless(in_array($task->status, ['open', 'observed']), 409);
                DB::table('evidence_requests')->where('id', $id)->update(['status' => 'review']);

                return 'review';
            });

        return back();
    }

    public function review(Request $request, int $id, ReviewEvidence $review): RedirectResponse
    {
        $review->execute($request->user(), $id, ReviewData::validateAndCreate($request->all()));

        return back();
    }
}
