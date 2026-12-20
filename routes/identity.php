<?php

use App\Identity\CatalogEntry;
use App\Identity\Challenge;
use App\Identity\EnsureAccess;
use App\Identity\MfaController;
use App\Identity\OrganizationController;
use App\Identity\PrivilegeController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;

Route::middleware('guest')->group(function () {
    Route::inertia('/login', 'Identity/Login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:identity-login');
    Route::middleware(Challenge::class)->group(function () {
        Route::inertia('/two-factor-challenge', 'Identity/Challenge')->name('two-factor.login');
        Route::post('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])->middleware('throttle:identity-factor');
    });
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureAccess::class.':enroll'])->group(function () {
    Route::get('/mfa', [MfaController::class, 'show']);
    Route::post('/mfa/activar', [MfaController::class, 'enroll'])->middleware('throttle:identity-factor');
    Route::post('/mfa/confirmar', [MfaController::class, 'confirm'])->middleware('throttle:identity-factor');
});

Route::middleware(['auth', EnsureAccess::class])->group(function () {
    Route::prefix('organizacion')->whereNumber(['person', 'user'])->controller(OrganizationController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/empresas', 'company');
        Route::post('/personas', 'person');
        Route::post('/personas/{person}/cuenta', 'account');
        Route::post('/personas/{person}/trasladar', 'transfer');
        Route::post('/personas/{person}/baja', 'terminate');
        Route::post('/cuentas/{user}/restablecer', 'reset');
        Route::post('/cuentas/{user}/revisar', 'review');
        Route::post('/finalizar', 'finish');
        Route::post('/catalogos', 'catalog');
        Route::patch('/catalogos/{type}/{id}', 'updateCatalog')->whereIn('type', CatalogEntry::TYPES)->whereNumber('id');
        Route::post('/asignaciones', 'assign');
        Route::post('/asignaciones/{assignment}/finalizar', 'finishAssignment')->whereNumber('assignment');
        Route::post('/raci', 'raci');
        Route::post('/guardias', 'duty');
        Route::post('/guardias/{duty}/relevar', 'relieve')->whereNumber('duty');
    });
    Route::prefix('accesos')->whereNumber('id')->controller(PrivilegeController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'request');
        Route::post('/{id}/{decision}', 'decide')->whereIn('decision', ['aprobar', 'rechazar', 'verificar', 'revocar']);
    });
});
