<?php

namespace App\Mcp\OAuth\Http\Controllers;

use App\Mcp\OAuth\Data\AuthorizationData;
use App\Mcp\OAuth\Data\ConsentData;
use App\Mcp\Services\Connector;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Bridge\User as PassportUser;
use Laravel\Passport\Client;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthorizationController
{
    public function show(Request $request): Response|JsonResponse
    {
        $user = $request->user();
        try {
            $data = AuthorizationData::validateAndCreate($request->query() + [
                'scope' => 'mcp:use', 'resource' => Connector::resource(),
            ]);
        } catch (ValidationException) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        $client = Connector::client($data->client_id);
        if (! $client || ! in_array($data->redirect_uri, Client::find($data->client_id)->redirect_uris ?? [], true)) {
            return response()->json(['error' => 'invalid_request'], 400);
        }
        abort_unless(Connector::eligible($user), 403);

        $nonce = Str::random(64);
        $categories = Connector::categories();
        $request->session()->put('mcp.consent', [
            'nonce' => $nonce, 'user' => $user->id, 'version' => $user->session_version,
            'expires' => now()->addMinutes(10)->timestamp, 'request' => $data->toArray(),
            'client' => $client, 'categories' => $categories,
        ]);

        return Inertia::render('Identity/McpConsent', [
            'client' => $client, 'account' => $user->email, 'categories' => $categories,
            'redirectHost' => parse_url($data->redirect_uri, PHP_URL_HOST),
            'nonce' => $nonce, 'csrf' => $request->session()->token(),
        ]);
    }

    public function decide(Request $request, ServerRequestInterface $psr, ResponseInterface $response, AuthorizationServer $server): RedirectResponse
    {
        $user = $request->user();
        $pending = $request->session()->pull('mcp.consent');
        try {
            $consent = ConsentData::validateAndCreate($request->post());
        } catch (ValidationException) {
            abort(403);
        }
        abort_unless($pending && hash_equals($pending['nonce'], $consent->nonce)
            && $pending['expires'] > now()->timestamp && $pending['user'] === $user->id
            && $pending['version'] === $user->session_version
            && $pending['categories'] === Connector::categories(), 403);

        $data = AuthorizationData::from($pending['request']);

        return DB::transaction(function () use ($data, $pending, $consent, $server, $psr, $response) {
            $client = Client::lockForUpdate()->find($data->client_id);
            $user = User::sharedLock()->find($pending['user']);
            abort_unless($user && $pending['version'] === $user->session_version && Connector::eligible($user), 403);
            abort_unless($client && Connector::client($data->client_id) === $pending['client']
                && in_array($data->redirect_uri, $client->redirect_uris, true)
                && $data->resource === Connector::resource(), 403);
            if ($consent->decision === 'deny') {
                Audit::record('mcp.denied', 'oauth_client', $data->client_id, ['client' => $pending['client'], 'operation' => 'authorize']);

                return redirect()->away($data->redirect_uri.'?'.http_build_query([
                    'error' => 'access_denied', 'state' => $data->state, 'iss' => Connector::issuer(),
                ]));
            }

            // El navegador solo decide. La solicitud OAuth se reconstruye desde la sesión.
            try {
                $auth = $server->validateAuthorizationRequest($psr->withQueryParams($data->toArray()));
            } catch (OAuthServerException) {
                abort(400);
            }
            if ($data->state !== null) {
                $auth->setState($data->state);
            }
            $auth->setUser(new PassportUser((string) $user->id));
            $auth->setAuthorizationApproved(true);
            Connector::grant($user, $data->client_id, $pending['categories']);
            $redirect = $server->completeAuthorizationRequest($auth, $response);

            return redirect()->away($redirect->getHeaderLine('Location').'&iss='.rawurlencode(Connector::issuer()));
        });
    }
}
