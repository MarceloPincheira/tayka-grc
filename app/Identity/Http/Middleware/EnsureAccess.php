<?php

namespace App\Identity\Http\Middleware;

use App\Support\Services\Audit;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        $user = $request->user()->refresh();
        if (! $user->enabled() || $request->session()->get('identity.version', 0) !== $user->session_version) {
            Audit::record('session.revoked', 'user', $user->id);

            return self::logout($request);
        }
        if (! $user->hasEnabledTwoFactorAuthentication() && now()->timestamp >= $request->session()->get('identity.deadline', 0)) {
            Audit::record('mfa.invalidated', 'user', $user->id);

            return self::logout($request);
        }
        if ($mode !== 'enroll' && ! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect('/mfa');
        }

        return $next($request);
    }

    public static function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
