<?php

use App\Assistance\Http\Controllers\LocalApiController;
use App\Mcp\Http\Controllers\DiscoveryController;
use App\Mcp\Http\Middleware\RequireConnection;
use App\Mcp\OAuth\Http\Middleware\EnsureEnabled;
use App\Mcp\Servers\ConsultationServer;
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

Route::prefix('api/local')->controller(LocalApiController::class)
    ->middleware('throttle:120,1,local')->group(function () {
        Route::get('/', 'discover');
        Route::post('device', 'start')->middleware('throttle:12,1,devices');
        Route::post('token', 'token');
        Route::post('tools', 'tools');
    });
