<?php

use App\Review\Http\Controllers\DirectionController;
use App\Review\Http\Controllers\DocumentReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('revision-documental')->controller(DocumentReviewController::class)->where(['id' => '[0-9]+', 'file' => '[0-9]+', 'other' => '[0-9]+'])->group(function () {
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::get('{id}/aprobaciones', 'approvals');
    Route::get('{id}/comparar/{other}', 'compare');
    Route::get('{id}/{kind}/{file}', 'download')->whereIn('kind', ['archivos', 'emisiones']);
    Route::post('{id}/{operation}', 'save');
});

Route::prefix('revision-direccion')->controller(DirectionController::class)->where(['auditId' => '[0-9]+', 'id' => '[0-9]+', 'download' => 'descarga'])->group(function () {
    Route::get('/', 'index');
    Route::get('{auditId}/{operation}/{id?}/{download?}', 'read')->whereIn('operation', ['diagnostico', 'seguimiento', 'catalogo', 'listas', 'cortes', 'expedientes', 'informes']);
    Route::post('{auditId}/{operation}', 'save')->whereIn('operation', ['cortes', 'expedientes', 'informes', 'plantillas', 'listas', 'respuestas', 'actas', 'enmiendas', 'acuerdos', 'cerrar', 'indicadores', 'dictamen']);
});
