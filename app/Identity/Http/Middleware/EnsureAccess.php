<?php

namespace App\Identity\Http\Middleware;

use App\Identity\Services\SessionAccess;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAccess
{
    public function __construct(private SessionAccess $access) {}

    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        $user = $request->user();
        if (! $this->access->isCurrent($user, $request->session())) {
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
