<?php

namespace App\Extension\Policies;

use App\Extension\Models\ChangeRequest;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ChangePolicy
{
    /** @return Builder<ChangeRequest> */
    public static function visible(User $actor): Builder
    {
        $query = ChangeRequest::query();
        if ($actor->allows('view', 'changes')) {
            return $query;
        }
        $table = $query->getModel()->getTable();

        return $query->where(function ($q) use ($actor, $table) {
            $q->whereExists(AccessPolicy::scopedGrants($actor, 'view', 'changes', "$table.id", "$table.company_id"));
            $q->orWhereExists(AccessPolicy::scopedGrants($actor, 'approve', 'changes', "$table.id", "$table.company_id"));
        });
    }

    public static function get(User $actor, int $id, string $action = 'view', ?string $operation = null): ChangeRequest
    {
        $record = self::visible($actor)->when($action !== 'view', fn ($q) => $q->lockForUpdate())->find($id);
        abort_unless($record && (($action === 'view' && $operation === null) || $actor->allows($action, 'changes', $id, $record->company_id, $operation)), 403);

        return $record;
    }
}
