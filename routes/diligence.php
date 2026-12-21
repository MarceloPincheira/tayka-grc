<?php

use App\Diligence\Http\Controllers\DiligenceController;
use App\Diligence\Http\Controllers\PackageController;
use Illuminate\Support\Facades\Route;

Route::prefix('terceros')->group(function () {
    Route::controller(DiligenceController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/{id}/titulo', 'rename')->whereNumber('id');
        Route::post('/{id}/revisar', 'review')->whereNumber('id');
        Route::post('/preguntas/{id}/asignar', 'assign')->whereNumber('id');
        Route::post('/preguntas/{id}/responder', 'answer')->whereNumber('id');
        Route::post('/preguntas/{id}/biblioteca', 'library')->whereNumber('id');
        Route::post('/preguntas/{id}/compromisos', 'commit')->whereNumber('id');
    });
    Route::controller(PackageController::class)->group(function () {
        Route::post('/{id}/perfiles', 'profile')->whereNumber('id');
        Route::post('/{id}/paquetes', 'generate')->whereNumber('id');
        Route::get('/paquetes/{id}', 'download')->whereNumber('id');
        Route::post('/paquetes/{id}/confirmar', 'confirm')->whereNumber('id');
    });
});
