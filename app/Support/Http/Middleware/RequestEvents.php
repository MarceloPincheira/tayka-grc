<?php

namespace App\Support\Http\Middleware;

use App\Support\Services\SystemEvents;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class RequestEvents
{
    public function __construct(private SystemEvents $events) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->events->begin('web');
        try {
            return $response = $next($request);
        } catch (Throwable $failure) {
            throw $failure;
        } finally {
            try {
                $error = $failure ?? $response->exception ?? null;
                $status = isset($response) ? $response->getStatusCode() : ($error instanceof HttpExceptionInterface ? $error->getStatusCode() : 500);
                $denied = in_array($status, [401, 403, 419, 429], true) || $error instanceof AuthenticationException || $error instanceof AuthorizationException;
                $method = strtoupper($request->method());
                $this->events->request($request->route()?->uri() ?? 'unmatched',
                    in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'], true) ? $method : 'OTHER',
                    $status, $denied, $error !== null || $status >= 400,
                    ! $request->isMethodSafe() && ($request->request->has('actor_id') || $request->query->has('actor_id')));
            } finally {
                $this->events->end();
            }
        }
    }
}
