<?php

namespace App\Extension\Policies;

use App\Extension\Models\ProcessingActivity;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class PrivacyPolicy
{
    /** @return Builder<ProcessingActivity> */
    public static function visible(User $actor): Builder
    {
        $query = ProcessingActivity::query();
        if ($actor->allows('view', 'privacy')) {
            return $query;
        }
        $table = $query->getModel()->getTable();

        return $query->where(function ($q) use ($actor, $table) {
            $q->whereExists(AccessPolicy::scopedGrants($actor, 'view', 'privacy', "$table.id", "$table.company_id"));
        });
    }

    public static function get(User $actor, int $id, string $action = 'view', ?string $operation = null): ProcessingActivity
    {
        $record = self::visible($actor)->when($action !== 'view', fn ($q) => $q->lockForUpdate())->find($id);
        abort_unless($record && (($action === 'view' && $operation === null) || $actor->allows($action, 'privacy', $id, $record->company_id, $operation)), 403);

        return $record;
    }

    public static function cases(User $actor, ProcessingActivity $record, string $action = 'view', ?string $operation = null): bool
    {
        return $actor->allows($action, 'privacy_cases', $record->id, $record->company_id, $operation)
            && $actor->allows('view', 'privacy', $record->id, $record->company_id);
    }

    /** @param list<int|numeric-string> $ids */
    public static function requireCases(User $actor, ProcessingActivity $record, array $ids, string $action = 'view', ?string $operation = null): void
    {
        $activities = self::visible($actor)->where('company_id', $record->company_id)->whereKey($ids)->get();
        abort_unless($activities->contains('id', $record->id) && $activities->count() === count($ids)
            && $activities->every(fn ($item) => self::cases($actor, $item, $action, $operation)), 403);
    }
}
