<?php

namespace App\Identity\Http\Middleware;

use App\Identity\Services\SessionAccess;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class Challenge
{
    public function __construct(private SessionAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $this->access->challenge($request->session(), function (int $userId) use ($request, $next) {
            $response = $next($request);
            if ($request->isMethod('POST') && ! $request->user()) {
                Audit::record('mfa.failed', 'user', $userId);
            }

            return $response;
        });

        return $response ?? redirect('/login');
    }
}
