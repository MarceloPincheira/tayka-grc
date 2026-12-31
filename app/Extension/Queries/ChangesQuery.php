<?php

namespace App\Extension\Queries;

use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Models\ChangeRequest;
use App\Extension\Policies\ChangePolicy;
use App\Models\User;
use Illuminate\Support\Arr;

final class ChangesQuery
{
    /** @return array<string,mixed> */
    public function page(User $actor, ExtensionFiltersData $filters): array
    {
        $record = $filters->id ? ChangePolicy::get($actor, $filters->id) : null;

        return ExtensionPage::listing($actor, $filters, 'changes', '/cambios', ChangePolicy::visible($actor),
            ['assets', 'processes', 'people', 'services', 'controls', 'actions'], $record) + ['detail' => $record ? $this->detail($actor, $record) : null];
    }

    /** @return array<string,mixed> */
    private function detail(User $actor, ChangeRequest $record): array
    {
        $refs = new References($actor, $record->company_id);
        $history = $record->versions()->with(['events' => fn ($q) => $q->orderBy('id')])->orderByDesc('version')->get();
        $canSelectPeople = $refs->canSelectPeople();
        $versions = $history->map(function ($version) use ($refs, $actor, $canSelectPeople) {
            $details = Arr::only($version->details, ['name', 'owner_position_id', 'kind', 'reason', 'scope', 'objective', 'risks', 'impacts', 'measures', 'criteria', 'execution', 'rollback', 'required_approvals']);
            foreach (['assets', 'processes', 'people', 'services', 'controls'] as $key) {
                $details[$key] = $key === 'people' && ! $canSelectPeople ? [] : $refs->select($key, $version->details[$key] ?? []);
            }
            $decisions = [];
            $steps = [];
            $review = null;
            $voted = false;
            foreach ($version->events as $event) {
                $summary = $event->only(['id', 'kind', 'author_id', 'created_at']);
                if ($event->kind === 'decisión') {
                    $decisions[] = $summary + Arr::only($event->details, ['decision', 'reason']);
                    $voted = $voted || $event->author_id === $actor->id;
                } elseif ($event->kind === 'revisión') {
                    $review = $summary + Arr::only($event->details, ['comparison', 'conclusion', 'deviations']) +
                        ['actions' => $refs->select('actions', $event->details['actions'] ?? [])];
                } else {
                    $steps[] = $summary + Arr::only($event->details, ['step', 'result', 'reason']);
                }
            }

            return $details + $version->only(['version', 'author_id', 'created_at']) + compact('decisions', 'steps', 'review', 'voted');
        });

        return ExtensionPage::summary($record) + $record->only(['status', 'closed_at', 'closed_by']) + [
            'versions' => $versions, 'approve' => $actor->allows('approve', 'changes', $record->id, $record->company_id),
        ];
    }
}
