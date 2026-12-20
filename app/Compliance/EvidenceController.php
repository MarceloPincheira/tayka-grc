<?php

namespace App\Compliance;

use App\Models\User;
use App\Support\Audit;
use App\Support\Inbox;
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
            ->map(fn ($cell) => ['id' => $cell->id, 'label' => "$cell->company · $cell->service · $cell->code · $cell->period_from / $cell->period_until"])->values();
        $items = DB::table('evidence_requests as r')->join('control_decisions as d', 'd.id', 'r.decision_id')
            ->join('control_scopes as s', 's.id', 'd.scope_id')->join('controls as c', 'c.id', 'd.control_id')
            ->join('companies as k', 'k.id', 'r.company_id')->join('users as o', 'o.id', 'r.owner_id')
            ->orderByDesc('r.id')->get(['r.*', 'c.code', 'k.name as company', 's.service', 'o.name as owner'])
            ->filter(fn ($row) => EvidencePolicy::view($user, $row))->values();
        $ids = $items->pluck('id');
        $events = DB::table('evidence_events')->whereIn('request_id', $ids)->orderByDesc('id')->get()->groupBy('request_id');
        $fileAccess = $items->filter(fn ($item) => EvidencePolicy::file($user, $item))->pluck('id');
        $versions = DocumentPolicy::versions()->whereIn('doc.request_id', $fileAccess)->whereNotNull('v.confirmed_at')->orderByDesc('v.id')
            ->get()->map(fn ($v) => DocumentPolicy::summary($v))->groupBy('request_id');
        foreach ($items as $item) {
            $item->events = $events->get($item->id, collect());
            $item->versions = $versions->get($item->id, collect());
            $item->can_submit = EvidencePolicy::submit($user, $item);
            $item->can_extend = EvidencePolicy::extend($user, $item);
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
        Audit::record('evidence.view', 'user', $user->id);

        return Inertia::render('Compliance/Evidence', [
            'today' => today()->toDateString(), 'manage' => $manage, 'officer' => $officer,
            'scopes' => $officer ? DB::table('control_scopes')->get(['id', 'company_id', 'service', 'period_from', 'period_until', 'extension_role']) : [], 'items' => $items, 'decisions' => $decisions,
            'companies' => $manage || $officer ? DB::table('companies')->get(['id', 'name']) : [],
            'users' => $manage || $hasManagedDocument || $decisions->isNotEmpty() ? Participants::eligible()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => $u->only('id', 'name')) : [],
            'rules' => $officer ? DB::table('evidence_rules')->get() : [],
            'roles' => $officer ? DB::table('roles')->whereNotIn('name', ['arranque', 'tecnico'])->pluck('name') : [],
            ...$documents,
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
        $data = $request->validate(['owner_id' => 'required|integer|exists:users,id,active,true', 'title' => 'required|string|max:255',
            'decision_ids' => 'required|array|min:1|max:100', 'decision_ids.*' => 'integer|distinct',
            'period_from' => 'required|date_format:Y-m-d', 'period_until' => 'required|date_format:Y-m-d|after_or_equal:period_from',
            'due_on' => 'required|date_format:Y-m-d|after_or_equal:period_until', 'interval_days' => 'required|integer|min:0|max:3650']);
        Participants::require($data['owner_id']);
        $decisions = Coverage::decisions()->whereIn('d.id', $data['decision_ids'])->get();
        abort_unless($decisions->count() === count($data['decision_ids']) && $decisions->every(
            fn ($cell) => EvidencePolicy::request($request->user(), $cell)), 403);
        $data['decision_ids'] = json_encode($data['decision_ids'], JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($data) {
            $id = DB::table('evidence_schedules')->insertGetId($data + ['next_start' => $data['period_from']]);
            ProcessEvidence::generate($id, true);
        });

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
                        Inbox::send($reviewer->id, "extension.request.$event", "Prórroga solicitada · evidencia #$id", '/evidencias');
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
            Inbox::send($task->owner_id, "extension.review.$id", "Prórroga $result · solicitud #$task->id", '/evidencias');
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
                abort_unless(EvidencePolicy::submit($user, $task), 403);
                abort_unless(in_array($task->status, ['open', 'observed']), 409);
                DB::table('evidence_requests')->where('id', $id)->update(['status' => 'review']);

                return 'review';
            });

        return back();
    }

    public function review(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $candidate = DocumentPolicy::versions()->where('v.id', $id)->whereNotNull('doc.request_id')->firstOrFail();
        abort_unless($user->allows('approve', 'evidence', $candidate->request_id, $candidate->company_id)
            && EvidencePolicy::segregated($user, $candidate->company_id, $candidate->author_id), 403);
        VersionVault::verifyForDecision($candidate);
        DB::transaction(function () use ($request, $id, $user) {
            $version = DocumentPolicy::versions()->where('v.id', $id)->whereNotNull('doc.request_id')->lockForUpdate()->firstOrFail();
            $task = DB::table('evidence_requests')->where('id', $version->request_id)->lockForUpdate()->firstOrFail();
            abort_unless($user->allows('approve', 'evidence', $task->id, $task->company_id)
                && EvidencePolicy::segregated($user, $task->company_id, $version->author_id), 403);
            abort_unless($task->status === 'review' && $version->status === 'review' && $version->confirmed_at && ! $version->damaged_at, 409);
            $data = $request->validate(['approved' => 'required|boolean', 'comment' => 'nullable|string|max:4000']);
            if (! $data['approved'] && empty($data['comment'])) {
                throw ValidationException::withMessages(['comment' => 'Indica qué debe corregir el responsable.']);
            }
            if ($data['approved'] && $version->valid_until < today()->toDateString()) {
                throw ValidationException::withMessages(['approved' => 'Esta evidencia venció. Solicita una corrección.']);
            }
            $status = $data['approved'] ? 'approved' : 'observed';
            DB::table('document_versions')->where('id', $id)->update(['reviewer_id' => $user->id, 'reviewed_at' => now(),
                'comment' => $data['comment'] ?? null, 'status' => $status]);
            if ($data['approved']) {
                DB::table('control_support')->insert(['decision_id' => $task->decision_id, 'version_id' => $id, 'created_at' => now()]);
            }
            DB::table('evidence_requests')->where('id',$task->id)->update(['status' => $status]);
            Audit::record('evidence.'.$status,'document_version',$id,['request_id' => $task->id]);
            $result = $data['approved'] ? 'Aprobada' : 'Observada · '.($data['comment'] ?? '');
            Inbox::send($task->owner_id,"evidence.review.$id","$task->title · $result","/evidencias?request_id=$task->id");
        });

        return back();
    }
}
