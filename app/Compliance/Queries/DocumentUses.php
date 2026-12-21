<?php

namespace App\Compliance\Queries;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DocumentUses
{
    /**
     * Solo evaluaciones de versiones y controles que el usuario ya puede consultar.
     *
     * @param  Collection<int, int>  $versionIds
     * @return Collection<int, Collection<int, \stdClass>>
     */
    public static function forVersions(User $user, Collection $versionIds): Collection
    {
        if ($versionIds->isEmpty()) {
            return collect();
        }

        return Coverage::decisions()->join('control_assessments as a', 'a.decision_id', 'd.id')
            ->whereIn('a.document_version_id', $versionIds)->reorder('a.id', 'desc')
            ->select(['a.document_version_id', 'd.scope_id', 'd.control_id', 's.company_id', 's.service',
                'c.name as company', 'k.code', 'k.name', DB::raw('a.created_at::date as assessed_on'),
                's.period_from', 's.period_until'])
            ->get()->filter(fn ($use) => Coverage::visibleTo($user, $use->control_id, $use->company_id))
            ->unique(fn ($use) => "$use->document_version_id-$use->scope_id-$use->control_id")
            ->groupBy('document_version_id');
    }
}
