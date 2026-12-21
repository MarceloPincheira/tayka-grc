<?php

namespace App\Mcp\OAuth\Http\Controllers;

use App\Mcp\OAuth\Actions\IssueAccessToken;
use App\Mcp\OAuth\Data\TokenData;
use App\Mcp\Services\Connector;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Http\Controllers\ConvertsPsrResponses;
use League\OAuth2\Server\Exception\OAuthServerException;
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
        IssueAccessToken $action,
    ): Response {
        try {
            $data = $this->tokenRequest($request, $psr);

            return $this->convertResponse($action->execute($data, $psr, $response));
        } catch (ValidationException) {
            return response()->json(['error' => 'invalid_request'], 400);
        } catch (OAuthServerException $error) {
            // El cuerpo PSR-7 anterior puede contener credenciales de una transacción revertida.
            return $this->convertResponse($error->generateHttpResponse(app(ResponseInterface::class)));
        }
    }

    private function tokenRequest(Request $request, ServerRequestInterface $psr): TokenData
    {
        $body = (array) $psr->getParsedBody();
        $basicClient = $request->getUser();
        $data = TokenData::validateAndCreate($body + [
            'client_id' => $basicClient,
            'scope' => 'mcp:use',
            'resource' => Connector::resource(),
        ]);
        if ($basicClient !== null && ($basicClient !== $data->client_id || isset($body['client_secret']))) {
            throw OAuthServerException::invalidRequest('client_id');
        }

        return $data;
    }
}
