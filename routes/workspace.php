<?php

use App\Workspace\Http\Controllers\CommunicationController;
use App\Workspace\Http\Controllers\IndicatorController;
use App\Workspace\Http\Controllers\InventoryController;
use App\Workspace\Http\Controllers\SavedEvidenceSearchController;
use App\Workspace\Http\Controllers\SearchController;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Support\Facades\Route;

Route::get('/inventario', [InventoryController::class, 'index']);
Route::post('/inventario/codificaciones', [InventoryController::class, 'coding']);
Route::patch('/inventario/codificaciones/{id}', [InventoryController::class, 'coding'])->whereNumber('id');
Route::post('/inventario/dependencias', [InventoryController::class, 'link']);
Route::prefix('inventario/proveedores/{supplier}')->whereNumber(['supplier', 'service'])->controller(InventoryController::class)->group(function () {
    Route::patch('/', 'identify');
    Route::post('/servicios', 'service');
    Route::patch('/servicios/{service}', 'service');
});
Route::post('/inventario/{type}', [InventoryController::class, 'store'])->whereIn('type', InventoryQuery::ENTITIES);
Route::patch('/inventario/{type}/{id}', [InventoryController::class, 'update'])->whereIn('type', array_keys(InventoryPolicy::CORRECTIONS))->whereNumber('id');
Route::post('/inventario/{type}/{id}/reasignar', [InventoryController::class, 'reassign'])->whereIn('type', InventoryPolicy::OWNED)->whereNumber('id');
Route::post('/contratos/{id}/evidencias', [InventoryController::class, 'attach'])->whereNumber('id');
Route::post('/contratos/{id}/terminar', [InventoryController::class, 'terminate'])->whereNumber('id');

Route::get('/buscar', SearchController::class);
Route::post('/buscar/sugerencias', [SearchController::class, 'suggestions']);
Route::prefix('espacio/consultas-evidencias')->controller(SavedEvidenceSearchController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::post('/{id}/revalidar', 'compare')->whereNumber('id');
    Route::delete('/{id}', 'destroy')->whereNumber('id');
});
Route::controller(CommunicationController::class)->group(function () {
    Route::get('/comunicaciones', 'index');
    Route::post('/comunicaciones/{company}', 'post')->whereNumber('company');
    Route::post('/comunicaciones/{company}/canales', 'configure')->whereNumber('company');
});

Route::post('/indicadores', [IndicatorController::class, 'store']);
Route::post('/indicadores/{id}', [IndicatorController::class, 'update'])->whereNumber('id');
Route::post('/indicadores/{id}/mediciones', [IndicatorController::class, 'measure'])->whereNumber('id');
Route::get('/indicadores/{id}/mediciones/{measurement}/origen', [IndicatorController::class, 'source'])->whereNumber(['id', 'measurement']);

require __DIR__.'/diligence.php';
require __DIR__.'/exchange.php';
