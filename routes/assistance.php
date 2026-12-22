<?php

use App\Assistance\Http\Controllers\IntakeController;
use App\Assistance\Http\Controllers\LocalController;
use App\Assistance\Services\ConnectorBundle;
use Illuminate\Support\Facades\Route;

Route::prefix('asistencia-local')->controller(LocalController::class)->group(function () {
    Route::get('/', 'show');
    Route::get('instalador/{client}', 'download')->whereIn('client', ConnectorBundle::clients());
    Route::post('/reglas', 'configure');
    Route::post('/autorizar', 'authorizeDevice');
    Route::delete('/{id}', 'revoke')->whereNumber('id');
    Route::post('/compartir', 'share');
    Route::delete('/fragmentos/{id}', 'cancel');
    Route::post('/propuestas/{id}', 'decide');
});
Route::prefix('incorporacion')->controller(IntakeController::class)->group(function () {
    Route::get('/{id?}', 'show')->whereNumber('id');
    Route::get('/fuentes/{id}', 'download');
    Route::post('/', 'upload')->middleware('throttle:10,1,intake');
    Route::post('/{id}/mapear', 'map');
    Route::post('/{id}/fechas', 'resolve');
    Route::post('/{id}/corregir', 'correct');
    Route::post('/{id}/aplicar', 'apply');
    Route::post('/{id}/revertir', 'undo');
});
