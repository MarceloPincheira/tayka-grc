<?php

namespace App\Mcp\OAuth\Http\Middleware;

use App\Mcp\Services\Connector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Connector::enabled(), 404);

        return $next($request);
    }
}
