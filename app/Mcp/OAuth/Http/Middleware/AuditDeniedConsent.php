<?php

namespace App\Mcp\OAuth\Http\Middleware;

use App\Mcp\Services\Connector;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuditDeniedConsent
{
    public function handle(Request $request, Closure $next): Response
    {
        // En la decisión el controlador consume el consentimiento incluso cuando caducó.
        $id = $request->isMethod('GET')
            ? $request->query('client_id')
            : $request->session()->get('mcp.consent.request.client_id');

        $response = $next($request);
        if ($response->isClientError() && is_string($id) && ($name = Connector::client($id))) {
            Audit::record('mcp.denied', 'oauth_client', $id, ['client' => $name, 'operation' => 'authorize']);
        }

        return $response;
    }
}
