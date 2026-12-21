<?php

use App\Identity\Http\Middleware\EnsureAccess;
use App\Mcp\OAuth\Http\Controllers\AuthorizationController;
use App\Mcp\OAuth\Http\Controllers\TokenController;
use App\Mcp\OAuth\Http\Middleware\AuditDeniedConsent;
use App\Mcp\OAuth\Http\Middleware\EnsureEnabled;
use Illuminate\Support\Facades\Route;

Route::prefix('oauth')->middleware(EnsureEnabled::class)->group(function () {
    Route::middleware(['web', 'auth', EnsureAccess::class, 'throttle:30,1,mcp-consent', AuditDeniedConsent::class])->group(function () {
        Route::get('authorize', [AuthorizationController::class, 'show'])->block()->name('passport.authorizations.authorize');
        Route::post('authorize', [AuthorizationController::class, 'decide'])->block()->name('passport.authorizations.approve');
    });

    Route::post('token', TokenController::class)->middleware('throttle:60,1,mcp-token')->name('passport.token');
});
