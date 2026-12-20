<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProtectTransport
{
    public function handle(Request $request, Closure $next): Response
    {
        // La instalación configura sus proxies de confianza. Un encabezado del
        // cliente por sí solo nunca demuestra que el tráfico llegó cifrado.
        if (app()->isProduction() && ! $request->isSecure()) {
            return response('Se requiere HTTPS.', 403, ['Cache-Control' => 'no-store']);
        }

        $response = $next($request);
        $headers = $response->headers;
        $headers->set('Cache-Control', 'private, no-store');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
        if (app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
