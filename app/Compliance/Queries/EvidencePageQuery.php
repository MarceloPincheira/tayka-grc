<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\EvidenceSchedule;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Services\Participants;
use App\Identity\Models\Position;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EvidencePageQuery
{
    public function __construct(
        private EvidenceRequestQuery $requests,
        private DocumentLibraryQuery $library,
    ) {}

    /** @return array<string, mixed> */
    public function forUser(User $actor): array
    {
        $officer = $actor->hasRole('oficial');
        $manageDocuments = $actor->allows('manage', 'document');
        $decisions = $this->requestableDecisions($actor);
        $items = $this->requests->visibleTo($actor);
        $documents = $this->library->forUser($actor);
        $canSelectReaders = $manageDocuments || $documents['versions']->contains('can_manage', true);

        $companyIds = $decisions->pluck('company_id')
            ->merge($items->where('can_assign', true)->pluck('company_id'))
            ->unique()
            ->values();

        return [
            'today' => today()->toDateString(),
            'manage' => $manageDocuments,
            'officer' => $officer,
            'items' => $items,
            'decisions' => $decisions,
            'companies' => $manageDocuments || $officer ? DB::table('companies')->get(['id', 'name']) : [],
            'positions' => $manageDocuments || $officer || $companyIds->isNotEmpty() ? Position::options() : [],
            'staffed' => Position::staffed($companyIds->all()),
            'users' => $canSelectReaders ? $this->eligibleReaders() : [],
            ...$this->configuration($officer),
            ...$documents,
            'documentUses' => DocumentUses::forVersions($actor, $documents['versions']->pluck('id')),
        ];
    }

    /** @return Collection<int, covariant array<string, int|string>> */
    private function requestableDecisions(User $actor): Collection
    {
        return Coverage::decisions()
            ->where('applicable', true)
            ->get()
            ->filter(fn ($cell) => EvidencePolicy::request($actor, $cell))
            ->map(fn ($cell) => [
                'id' => $cell->id,
                'company_id' => $cell->company_id,
                'control_id' => $cell->control_id,
                'scope_id' => $cell->scope_id,
                'period_from' => $cell->period_from,
                'period_until' => $cell->period_until,
                'label' => "$cell->company · $cell->service · $cell->code · $cell->period_from / $cell->period_until",
            ])
            ->values();
    }

    /** @return Collection<int, array{id: int, name: string}> */
    private function eligibleReaders(): Collection
    {
        return Participants::eligible()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $reader) => $reader->only('id', 'name'));
    }

    /** @return array<string, mixed> */
    private function configuration(bool $officer): array
    {
        if (! $officer) {
            return ['schedules' => [], 'scopes' => [], 'rules' => [], 'roles' => []];
        }

        return [
            'schedules' => $this->schedules(),
            'scopes' => DB::table('control_scopes')->get([
                'id', 'company_id', 'service', 'period_from', 'period_until', 'extension_role',
            ]),
            'rules' => DB::table('evidence_rules')->get(),
            'roles' => DB::table('roles')->whereNotIn('name', ['arranque', 'tecnico'])->pluck('name'),
        ];
    }

    /** @return Collection<int, EvidenceSchedule> */
    private function schedules(): Collection
    {
        return EvidenceSchedule::query()
            ->leftJoin('positions as p', 'p.id', 'evidence_schedules.owner_position_id')
            ->leftJoin('users as creator', 'creator.id', 'evidence_schedules.requested_by')
            ->whereNotNull('next_start')
            ->where('interval_days', '>', 0)
            ->orderBy('next_start')
            ->orderBy('evidence_schedules.id')
            ->get([
                'evidence_schedules.id', 'title', 'owner_position_id',
                DB::raw("coalesce(p.name, 'Cargo pendiente') as owner"),
                'creator.name as creator', 'decision_ids', 'interval_days', 'next_start', 'paused_reason',
            ]);
    }
}
