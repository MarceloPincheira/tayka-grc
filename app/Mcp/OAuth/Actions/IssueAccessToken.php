<?php

namespace App\Mcp\OAuth\Actions;

use App\Mcp\OAuth\Data\TokenData;
use App\Mcp\Services\Connector;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Client;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResourceServer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class IssueAccessToken
{
    public function __construct(
        private AuthorizationServer $server,
        private ResourceServer $resource,
    ) {}

    public function execute(
        TokenData $data,
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        return DB::transaction(function () use ($data, $request, $response) {
            $this->lockClient($data, $request);
            $issued = $this->server->respondToAccessTokenRequest($request, $response);
            $this->verifyGrant($data, $request, $issued);

            return $issued;
        });
    }

    private function lockClient(TokenData $data, ServerRequestInterface $request): void
    {
        // Serializar el canje con las revocaciones y con el consumo del mismo código.
        $client = Client::lockForUpdate()->find($data->client_id);
        if (! $client || ! Connector::client($data->client_id)) {
            throw OAuthServerException::invalidClient($request);
        }
        if ($data->redirect_uri !== null && ! in_array($data->redirect_uri, $client->redirect_uris, true)) {
            throw OAuthServerException::invalidRequest('redirect_uri');
        }
    }

    private function verifyGrant(TokenData $data, ServerRequestInterface $request, ResponseInterface $issued): void
    {
        // Comprobar al titular identificado por Passport antes de confirmar la transacción.
        $token = json_decode((string) $issued->getBody(), true, flags: JSON_THROW_ON_ERROR)['access_token'];
        $authenticated = $request->withHeader('Authorization', 'Bearer '.$token);
        $identity = $this->resource->validateAuthenticatedRequest($authenticated);
        $user = User::sharedLock()->find($identity->getAttribute('oauth_user_id'));
        if (! $user || $identity->getAttribute('oauth_client_id') !== $data->client_id
            || $identity->getAttribute('oauth_scopes') !== ['mcp:use']
            || ! Connector::access($user, $data->client_id)) {
            throw OAuthServerException::invalidGrant();
        }
    }
}
