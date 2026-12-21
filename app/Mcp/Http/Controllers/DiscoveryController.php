<?php

namespace App\Mcp\Http\Controllers;

use App\Mcp\Services\Connector;
use Illuminate\Http\JsonResponse;

final class DiscoveryController
{
    public function resource(): JsonResponse
    {
        return response()->json([
            'resource' => Connector::resource(),
            'resource_name' => 'Tayka GRC',
            'authorization_servers' => [Connector::issuer()],
            'bearer_methods_supported' => ['header'],
            'scopes_supported' => ['mcp:use'],
        ]);
    }

    public function issuer(): JsonResponse
    {
        $issuer = Connector::issuer();

        return response()->json([
            'issuer' => $issuer,
            'authorization_response_iss_parameter_supported' => true,
            'authorization_endpoint' => $issuer.'/oauth/authorize',
            'token_endpoint' => $issuer.'/oauth/token',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post'],
            'code_challenge_methods_supported' => ['S256'],
            'scopes_supported' => ['mcp:use'],
        ]);
    }
}
