<?php

namespace App\Mcp\Http\Middleware;

use App\Mcp\Models\Connection;
use App\Mcp\Servers\ConsultationServer;
use App\Mcp\Services\Connector;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\SystemEvents;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\AccessToken;
use Symfony\Component\HttpFoundation\Response;

final class RequireConnection
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ninguna cookie de la interfaz equivale a una autorización del conector.
        if (! $request->bearerToken()) {
            return $this->challenge();
        }

        $previous = Auth::getDefaultDriver();
        Auth::shouldUse('api');
        try {
            $actor = $request->user();
            if (! $actor instanceof User || ! ($token = $actor->currentAccessToken()) instanceof AccessToken) {
                return $this->challenge();
            }

            app(SystemEvents::class)->identify($actor);
            $connection = Connector::access($actor, $token->oauth_client_id);
            if (! $connection || $token->oauth_scopes !== ['mcp:use']) {
                Audit::record('mcp.denied', 'oauth_client', $token->oauth_client_id);

                return $this->challenge();
            }

            $request->attributes->set(Connection::class, $connection);
            if ($request->input('method') === 'tools/call') {
                $name = $request->input('params.name');
                if (! is_string($name) || ! in_array($name, ConsultationServer::namesFor($connection), true)) {
                    Audit::record('mcp.query.denied', 'mcp_connection', $connection->id, ['client' => $connection->client]);
                }
            }

            return $next($request);
        } finally {
            Auth::guard('api')->forgetUser();
            Auth::shouldUse($previous);
        }
    }

    private function challenge(): Response
    {
        $url = Connector::issuer().'/.well-known/oauth-protected-resource/mcp';

        return response()->json(['error' => 'unauthorized'], 401, [
            'WWW-Authenticate' => 'Bearer resource_metadata="'.$url.'"',
        ]);
    }
}
