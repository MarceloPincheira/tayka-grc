<?php

namespace App\Extension\Queries;

use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Models\BusinessAnalysis;
use App\Extension\Policies\ContinuityPolicy;
use App\Models\User;
use Illuminate\Support\Arr;

final class ContinuityQuery
{
    /** @return array<string,mixed> */
    public function page(User $actor, ExtensionFiltersData $filters): array
    {
        $record = $filters->id ? ContinuityPolicy::get($actor, $filters->id) : null;

        return ExtensionPage::listing($actor, $filters, 'continuity', '/continuidad', ContinuityPolicy::visible($actor),
            ['processes', 'services', 'assets', 'suppliers', 'actions'], $record) + ['detail' => $record ? $this->detail($actor, $record) : null];
    }

    /** @return array<string,mixed> */
    private function detail(User $actor, BusinessAnalysis $record): array
    {
        $refs = new References($actor, $record->company_id);
        $versions = $record->versions()->orderByDesc('version')->get()->keyBy('version')->map(function ($revision) use ($refs) {
            $details = Arr::only($revision->details, ['name', 'owner_position_id', 'impacts', 'maximum', 'rto', 'rpo']);
            foreach (['services', 'assets', 'suppliers'] as $key) {
                $details[$key] = $refs->select($key, $revision->details[$key] ?? []);
            }

            return $details + $revision->only(['version', 'author_id', 'created_at']);
        });
        $plans = $record->plans()->with('exercises')->orderByDesc('number')->get();
        $exercises = [];
        foreach ($plans as $plan) {
            $bia = $versions[$plan->version];
            foreach ($plan->exercises as $exercise) {
                $exercises[] = $exercise->only(['id', 'scheduled_on', 'scenario', 'participants', 'result', 'elapsed', 'loss', 'closed_by', 'updated_at']) + [
                    'plan' => $plan->number, 'rto' => $bia['rto'], 'rpo' => $bia['rpo'],
                    'rto_met' => $exercise->closed_by ? $exercise->elapsed <= $bia['rto'] : null,
                    'rpo_met' => $exercise->closed_by ? $exercise->loss <= $bia['rpo'] : null,
                    'actions' => $refs->select('actions', $exercise->actions ?? []),
                ];
            }
        }

        return ExtensionPage::summary($record) + [
            'process' => $refs->select('processes', [$record->process_id])[0] ?? null,
            'versions' => $versions->values(), 'plans' => $plans->map(fn ($plan) => $plan->only([
                'id', 'version', 'number', 'activation', 'resources', 'temporary', 'recovery', 'return_steps', 'owner_position_id', 'author_id', 'created_at',
            ]) + ['attachment' => (bool) $plan->proof_id]), 'exercises' => $exercises];
    }
}
