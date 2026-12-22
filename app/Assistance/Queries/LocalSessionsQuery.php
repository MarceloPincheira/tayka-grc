<?php

namespace App\Assistance\Queries;

use App\Assistance\Models\LocalSession;
use App\Assistance\Policies\LocalPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class LocalSessionsQuery
{
    public function __construct(private LocalPolicy $policy) {}

    /** @return Collection<int, LocalSession> */
    public function forUser(User $actor, bool $withPermissions = false): Collection
    {
        $query = LocalSession::where('user_id', $actor->id)->whereNull('revoked_at')
            ->select(['id', 'client', 'destination', 'expires_at', 'user_id', 'session_version', 'revoked_at'])
            ->selectRaw('digest IS NOT NULL AS connected');
        if ($withPermissions) {
            $query->addSelect(['operations', 'classes']);
        }

        return $query->latest('id')->get()
            ->filter(fn (LocalSession $session) => $this->policy->current($actor, $session))->values();
    }
}
