<?php

use App\Exchange\Http\Controllers\ExchangeController;
use Illuminate\Support\Facades\Route;

Route::prefix('intercambio')->whereNumber(['company', 'template', 'batch'])->controller(ExchangeController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/empresas/{company}/plantillas', 'template');
    Route::post('/empresas/{company}/benchmarks', 'benchmarks');
    Route::get('/empresas/{company}/exportar/{module}', 'export');
    Route::get('/empresas/{company}/descargar/{module}', 'download')->name('exchange.download')->middleware('signed');
    Route::post('/plantillas/{template}/cargas', 'upload');
    Route::post('/cargas/{batch}/corregir', 'correct');
    Route::post('/cargas/{batch}/aplicar', 'apply');
    Route::post('/cargas/{batch}/revertir', 'reverse');
    Route::get('/cargas/{batch}/rechazos', 'rejected');
});
