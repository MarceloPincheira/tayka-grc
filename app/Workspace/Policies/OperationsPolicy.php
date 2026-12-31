<?php

namespace App\Workspace\Policies;

use App\Compliance\Policies\DocumentPolicy;
use App\Diligence\Services\Backing;
use App\Models\User;
use App\Workspace\Models\OperationalEvent;
use Illuminate\Support\Facades\DB;

final class OperationsPolicy
{
    public static function authorizeProof(User $user, int $company, int $id): void
    {
        $proof = Backing::current($id);
        abort_unless($proof && $proof->company_id === $company && DocumentPolicy::download($user, $proof), 404);
    }

    public static function authorizeSource(User $actor, string $source, int $id, string $permission = 'view', ?string $operation = null): object
    {
        abort_unless(in_array($source, ['actions', 'audits', 'incidents', 'risks'], true), 404);
        $row = DB::table($source)->where('id', $id)->when($permission === 'manage', fn ($q) => $q->lockForUpdate())->first();
        abort_unless($row && $actor->allows('view', $source, $id, $row->company_id), 404);
        abort_unless($actor->allows($permission, $source, $id, $row->company_id, $operation), 403);

        return $row;
    }

    public static function mayReview(User $actor): bool
    {
        return $actor->enabled() && $actor->hasRole('oficial');
    }

    public static function maySeeLesson(User $actor, OperationalEvent $event): bool
    {
        return $actor->allows('view', $event->source, $event->source_id, $event->company_id)
            && (! $event->action_id || $actor->allows('view', 'actions', $event->action_id, $event->company_id));
    }
}
