<?php

namespace App\Support\Http\Middleware;

use App\Support\Services\SystemEvents;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SessionActor
{
    public function handle(Request $request, Closure $next): Response
    {
        app(SystemEvents::class)->identify($request->user());

        return $next($request);
    }
}
