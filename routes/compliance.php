<?php

use App\Compliance\Http\Controllers\BenchmarkController;
use App\Compliance\Http\Controllers\ControlController;
use App\Compliance\Http\Controllers\ControlMeasureController;
use App\Compliance\Http\Controllers\DocumentController;
use App\Compliance\Http\Controllers\DocumentTemplateController;
use App\Compliance\Http\Controllers\EvidenceController;
use App\Compliance\Http\Controllers\EvidenceTextController;
use App\Compliance\Http\Controllers\ExportDocumentController;
use App\Compliance\Http\Controllers\GroupDeclarationController;
use App\Compliance\Http\Controllers\IsoReferenceController;
use App\Compliance\Http\Controllers\LegalController;
use App\Compliance\Http\Controllers\TranscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('controles')->group(function () {
    Route::get('/', [ControlController::class, 'index']);
    Route::post('declaraciones', [GroupDeclarationController::class, 'store']);
    Route::post('declaraciones/{id}/solicitar', [GroupDeclarationController::class, 'requestCertification'])->whereNumber('id');
    Route::post('declaraciones/{id}/certificar', [GroupDeclarationController::class, 'recordCertificate'])->whereNumber('id');
    Route::get('referencias/{edition}', IsoReferenceController::class)->where('edition', '[1-9][0-9]{0,17}');
    Route::post('/', [ControlController::class, 'catalog']);
    Route::post('importacion', [ControlController::class, 'import']);
    Route::post('alcances', [ControlController::class, 'scope']);
    Route::post('decisiones', [ControlController::class, 'decide']);
    Route::post('medidas', [ControlMeasureController::class, 'store']);
    Route::post('medidas/{id}', [ControlMeasureController::class, 'update'])->whereNumber('id');
    Route::post('medidas/{id}/vincular', [ControlMeasureController::class, 'link'])->where('id', '[1-9][0-9]{0,17}');
    Route::post('medidas/{id}/pruebas', [ControlMeasureController::class, 'run'])->whereNumber('id');
    Route::post('pruebas/{id}/revisar', [ControlMeasureController::class, 'review'])->whereNumber('id');
    Route::post('decisiones/{id}/cargo', [ControlController::class, 'assignOwner'])->whereNumber('id');
    Route::post('obligaciones/{id?}', [LegalController::class, 'save'])->whereNumber('id');
    Route::post('correspondencias', [ControlController::class, 'equivalent']);
    Route::post('decisiones/{id}/evaluaciones', [ControlController::class, 'assess'])->whereNumber('id');
    Route::post('decisiones/{id}/reutilizar', [ControlController::class, 'reuse'])->whereNumber('id');
    Route::post('benchmarks', [BenchmarkController::class, 'create']);
    Route::post('benchmarks/excel', [BenchmarkController::class, 'import']);
});

Route::prefix('evidencias')->group(function () {
    Route::prefix('versiones/{id}/lectura-archivo')->whereNumber('id')->controller(EvidenceTextController::class)->group(function () {
        Route::get('/', 'show');
        Route::get('/original', 'original');
        Route::post('/reprocesar', 'reprocess')->middleware('throttle:8,1');
        Route::post('/revisar', 'review');
    });
    Route::get('/', [EvidenceController::class, 'index']);
    Route::post('reglas', [EvidenceController::class, 'rules']);
    Route::post('solicitudes', [EvidenceController::class, 'schedule']);
    Route::post('solicitudes/{id}/cargo', [EvidenceController::class, 'assignOwner'])->whereNumber('id');
    Route::post('programaciones/{id}', [EvidenceController::class, 'reviewSchedule'])->whereNumber('id');
    Route::post('solicitudes/{id}/seguimiento', [EvidenceController::class, 'follow'])->whereNumber('id');
    Route::post('prorrogas/{id}', [EvidenceController::class, 'extend'])->whereNumber('id');
    Route::post('solicitudes/{id}/presentar', [EvidenceController::class, 'submit'])->whereNumber('id');
    Route::post('versiones/{id}/revisar', [EvidenceController::class, 'review'])->whereNumber('id');
    Route::post('documentos', [DocumentController::class, 'create']);
    Route::get('plantillas', [DocumentTemplateController::class, 'index']);
    Route::get('plantillas/{id}', [DocumentTemplateController::class, 'history'])->whereNumber('id');
    Route::post('plantillas', [DocumentTemplateController::class, 'store']);
    Route::post('plantillas/vista', [DocumentTemplateController::class, 'preview'])->middleware('throttle:20,1,template-preview');
    Route::post('documentos/{id}/acceso', [DocumentController::class, 'access'])->whereNumber('id');
    Route::post('versiones/{id}/transicion', [DocumentController::class, 'transition'])->whereNumber('id');
    Route::post('versiones/{id}/lectura', [DocumentController::class, 'read'])->whereNumber('id');
    Route::post('versiones/{id}/constancia', [DocumentController::class, 'external'])->whereNumber('id');
    Route::get('versiones/{id}/exportar/{format}', ExportDocumentController::class)
        ->whereNumber('id')->whereIn('format', ['docx', 'pdf'])->middleware('throttle:20,1');
    Route::prefix('versiones/{id}/transcripciones')->where(['id' => '[1-9][0-9]{0,17}', 'revision' => '[1-9][0-9]{0,8}'])->group(function () {
        Route::get('/{revision?}', [TranscriptionController::class, 'show']);
        Route::get('/{revision}/descarga', [TranscriptionController::class, 'download']);
        Route::post('/', [TranscriptionController::class, 'generate'])->middleware('throttle:10,1');
        Route::post('/correcciones', [TranscriptionController::class, 'correct'])->middleware('throttle:20,1');
    });
    Route::get('versiones/{id}/huellas', [DocumentController::class, 'hashes'])->where('id', '[1-9][0-9]{0,17}');
    Route::get('versiones/{id}/vista', [DocumentController::class, 'preview'])->whereNumber('id');
    Route::get('versiones/{id}', [DocumentController::class, 'download'])->whereNumber('id');
});
