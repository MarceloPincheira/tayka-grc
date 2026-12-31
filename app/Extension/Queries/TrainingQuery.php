<?php

namespace App\Extension\Queries;

use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Data\TrainingFiltersData;
use App\Extension\Models\TrainingAssignment;
use App\Extension\Models\TrainingCampaign;
use App\Extension\Policies\TrainingPolicy;
use App\Identity\Models\Company;
use App\Models\User;
use App\Workspace\Queries\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class TrainingQuery
{
    /** @return array<string,mixed> */
    public function page(User $actor, TrainingFiltersData $filters): array
    {
        $record = $filters->id ? TrainingPolicy::get($actor, $filters->id) : null;
        $visible = TrainingPolicy::visible($actor);
        $companies = Company::query()->whereIn('id', (clone $visible)->select('company_id'));
        $personal = TrainingPolicy::personal($actor)->select('id');
        $search = trim($filters->q ?? '');
        if ($filters->scope === 'mine') {
            $visible->whereIn('training_campaigns.id', $personal);
        }
        if ($filters->year) {
            $visible->whereYear('training_campaigns.starts_on', $filters->year);
        }
        if ($filters->company) {
            $visible->where('training_campaigns.company_id', $filters->company);
        }
        if ($search !== '') {
            $visible->where(fn ($query) => $query
                ->whereRaw('strpos(unaccent(lower(training_campaigns.name)), unaccent(lower(?))) > 0', [$search])
                ->orWhereIn('training_campaigns.company_id', Company::query()->select('id')
                    ->whereRaw('strpos(unaccent(lower(name)), unaccent(lower(?))) > 0', [$search])));
        }

        $pagination = new ExtensionFiltersData(page: $filters->page);
        $page = ExtensionPage::listing($actor, $pagination, 'training', '/capacitacion', $visible, [], $record);
        $ids = array_column($page['records'], 'id');
        $page['filters'] = ['q' => $search, 'company' => $filters->company, 'scope' => $filters->scope];
        $page['filterCompanies'] = $companies->orderBy('name')->get(['id', 'name']);
        $page['today'] = today()->toDateString();
        $page['hasPersonal'] = $actor->person_id !== null && (clone $personal)->exists();
        $page['personal'] = $page['hasPersonal'] && $ids ? TrainingAssignment::query()
            ->where('person_id', $actor->person_id)->whereIn('campaign_id', $ids)->whereIn('campaign_id', $personal)
            ->get(['campaign_id', 'passed_at', 'read_at', 'attended_at'])
            ->mapWithKeys(fn ($entry) => [$entry->campaign_id => $entry->only(['passed_at', 'read_at', 'attended_at'])]) : [];
        $page['areas'] = $page['companies']->isNotEmpty() ? DB::table('areas')->orderBy('name')->get(['id', 'name']) : [];
        $page['roster'] = ! $record && $page['companies']->isNotEmpty()
            ? TrainingRoster::roles()->whereIn('a.company_id', $page['companies']->pluck('id'))->get() : [];
        $page['year'] = $filters->year;
        $page['detail'] = $record ? $this->detail($actor, $record) : null;
        $group = Scope::restrict(DB::table('training_campaigns'), $actor, 'training', 'training_campaigns.id', 'training_campaigns.company_id');
        $page['hasPlan'] = Scope::hasCompanies($actor, 'training') || (clone $group)->exists() || $actor->hasRole('oficial');
        if ($page['hasPlan'] && $filters->scope !== 'mine') {
            $campaigns = (clone $visible)->whereIn('id', $group->select('id'));
            $page['totals'] = $this->counts($campaigns);
            $page['byCompany'] = $this->counts($campaigns, true);
            $page['byCampaign'] = $this->counts((clone $campaigns)->whereKey($ids), false, true);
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
            ->leftJoin('extension_proofs as attendance', 'attendance.id', 'training_assignments.proof_id')
            ->selectRaw('training_assignments.*, p.name as participant, upper(attendance.extension) as attendance_format')
            ->when(! $all, fn ($q) => $q->where('person_id', $actor->person_id))
            ->with(['attempts' => fn ($q) => $q
                ->leftJoin('extension_proofs as evidence', 'evidence.id', 'training_attempts.proof_id')
                ->selectRaw('training_attempts.*, upper(evidence.extension) as format')
                ->orderBy('training_attempts.id')])
            ->orderBy('training_assignments.id')->get();

        $roles = TrainingRoster::roles()->where('a.company_id', $record->company_id)
            ->whereIn('a.person_id', $assignments->pluck('person_id'))->get()->groupBy('person_id');
        $current = $materials->firstWhere('version', $record->version);
        $quiz = $current->details['quiz'] ?? [];

        return ExtensionPage::summary($record) + $record->only(['objective', 'starts_on', 'due_on', 'attendance_required', 'minimum_score']) + [
            'quiz' => array_map(fn ($q) => ['prompt' => $q['prompt'], 'options' => $q['options']], $quiz),
            'started' => $record->starts_on <= today()->toDateString(),
            'new_people' => $actor->allows('manage', 'training', $record->id, $record->company_id, 'training.roster') ? TrainingRoster::missing($record)->count('a.person_id') : 0,
            'materials' => ($all ? $materials : $materials->only([$current->id]))->map(fn ($m) => $m->only(['version', 'created_at']) + [
                'material' => $m->details['material'], 'video_url' => $m->details['video_url'] ?? null,
                'presentation' => isset($m->details['presentation_id']),
            ])->values(),
            'assignments' => $assignments->map(fn ($entry) => $entry->only(['id', 'participant', 'passed_at', 'read_at', 'attended_at', 'attendance_format']) + [
                'positions' => $roles->get($entry->person_id)?->pluck('position')->unique()->values() ?? [],
                'own' => $entry->person_id === $actor->person_id && $roles->has($entry->person_id),
                'overdue' => ! $entry->passed_at && $record->due_on < today()->toDateString(),
                'attempts' => $entry->attempts->map(fn ($attempt) => $attempt->only(['id', 'score', 'passed', 'created_at', 'format']) + [
                    'material_version' => $materials[$attempt->material_id]->version]),
            ]),
            ...($all ? ['counts' => $this->counts(TrainingCampaign::query()->whereKey($record->id))] : []),
        ];
    }
}
