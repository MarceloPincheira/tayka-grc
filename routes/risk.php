<?php

use App\Risk\Http\Controllers\CommitteeController;
use App\Risk\Http\Controllers\RiskController;
use App\Risk\Http\Controllers\RiskCycleController;
use Illuminate\Support\Facades\Route;

Route::prefix('comite')->controller(CommitteeController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/sesiones', 'meeting');
    Route::post('/reglas', 'rules');
    Route::post('/sesiones/{id}/actas', 'minutes')->whereNumber('id');
    Route::post('/asuntos', 'propose');
    Route::post('/asuntos/{id}/{operation}', 'topic')->whereNumber('id')->whereIn('operation', ['editar', 'abrir', 'postergar', 'votar']);
    Route::post('/actas/{id}/{operation}', 'minute')->whereNumber('id')->whereIn('operation', ['revisar', 'firmar', 'oficializar', 'enmiendas']);
    Route::post('/suplencias', 'substitution');
    Route::post('/suplencias/{id}/revocar', 'revoke')->whereNumber('id');
});

Route::prefix('riesgos/ciclos')->controller(RiskCycleController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::get('/{id}', 'show')->whereNumber('id');
    Route::post('/{id}/revisar/{risk}', 'review')->whereNumber(['id', 'risk']);
    Route::post('/{id}/cerrar', 'close')->whereNumber('id');
});

Route::controller(RiskController::class)->group(function () {
    Route::post('riesgos/{id}/propietario', 'assignOwner')->whereNumber('id');
    foreach (['riesgos' => 'risks', 'acciones' => 'actions', 'incidentes' => 'incidents', 'auditorias' => 'audits'] as $path => $table) {
        Route::get($path, 'index')->defaults('resource', $table);
        Route::post($path, 'store')->defaults('resource', $table);
        Route::post("$path/{id}/titulo", 'rename')->whereNumber('id')->defaults('resource', $table);
    }
    Route::post('riesgos/{id}/evaluaciones', 'assess')->whereNumber('id');
    Route::post('riesgos/{id}/decisiones', 'decide')->whereNumber('id');
    Route::post('acciones/{id}/vinculos', 'link')->whereNumber('id');
    Route::post('acciones/{id}/avance', 'progress')->whereNumber('id');
    Route::post('auditorias/{id}/cerrar', 'closeAudit')->whereNumber('id');
    Route::post('auditorias/{id}/hallazgos', 'finding')->whereNumber('id');
    Route::post('auditorias/{id}/lectores', 'auditor')->whereNumber('id');
    Route::post('incidentes/{id}/seguimiento', 'followUp')->whereNumber('id');
    Route::post('hallazgos/{id}/seguimiento', 'followUpFinding')->whereNumber('id');
    Route::post('hallazgos/{id}/publicacion', 'release')->whereNumber('id');
});
