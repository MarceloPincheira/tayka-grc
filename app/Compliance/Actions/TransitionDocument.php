<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\DocumentTransitionData;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\Participants;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Review\Services\DocumentVotes;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TransitionDocument
{
    public function execute(User $actor, int $id, DocumentTransitionData $transition): void
    {
        $data = $transition->toArray();
        if (in_array($data['action'], ['approve', 'publish'])) {
            $candidate = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')->firstOrFail();
            abort_unless($data['action'] === 'approve' ? DocumentPolicy::approve($actor, $candidate)
                : DocumentPolicy::manage($actor, $candidate, 'publish'), 403);
            VersionVault::verifyForDecision($candidate);
        }
        DB::transaction(function () use ($actor, $id, $data) {
            $user = $actor->refresh();
            $v = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')->lockForUpdate()->firstOrFail();
            $action = $data['action'];
            $decision = in_array($action, ['approve', 'observe']);
            abort_unless(match ($action) {
                'approve' => DocumentPolicy::approve($user, $v),
                'observe' => DocumentPolicy::review($user, $v),
                'review' => DocumentPolicy::manage($user, $v, 'submit'),
                default => DocumentPolicy::manage($user, $v, $action),
            }, 403);
            abort_unless($v->confirmed_at && ! $v->damaged_at, 409);
            [$expected,$next] = match ($action) {
                'review' => ['draft', 'review'],'approve' => ['review', 'approved'],'observe' => ['review', 'observed'],
                'publish' => ['approved', 'published'],'obsolete' => ['published', 'obsolete'],default => abort(422),
            };
            if ($v->status !== $expected) {
                throw ValidationException::withMessages(['action' => 'El estado de esta versión ya cambió. Actualiza la vista.']);
            }
            // La confirmación de nuevas versiones también bloquea la ficha del documento.
            if (DocumentPolicy::superseded($v)) {
                throw ValidationException::withMessages(['action' => 'Una versión posterior sustituyó esta edición. Actualiza el historial antes de continuar.']);
            }
            if ($action === 'approve' && ! DocumentVotes::approve($user, $v, $data['comment'] ?? null)) {
                return;
            }
            $update = ['status' => $next];
            if ($decision) {
                $update += ['reviewed_at' => now(), 'reviewer_id' => $user->id, 'comment' => $data['comment'] ?? null];
            }
            if ($action === 'publish') {
                $published = DB::table('document_versions')->where('document_id', $v->document_id)->whereNotNull('published_at');
                if (DocumentPolicy::expiredOn($v, today()->toDateString()) || (clone $published)->where('number', '>', $v->number)->exists()) {
                    throw ValidationException::withMessages(['action' => 'Esta versión venció o ya se publicó una versión posterior.']);
                }
                $start = max(today()->toDateString(), $v->valid_from);
                $published->where(fn ($q) => $q->whereNull('obsolete_at')->orWhere('obsolete_at', '>', $start))->update(['obsolete_at' => $start]);
                $update['published_at'] = now();
            }
            if ($action === 'obsolete') {
                abort_if($v->obsolete_at && $v->obsolete_at <= now()->toDateTimeString(), 409);
                $update['obsolete_at'] = now();
            }
            DB::table('document_versions')->where('id', $id)->update($update);
            if ($action === 'obsolete' && $v->valid_from > today()->toDateString()) {
                $this->restorePublicationDates($v->document_id);
            }
            Audit::record('document.'.$action, 'document_version', $id, ['status' => $next]);
            if ($action === 'approve') {
                foreach (Participants::eligible()->with('roles')->lazyById() as $reader) {
                    if (DocumentPolicy::granted($reader, $v)) {
                        Inbox::send($reader->id, "$v->kind.approved.$id", "Aprobación de $v->title · versión $v->number");
                    }
                }
            }
        });
    }

    /** Al cancelar una sustitución futura se recalculan solo los retiros que aún no ocurrieron. */
    private function restorePublicationDates(int $document): void
    {
        $versions = DB::table('document_versions')->where('document_id', $document)->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('obsolete_at')->orWhereDate('obsolete_at', '>', today()))
            ->orderByDesc('number')->lockForUpdate()->get(['id', 'valid_from', 'published_at', 'obsolete_at']);
        $next = null;
        foreach ($versions as $version) {
            $before = $version->obsolete_at ? substr($version->obsolete_at, 0, 10) : null;
            if ($before !== $next) {
                DB::table('document_versions')->where('id', $version->id)->update(['obsolete_at' => $next]);
                Audit::record('document.rescheduled', 'document_version', $version->id, ['before' => $before, 'after' => $next]);
            }
            $start = max(substr($version->published_at, 0, 10), $version->valid_from);
            $next = $next ? min($next, $start) : $start;
        }
    }
}
