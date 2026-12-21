<?php

namespace App\Mcp\OAuth\Http\Controllers;

use App\Mcp\OAuth\Data\TokenData;
use App\Mcp\Services\Connector;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Client;
use Laravel\Passport\Http\Controllers\ConvertsPsrResponses;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResourceServer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

final class TokenController
{
    use ConvertsPsrResponses;

    public function __invoke(
        Request $request,
        ServerRequestInterface $psr,
        ResponseInterface $response,
        AuthorizationServer $server,
        ResourceServer $resource,
    ): Response {
        try {
            $body = (array) $psr->getParsedBody();
            $data = TokenData::validateAndCreate($body + [
                'client_id' => $request->getUser(), 'scope' => 'mcp:use', 'resource' => Connector::resource(),
            ]);
            if ($request->getUser() !== null && ($request->getUser() !== $data->client_id || isset($body['client_secret']))) {
                throw OAuthServerException::invalidRequest('client_id');
            }

            return DB::transaction(function () use ($data, $server, $resource, $psr, $response) {
                // Serializar el canje con las revocaciones y con el consumo del mismo código.
                $client = Client::lockForUpdate()->find($data->client_id);
                if (! $client || ! Connector::client($data->client_id)) {
                    throw OAuthServerException::invalidClient($psr);
                }
                if ($data->redirect_uri !== null && ! in_array($data->redirect_uri, $client->redirect_uris, true)) {
                    throw OAuthServerException::invalidRequest('redirect_uri');
                }
                $issued = $server->respondToAccessTokenRequest($psr, $response);
                $token = json_decode((string) $issued->getBody(), true, flags: JSON_THROW_ON_ERROR)['access_token'];

                // Passport identifica al titular del código o de la renovación. Si su acceso
                // ya no está vigente, se revierte la emisión antes de entregar las credenciales.
                $identity = $resource->validateAuthenticatedRequest($psr->withHeader('Authorization', 'Bearer '.$token));
                $user = User::sharedLock()->find($identity->getAttribute('oauth_user_id'));
                if (! $user || $identity->getAttribute('oauth_client_id') !== $data->client_id
                    || $identity->getAttribute('oauth_scopes') !== ['mcp:use']
                    || ! Connector::access($user, $data->client_id)) {
                    throw OAuthServerException::invalidGrant();
                }

                return $this->convertResponse($issued);
            });
        } catch (ValidationException) {
            return response()->json(['error' => 'invalid_request'], 400);
        } catch (OAuthServerException $error) {
            // El cuerpo PSR-7 anterior puede contener credenciales de una transacción revertida.
            return $this->convertResponse($error->generateHttpResponse(app(ResponseInterface::class)));
        }
    }
}
