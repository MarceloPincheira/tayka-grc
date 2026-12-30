<?php

namespace App\Extension\Queries;

use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Models\PrivacyIncident;
use App\Extension\Models\ProcessingActivity;
use App\Extension\Models\RetentionRule;
use App\Extension\Models\SubjectRequest;
use App\Extension\Policies\PrivacyPolicy;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Support\Arr;

final class PrivacyQuery
{
    /** @return array<string,mixed> */
    public function page(User $actor, ExtensionFiltersData $filters): array
    {
        $record = $filters->id ? PrivacyPolicy::get($actor, $filters->id) : null;
        $page = ExtensionPage::listing($actor, $filters, 'privacy', '/privacidad', PrivacyPolicy::visible($actor), ['suppliers'], $record);
        $detail = $record ? $this->detail($actor, $record) : null;
        if ($filters->case) {
            abort_unless(isset($detail['requests']) && $detail['requests']->contains('id', $filters->case), 403);
            $detail['selectedCase'] = $filters->case;
        }

        return $page + ['detail' => $detail];
    }

    /** @return array<string,mixed> */
    private function detail(User $actor, ProcessingActivity $record): array
    {
        $refs = new References($actor, $record->company_id);
        $history = $record->versions()->with('assessments')->orderByDesc('version')->get()->keyBy('id');
        $versions = $history->map(function ($version) use ($refs) {
            $details = Arr::only($version->details, ['name', 'owner_position_id', 'subjects', 'categories', 'purposes']);
            $parties = [];
            foreach ($version->details['parties'] ?? [] as $row) {
                $supplier = $refs->options('suppliers')->get($row['supplier_id']);
                if ($supplier) {
                    $parties[] = ['id' => $supplier->id, 'name' => $supplier->name] + Arr::only($row, ['role', 'starts_on', 'ends_on']);
                }
            }

            return $details + $version->only(['version', 'author_id', 'created_at']) + ['parties' => $parties,
                'assessments' => $version->assessments->map(fn ($a) => $a->only(['owner_position_id', 'risks', 'measures', 'residual', 'decision', 'reason', 'author_id', 'created_at']))];
        })->values();
        $retentions = RetentionRule::whereIn('version_id', $history->keys())->with('decisions')->orderBy('due_on')->get()
            ->map(fn ($row) => $row->only(['id', 'category', 'starts_on', 'due_on', 'disposition', 'completed_at']) + [
                'version' => $history[$row->version_id]->version,
                'pending' => ! $row->completed_at && $row->due_on <= today()->toDateString(),
                'decisions' => $row->decisions->map(fn ($d) => $d->only(['id', 'decision', 'reason', 'previous_due_on', 'due_on', 'author_id', 'created_at']))]);
        $detail = ExtensionPage::summary($record) + compact('versions', 'retentions');
        if (! PrivacyPolicy::cases($actor, $record)) {
            return $detail;
        }
        $activities = PrivacyPolicy::visible($actor)->where('company_id', $record->company_id)->orderBy('name');
        $accessible = fn (string $action, string $code) => (clone $activities)
            ->when(! $actor->hasRole('oficial'), fn ($q) => $q->whereExists(AccessPolicy::scopedGrants(
                $actor, $action, 'privacy_cases', 'processing_activities.id', 'processing_activities.company_id', "privacy_cases.$code"
            )));
        $visible = $accessible('view', 'view')->pluck('id')->all();
        $responses = $accessible('manage', 'respond')->pluck('id');
        $files = $accessible('view', 'file')->pluck('id');
        $belongs = fn ($query) => $query->where('company_id', $record->company_id)
            ->whereHas('activities', fn ($q) => $q->whereKey($record->id))
            ->whereDoesntHave('activities', fn ($q) => $q->whereNotIn('processing_activities.id', $visible))
            ->with('activities:processing_activities.id,name')->orderByDesc('id');
        $requests = $belongs(SubjectRequest::query())->get()->map(fn ($row) => $row->only([
            'id', 'reference', 'right', 'received_on', 'due_on', 'delivered_on', 'reason', 'resolution', 'owner_position_id', 'responded_by',
        ]) + ['activities' => $row->activities->map(fn ($a) => $a->only(['id', 'name'])),
            'respond' => ! $row->delivered_on && $row->activities->pluck('id')->diff($responses)->isEmpty(),
            'file' => $row->activities->pluck('id')->diff($files)->isEmpty(),
            'overdue' => ! $row->delivered_on && $row->due_on < today()->toDateString()]);
        $items = $refs->options('incidents');
        $incidents = $belongs(PrivacyIncident::query())->whereIn('incident_id', $items->keys())->get()->map(fn ($row) => $row->only([
            'id', 'incident_id', 'categories', 'impact', 'measures', 'notification', 'reason', 'created_at', 'author_id',
        ]) + ['activities' => $row->activities->map(fn ($a) => $a->only(['id', 'name'])), 'name' => $items[$row->incident_id]->name,
            'file' => $row->activities->pluck('id')->diff($files)->isEmpty()]);
        $cases = PrivacyPolicy::cases($actor, $record, 'manage', 'privacy_cases.request');
        $canReport = PrivacyPolicy::cases($actor, $record, 'manage', 'privacy_cases.incident');

        return $detail + compact('requests', 'incidents', 'cases') + ($cases ? [
            'activities' => $accessible('manage', 'request')->get(['id', 'name']),
            'positions' => Position::options(),
        ] : []) + ($canReport ? [
            'incidentActivities' => $accessible('manage', 'incident')->get(['id', 'name']),
            'origins' => $items->values(),
        ] : []);
    }
}
