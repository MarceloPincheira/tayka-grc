<?php

namespace App\Extension\Policies;

use App\Extension\Models\BusinessAnalysis;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ContinuityPolicy
{
    /** @return Builder<BusinessAnalysis> */
    public static function visible(User $actor): Builder
    {
        $query = BusinessAnalysis::query();
        if ($actor->allows('view', 'continuity')) {
            return $query;
        }
        $table = $query->getModel()->getTable();

        return $query->where(function ($q) use ($actor, $table) {
            $q->whereExists(AccessPolicy::scopedGrants($actor, 'view', 'continuity', "$table.id", "$table.company_id"));
        });
    }

    public static function get(User $actor, int $id, string $action = 'view', ?string $operation = null): BusinessAnalysis
    {
        $record = self::visible($actor)->when($action !== 'view', fn ($q) => $q->lockForUpdate())->find($id);
        abort_unless($record && (($action === 'view' && $operation === null) || $actor->allows($action, 'continuity', $id, $record->company_id, $operation)), 403);

        return $record;
    }
}
