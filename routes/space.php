<?php

use App\Workspace\Http\Controllers\OperationsController;
use App\Workspace\Http\Controllers\PersonalSpaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('espacio')->controller(PersonalSpaceController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/registro', 'record');
    Route::post('/vista', 'saveView');
    Route::delete('/vista/{id}', 'removeView')->whereNumber('id');
    Route::match(['get', 'post', 'delete'], '/borrador/{id}', 'draft')->whereNumber('id');
    Route::post('/lote', 'preview');
    Route::post('/confirmar', 'confirm');
    Route::get('/historial/{source}/{id}/{company}', 'history')->whereNumber(['id', 'company']);
});

Route::prefix('operaciones')->controller(OperationsController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/contexto/{kind}/{id}', 'context')->whereNumber('id');
    Route::post('/campanas', 'start');
    Route::post('/campanas/{campaign}/{grant}', 'decide')->whereNumber(['campaign', 'grant']);
    Route::post('/campanas/{campaign}/{grant}/comprobar', 'verify')->whereNumber(['campaign', 'grant']);
    Route::post('/propuesta/{id}', 'proposal')->whereNumber('id');
    Route::post('/{operation}/{id}', 'record')->whereNumber('id');
});
