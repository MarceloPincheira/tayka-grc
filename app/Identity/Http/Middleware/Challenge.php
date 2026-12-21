<?php

namespace App\Identity\Http\Middleware;

use App\Models\User;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class Challenge
{
    /** Serializa el consumo de un mismo código entre sesiones concurrentes. */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->session()->get('login.id');
        try {
            return DB::transaction(function () use ($id, $request, $next) {
                $user = User::lockForUpdate()->find($id);
                if (! $user || ! $user->enabled() || ! $user->hasEnabledTwoFactorAuthentication()
                    || $user->session_version !== $request->session()->get('identity.version')
                    || now()->timestamp >= $request->session()->get('identity.deadline', 0)) {
                    $request->session()->forget(['login', 'identity']);
                    Audit::record('mfa.invalidated', 'user', $id ?? 'unknown');

                    return redirect('/login');
                }
                $response = $next($request);
                if ($request->isMethod('POST') && ! $request->user()) {
                    Audit::record('mfa.failed', 'user', $id);
                }

                return $response;
            });
        } catch (ValidationException $exception) {
            Audit::record('mfa.failed', 'user', $id ?? 'unknown');
            throw $exception;
        }
    }
}
