<?php

namespace App\Extension\Queries;

use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Models\TrainingAssignment;
use App\Extension\Models\TrainingCampaign;
use App\Extension\Policies\TrainingPolicy;
use App\Models\User;
use App\Workspace\Queries\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class TrainingQuery
{
    /** @return array<string,mixed> */
    public function page(User $actor, ExtensionFiltersData $filters): array
    {
        $record = $filters->id ? TrainingPolicy::get($actor, $filters->id) : null;
        $visible = TrainingPolicy::visible($actor)->when($filters->year, fn ($q, $year) => $q->whereYear('starts_on', $year));
        $page = ExtensionPage::listing($actor, $filters, 'training', '/capacitacion', $visible, [], $record);
        $page['areas'] = $page['companies']->isNotEmpty() ? DB::table('areas')->orderBy('name')->get(['id', 'name']) : [];
        $page['year'] = $filters->year;
        $page['detail'] = $record ? $this->detail($actor, $record) : null;
        $group = Scope::restrict(DB::table('training_campaigns'), $actor, 'training', 'training_campaigns.id', 'training_campaigns.company_id');
        if (Scope::hasCompanies($actor, 'training') || (clone $group)->exists() || $actor->hasRole('oficial')) {
            $campaigns = (clone $visible)->whereIn('id', $group->select('id'));
            $page['totals'] = $this->counts($campaigns);
            $page['byCompany'] = $this->counts($campaigns, true);
            $page['byCampaign'] = $this->counts((clone $campaigns)->whereKey(array_column($page['records'], 'id')), false, true);
        }

        return $page;
    }

    /** @param Builder<TrainingCampaign> $campaigns
     * @return array<mixed>
     */
    private function counts(Builder $campaigns, bool $companies = false, bool $perCampaign = false): array
    {
        $query = TrainingAssignment::query()->join('training_campaigns as c', 'c.id', 'campaign_id')
            ->whereIn('campaign_id', (clone $campaigns)->select('id'))
            ->selectRaw('count(*) as invited,count(attended_at) as attended,count(passed_at) as passed,
                count(*) filter (where passed_at is null) as pending,
                count(*) filter (where passed_at is null and c.due_on < ?) as overdue', [today()->toDateString()]);
        if ($companies) {
            return $query->join('companies', 'companies.id', 'c.company_id')->addSelect('companies.name', 'companies.id')
                ->groupBy('companies.id', 'companies.name')->orderBy('companies.name')->get()->toArray();
        }
        if ($perCampaign) {
            return $query->addSelect('campaign_id')->groupBy('campaign_id')->get()->keyBy('campaign_id')->toArray();
        }

        return $query->sole()->toArray();
    }

    /** @return array<string,mixed> */
    private function detail(User $actor, TrainingCampaign $record): array
    {
        $all = $actor->allows('view', 'training', $record->id, $record->company_id);
        $materials = $record->versions()->orderByDesc('version')->get()->keyBy('id');
        $assignments = $record->assignments()->join('people as p', 'p.id', 'person_id')
            ->when(! $all, fn ($q) => $q->where('person_id', $actor->person_id))->with(['attempts' => fn ($q) => $q->orderBy('id')])
            ->orderBy('training_assignments.id')->get(['training_assignments.*', 'p.name as participant']);

        return ExtensionPage::summary($record) + $record->only(['objective', 'starts_on', 'due_on', 'attendance_required', 'minimum_score']) + [
            'materials' => $materials->map(fn ($m) => $m->only(['version', 'created_at']) + ['material' => $m->details['material']])->values(),
            'assignments' => $assignments->map(fn ($entry) => $entry->only(['id', 'participant', 'passed_at', 'read_at', 'attended_at']) + [
                'own' => $entry->person_id === $actor->person_id,
                'overdue' => ! $entry->passed_at && $record->due_on < today()->toDateString(),
                'attempts' => $entry->attempts->map(fn ($attempt) => $attempt->only(['id', 'score', 'passed', 'created_at']) + [
                    'material_version' => $materials[$attempt->material_id]->version]),
            ]),
            ...($all ? ['counts' => $this->counts(TrainingCampaign::query()->whereKey($record->id))] : []),
        ];
    }
}
