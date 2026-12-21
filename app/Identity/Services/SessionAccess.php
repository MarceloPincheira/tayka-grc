<?php

namespace App\Identity\Services;

use App\Models\User;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class SessionAccess
{
    public function isCurrent(User $user, Session $session): bool
    {
        $user->refresh();
        if (! $user->enabled() || $session->get('identity.version', 0) !== $user->session_version) {
            Audit::record('session.revoked', 'user', $user->id);

            return false;
        }

        if (! $user->hasEnabledTwoFactorAuthentication() && $this->expired($session)) {
            Audit::record('mfa.invalidated', 'user', $user->id);

            return false;
        }

        return true;
    }

    /**
     * Fortify consume el código dentro del bloqueo para impedir su uso en dos sesiones concurrentes.
     *
     * @param  Closure(int): Response  $verify
     */
    public function challenge(Session $session, Closure $verify): ?Response
    {
        $id = $session->get('login.id');
        try {
            return DB::transaction(function () use ($id, $session, $verify) {
                $user = User::lockForUpdate()->find($id);
                if (! $user || ! $user->enabled() || ! $user->hasEnabledTwoFactorAuthentication()
                    || $user->session_version !== $session->get('identity.version')
                    || $this->expired($session)) {
                    $session->forget(['login', 'identity']);
                    Audit::record('mfa.invalidated', 'user', $id ?? 'unknown');

                    return null;
                }

                return $verify($user->id);
            });
        } catch (ValidationException $exception) {
            // Registrar el fallo después de revertir la transacción.
            Audit::record('mfa.failed', 'user', $id ?? 'unknown');
            throw $exception;
        }
    }

    private function expired(Session $session): bool
    {
        return now()->timestamp >= $session->get('identity.deadline', 0);
    }
}
