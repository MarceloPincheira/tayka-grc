<?php

namespace App\Extension\Policies;

use App\Extension\Models\TrainingAssignment;
use App\Extension\Models\TrainingCampaign;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Database\Eloquent\Builder;

final class TrainingPolicy
{
    /** @return Builder<TrainingCampaign> */
    public static function visible(User $actor): Builder
    {
        $query = TrainingCampaign::query();
        if ($actor->allows('view', 'training')) {
            return $query;
        }
        $table = $query->getModel()->getTable();

        return $query->where(function ($q) use ($actor, $table) {
            $q->whereExists(AccessPolicy::scopedGrants($actor, 'view', 'training', "$table.id", "$table.company_id"));
            $q->orWhereIn('training_campaigns.id', self::personal($actor)->select('id'));
        });
    }

    public static function get(User $actor, int $id, string $action = 'view', ?string $operation = null): TrainingCampaign
    {
        $record = self::visible($actor)->when($action !== 'view', fn ($q) => $q->lockForUpdate())->find($id);
        abort_unless($record && (($action === 'view' && $operation === null) || $actor->allows($action, 'training', $id, $record->company_id, $operation)), 403);

        return $record;
    }

    /** @return Builder<TrainingCampaign> */
    public static function personal(User $actor): Builder
    {
        if (! $actor->enabled() || AuditReaderPolicy::active($actor->id)) {
            return TrainingCampaign::query()->whereRaw('false');
        }

        return TrainingCampaign::query()->whereIn('company_id', Position::assignmentsFor($actor)->select('a.company_id'))
            ->whereHas('assignments', fn ($q) => $q->where('person_id', $actor->person_id));
    }

    public static function individual(User $actor, TrainingCampaign $campaign, int $assignment, bool $own = false, ?string $operation = null): TrainingAssignment
    {
        $items = $campaign->assignments();
        if ($own || ! $actor->allows('view', 'training', $campaign->id, $campaign->company_id, $operation)) {
            abort_unless(self::personal($actor)->whereKey($campaign->id)->exists(), 403);
            $items->where('person_id', $actor->person_id);
        }
        $entry = $items->find($assignment);
        abort_unless($entry !== null, 403);

        return $entry;
    }
}
