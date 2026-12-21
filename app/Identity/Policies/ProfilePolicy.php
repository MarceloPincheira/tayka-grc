<?php

namespace App\Identity\Policies;

use App\Models\User;
use Illuminate\Http\Request;

final class ProfilePolicy
{
    public static function actor(Request $request): User
    {
        $request->validate([
            'id' => 'missing', 'user_id' => 'missing', 'person_id' => 'missing', 'email' => 'missing',
            'actor' => 'missing', 'actor_id' => 'missing',
        ]);

        return $request->user();
    }

    /** Revalida la sesión dentro de la transacción por si hubo una baja o un restablecimiento. */
    public static function lock(User $actor, int $sessionVersion): User
    {
        $user = User::lockForUpdate()->findOrFail($actor->id);
        abort_unless($user->enabled() && $user->hasEnabledTwoFactorAuthentication()
            && $user->session_version === $sessionVersion, 403);

        return $user;
    }
}
