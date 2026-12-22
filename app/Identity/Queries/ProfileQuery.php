<?php

namespace App\Identity\Queries;

use App\Assistance\Models\LocalSession;
use App\Assistance\Queries\LocalSessionsQuery;
use App\Identity\Models\ProfilePhoto;
use App\Mcp\Models\Connection;
use App\Models\User;

final class ProfileQuery
{
    public function __construct(private LocalSessionsQuery $localSessions) {}

    /** @return array<string, mixed> */
    public function forUser(User $actor): array
    {
        $connections = Connection::where('user_id', $actor->id)
            ->latest('id')
            ->get(['id', 'client', 'categories', 'created_at', 'last_used_at']);

        return [
            'profile' => $actor->only('name', 'email'),
            'connections' => $connections,
            'localConnections' => $this->localSessions->forUser($actor)->map(fn (LocalSession $session) => $session->only([
                'id', 'client', 'destination', 'expires_at', 'connected',
            ]))->all(),
        ];
    }

    public function photo(User $actor): ProfilePhoto
    {
        return ProfilePhoto::findOrFail($actor->id);
    }
}
