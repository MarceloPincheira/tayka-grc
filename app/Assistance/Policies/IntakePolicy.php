<?php

namespace App\Assistance\Policies;

use App\Assistance\Models\IntakeBatch;
use App\Assistance\Models\IntakeSource;
use App\Models\User;

final class IntakePolicy
{
    public static function batch(User $actor, int $id, bool $lock = false): IntakeBatch
    {
        $batch = IntakeBatch::where('user_id', $actor->id)->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
        abort_unless($actor->allows('manage', 'exchange', null, $batch->company_id), 403);

        return $batch;
    }

    public static function source(User $actor, int $id): IntakeSource
    {
        $source = IntakeSource::findOrFail($id);
        self::batch($actor, $source->batch_id);

        return $source;
    }
}
