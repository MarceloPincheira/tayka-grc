<?php

namespace App\Identity\Queries;

use App\Identity\Models\ProfilePhoto;
use App\Mcp\Models\Connection;
use App\Models\User;

final class ProfileQuery
{
    /** @return array<string, mixed> */
    public function forUser(User $actor): array
    {
        $connections = Connection::where('user_id', $actor->id)
            ->latest('id')
            ->get(['id', 'client', 'categories', 'created_at', 'last_used_at']);

        return [
            'profile' => $actor->only('name', 'email'),
            'connections' => $connections,
        ];
    }

    public function photo(User $actor): ProfilePhoto
    {
        return ProfilePhoto::findOrFail($actor->id);
    }
}
