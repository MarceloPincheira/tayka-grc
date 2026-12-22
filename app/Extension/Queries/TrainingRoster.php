<?php

namespace App\Extension\Queries;

use App\Extension\Models\TrainingCampaign;
use App\Identity\Models\Position;
use Illuminate\Database\Query\Builder;

final class TrainingRoster
{
    public static function missing(TrainingCampaign $campaign): Builder
    {
        return Position::current()->where('a.company_id', $campaign->company_id)
            ->when($campaign->areas || $campaign->positions, fn ($q) => $q->where(fn ($scope) => $scope
                ->whereIn('a.area_id', $campaign->areas)->orWhereIn('a.position_id', $campaign->positions)))
            ->whereNotIn('a.person_id', $campaign->assignments()->select('person_id'))
            ->select('a.person_id')->distinct();
    }

    public static function roles(): Builder
    {
        return Position::current()->join('positions as job', 'job.id', 'a.position_id')
            ->select('a.company_id', 'a.person_id', 'p.name', 'a.area_id', 'a.position_id', 'job.name as position')
            ->distinct()->orderBy('p.name')->orderBy('job.name');
    }
}
