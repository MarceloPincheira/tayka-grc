<?php

namespace App\Identity\Http\Middleware;

use App\Identity\Services\SessionAccess;
use App\Risk\Policies\AuditReaderPolicy;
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

        $request->attributes->set('audit.session', true);
        try {
            if ($mode !== 'enroll' && ! $request->is('perfil', 'perfil/*') && AuditReaderPolicy::active($user->id)) {
                AuditReaderPolicy::checkSession($user);
                abort_unless($request->isMethodSafe(), 403);
                if ($request->is('/')) {
                    return redirect('/auditorias');
                }
                if ($request->is('bandeja/resumen')) {
                    return response()->json(['messages' => [], 'unread' => 0]);
                }
                abort_unless($request->is('auditorias', 'revision-direccion', 'accesos')
                    || ($request->is('revision-direccion/*') && $request->route('operation') === 'expedientes'), 403);
            }

            return $next($request);
        } finally {
            $request->attributes->remove('audit.session');
            AuditReaderPolicy::forget($user->id);
        }
    }

    public static function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
