<?php

use App\Identity\Http\Controllers\GroupLogoController;
use App\Identity\Http\Controllers\MfaController;
use App\Identity\Http\Controllers\OrganizationController;
use App\Identity\Http\Controllers\PermissionProfileController;
use App\Identity\Http\Controllers\PrivilegeController;
use App\Identity\Http\Controllers\ProfileController;
use App\Identity\Http\Controllers\ProfileMfaController;
use App\Identity\Http\Controllers\ProfilePhotoController;
use App\Identity\Http\Middleware\Challenge;
use App\Identity\Http\Middleware\EnsureAccess;
use App\Identity\Models\CatalogEntry;
use App\Workspace\Data\InventoryRaciData;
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
    Route::get('/perfil', [ProfileController::class, 'show']);
    Route::patch('/perfil/nombre', [ProfileController::class, 'name']);
    Route::delete('/perfil/conexiones/{id}', [ProfileController::class, 'revokeConnection'])->whereNumber('id');
    Route::patch('/perfil/tema', [ProfileController::class, 'theme']);
    Route::put('/perfil/contrasena', [ProfileController::class, 'password'])->middleware('throttle:5,1,profile-password');
    Route::post('/perfil/2fa/iniciar', [ProfileMfaController::class, 'start'])->middleware('throttle:5,1,profile-mfa-start')->block();
    Route::post('/perfil/2fa/confirmar', [ProfileMfaController::class, 'confirm'])->middleware('throttle:5,1,profile-mfa-confirm')->block();
    Route::delete('/perfil/2fa', [ProfileMfaController::class, 'cancel'])->block();
    Route::get('/perfil/foto', [ProfilePhotoController::class, 'show']);
    Route::post('/perfil/foto', [ProfilePhotoController::class, 'store'])->middleware('throttle:10,1,profile-photo');
    Route::delete('/perfil/foto', [ProfilePhotoController::class, 'destroy']);

    Route::get('/organizacion/grupo/logo', [GroupLogoController::class, 'show']);
    Route::post('/organizacion/grupo/logo', [GroupLogoController::class, 'store'])->middleware('throttle:30,1,group-logo');
    Route::delete('/organizacion/grupo/logo', [GroupLogoController::class, 'destroy']);

    Route::prefix('organizacion')->whereNumber(['person', 'user'])->controller(OrganizationController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('/grupo', 'group');
        Route::post('/empresas', 'company');
        Route::patch('/empresas/{company}', 'updateCompany')->whereNumber('company');
        Route::post('/personas', 'person');
        Route::patch('/personas/{person}', 'updatePerson');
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
        Route::patch('/raci/inventario/{type}/{id}', 'editInventoryRaci')->whereIn('type', InventoryRaciData::TYPES)->whereNumber('id');
    });
    Route::prefix('accesos/perfiles')->whereNumber('id')->controller(PermissionProfileController::class)->group(function () {
        Route::post('/', 'save');
        Route::post('/{id}/publicar', 'publish');
        Route::post('/{id}/retirar', 'retire');
    });
    Route::prefix('accesos')->whereNumber('id')->controller(PrivilegeController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'request');
        Route::post('/anticipar', 'preview');
        Route::post('/{id}/{decision}', 'decide')->whereIn('decision', ['aprobar', 'rechazar', 'verificar', 'revocar']);
    });
});
