<?php

namespace App\Mcp\OAuth\Actions;

use App\Mcp\OAuth\Data\AuthorizationData;
use App\Mcp\OAuth\Data\ConsentData;
use App\Mcp\Services\Connector;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Bridge\User as PassportUser;
use Laravel\Passport\Client;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * @phpstan-type Pending array{
 *     nonce: string, expires: int, user: int, version: int, client: string,
 *     categories: list<string>, request: array<string, mixed>
 * }
 */
final class DecideConsent
{
    public function __construct(private AuthorizationServer $server) {}

    /** @param Pending|null $pending */
    public function execute(
        User $actor,
        ?array $pending,
        ConsentData $consent,
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): string {
        abort_unless($pending && hash_equals($pending['nonce'], $consent->nonce), 403);
        abort_unless($pending['expires'] > now()->timestamp && $pending['user'] === $actor->id, 403);
        abort_unless($pending['version'] === $actor->session_version, 403);
        abort_unless($pending['categories'] === Connector::categories(), 403);

        // El navegador solo decide. La solicitud OAuth se reconstruye desde la sesión.
        $data = AuthorizationData::from($pending['request']);

        return DB::transaction(function () use ($data, $pending, $consent, $request, $response) {
            $user = $this->verifyCurrentAccess($data, $pending);
            if ($consent->decision === 'deny') {
                return $this->deny($data, $pending['client']);
            }

            return $this->approve($data, $user, $pending['categories'], $request, $response);
        });
    }

    /** @param Pending $pending */
    private function verifyCurrentAccess(AuthorizationData $data, array $pending): User
    {
        $client = Client::lockForUpdate()->find($data->client_id);
        $user = User::sharedLock()->find($pending['user']);
        abort_unless($user && $pending['version'] === $user->session_version && Connector::eligible($user), 403);
        abort_unless($client && Connector::client($data->client_id) === $pending['client'], 403);
        abort_unless(in_array($data->redirect_uri, $client->redirect_uris, true), 403);
        abort_unless($data->resource === Connector::resource(), 403);

        return $user;
    }

    private function deny(AuthorizationData $data, string $client): string
    {
        Audit::record('mcp.denied', 'oauth_client', $data->client_id, [
            'client' => $client,
            'operation' => 'authorize',
        ]);

        return $data->redirect_uri.'?'.http_build_query([
            'error' => 'access_denied',
            'state' => $data->state,
            'iss' => Connector::issuer(),
        ]);
    }

    /** @param list<string> $categories */
    private function approve(
        AuthorizationData $data,
        User $user,
        array $categories,
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): string {
        try {
            $auth = $this->server->validateAuthorizationRequest($request->withQueryParams($data->toArray()));
        } catch (OAuthServerException) {
            abort(400);
        }
        if ($data->state !== null) {
            $auth->setState($data->state);
        }
        $auth->setUser(new PassportUser((string) $user->id));
        $auth->setAuthorizationApproved(true);
        Connector::grant($user, $data->client_id, $categories);
        $redirect = $this->server->completeAuthorizationRequest($auth, $response);

        return $redirect->getHeaderLine('Location').'&iss='.rawurlencode(Connector::issuer());
    }
}
