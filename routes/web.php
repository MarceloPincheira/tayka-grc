<?php

use App\Identity\Http\Middleware\EnsureAccess;
use App\Workspace\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

if (app()->environment(['local', 'testing'])) {
    Route::inertia('/diseno', 'DesignSystem')->name('design');
}

require __DIR__.'/identity.php';

Route::middleware(['auth', EnsureAccess::class])->group(function () {
    Route::get('/', [WorkspaceController::class, 'home'])->name('dashboard');
    Route::get('/mi-trabajo', [WorkspaceController::class, 'work']);
    Route::get('/bandeja', [WorkspaceController::class, 'inbox']);
    Route::get('/bandeja/resumen', [WorkspaceController::class, 'notifications']);
    Route::post('/bandeja/{id}/abrir', [WorkspaceController::class, 'open'])->whereNumber('id');
    Route::post('/bandeja/{id}', [WorkspaceController::class, 'read'])->whereNumber('id');
    Route::get('/bitacora', [WorkspaceController::class, 'audit']);
    Route::get('/bitacora/sistema', [WorkspaceController::class, 'systemEvents']);
    require __DIR__.'/compliance.php';
    require __DIR__.'/risk.php';
    require __DIR__.'/workspace.php';
    require __DIR__.'/space.php';
    require __DIR__.'/assistance.php';
    require __DIR__.'/review.php';
    require __DIR__.'/extension.php';
});
