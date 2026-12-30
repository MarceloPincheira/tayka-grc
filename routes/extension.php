<?php

use App\Extension\Http\Controllers\ChangesController;
use App\Extension\Http\Controllers\ContinuityController;
use App\Extension\Http\Controllers\PrivacyController;
use App\Extension\Http\Controllers\TrainingCertificateController;
use App\Extension\Http\Controllers\TrainingController;
use Illuminate\Support\Facades\Route;

Route::prefix('continuidad')->controller(ContinuityController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'save');
    Route::post('/{id}/versiones', 'save')->whereNumber('id');
    Route::post('/{id}/planes', 'plan')->whereNumber(['id']);
    Route::post('/{id}/simulacros', 'schedule')->whereNumber(['id']);
    Route::post('/{id}/simulacros/{item}', 'complete')->whereNumber(['id', 'item']);
    Route::get('/{id}/planes/{item}/anexo', 'attachment')->whereNumber(['id', 'item']);
    Route::get('/{id}/simulacros/{item}/evidencia', 'evidence')->whereNumber(['id', 'item']);
});

Route::prefix('capacitacion')->controller(TrainingController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'create');
    Route::get('/{id}/material/{version}/presentacion', 'presentation')->whereNumber(['id', 'version']);
    Route::post('/{id}/nomina', 'sync')->whereNumber('id');
    Route::post('/{id}/asignaciones/{item}/respuestas', 'answer')->whereNumber(['id', 'item']);
    Route::post('/{id}/material', 'material')->whereNumber(['id']);
    Route::post('/{id}/asignaciones/{item}/lectura', 'read')->whereNumber(['id', 'item']);
    Route::post('/{id}/asignaciones/{item}/asistencia', 'attendance')->whereNumber(['id', 'item']);
    Route::post('/{id}/asignaciones/{item}/intentos', 'attempt')->whereNumber(['id', 'item']);
    Route::get('/{id}/asignaciones/{item}/certificado', [TrainingCertificateController::class, 'html'])->whereNumber(['id', 'item']);
    Route::get('/{id}/asignaciones/{item}/certificado.pdf', [TrainingCertificateController::class, 'pdf'])->whereNumber(['id', 'item']);
    Route::post('/{id}/asignaciones/{item}/certificado/verificar', [TrainingCertificateController::class, 'verify'])->whereNumber(['id', 'item']);
    Route::get('/{id}/asignaciones/{item}/asistencia', 'proof')->whereNumber(['id', 'item']);
    Route::get('/{id}/asignaciones/{item}/intentos/{event}', 'attemptProof')->whereNumber(['id', 'item', 'event']);
});

Route::prefix('cambios')->controller(ChangesController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'save');
    Route::post('/{id}/versiones', 'save')->whereNumber('id');
    Route::post('/{id}/decisiones', 'decision')->whereNumber(['id']);
    Route::post('/{id}/pasos', 'step')->whereNumber(['id']);
    Route::post('/{id}/revision', 'review')->whereNumber(['id']);
    Route::post('/{id}/cierre', 'close')->whereNumber(['id']);
    Route::get('/{id}/pasos/{item}/evidencia', 'proof')->whereNumber(['id', 'item']);
});

Route::prefix('privacidad')->controller(PrivacyController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'save');
    Route::post('/{id}/versiones', 'save')->whereNumber('id');
    Route::post('/{id}/evaluaciones', 'assess')->whereNumber(['id']);
    Route::post('/{id}/derechos', 'request')->whereNumber(['id']);
    Route::post('/{id}/derechos/{item}', 'respond')->whereNumber(['id', 'item']);
    Route::post('/{id}/conservacion', 'retain')->whereNumber(['id']);
    Route::post('/{id}/conservacion/{item}', 'dispose')->whereNumber(['id', 'item']);
    Route::post('/{id}/incidentes', 'incident')->whereNumber(['id']);
    Route::get('/{id}/derechos/{item}/evidencia', 'requestProof')->whereNumber(['id', 'item']);
    Route::get('/{id}/incidentes/{item}/evidencia', 'incidentProof')->whereNumber(['id', 'item']);
    Route::get('/{id}/conservacion/{item}/evidencia', 'retentionProof')->whereNumber(['id', 'item']);
});
