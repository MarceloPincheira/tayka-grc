<?php

use App\Mcp\ConsultationServer;
use App\Mcp\DiscoveryController;
use App\Mcp\OAuth\EnsureEnabled;
use App\Mcp\RequireConnection;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Middleware\AddWwwAuthenticateHeader;

Route::middleware(EnsureEnabled::class)->group(function () {
    Route::get('/.well-known/oauth-protected-resource/mcp', [DiscoveryController::class, 'resource']);
    Route::get('/.well-known/oauth-protected-resource', [DiscoveryController::class, 'resource']);
    Route::get('/.well-known/oauth-authorization-server', [DiscoveryController::class, 'issuer']);

    Mcp::web('/mcp', ConsultationServer::class)
        ->withoutMiddleware(AddWwwAuthenticateHeader::class)
        ->middleware(['throttle:120,1,mcp', RequireConnection::class]);
});
