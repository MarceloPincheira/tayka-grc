<?php

use App\Workspace\CommunicationController;
use App\Workspace\IndicatorController;
use App\Workspace\InventoryController;
use App\Workspace\InventoryPolicy;
use App\Workspace\InventoryQuery;
use App\Workspace\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/inventario', [InventoryController::class, 'index']);
Route::post('/inventario/dependencias', [InventoryController::class, 'link']);
Route::prefix('inventario/proveedores/{supplier}')->whereNumber(['supplier', 'service'])->controller(InventoryController::class)->group(function () {
    Route::patch('/', 'identify');
    Route::post('/servicios', 'service');
    Route::patch('/servicios/{service}', 'service');
});
Route::post('/inventario/{type}', [InventoryController::class, 'store'])->whereIn('type', InventoryQuery::ENTITIES);
Route::post('/inventario/{type}/{id}/reasignar', [InventoryController::class, 'reassign'])->whereIn('type', InventoryPolicy::OWNED)->whereNumber('id');
Route::post('/contratos/{id}/evidencias', [InventoryController::class, 'attach'])->whereNumber('id');
Route::post('/contratos/{id}/terminar', [InventoryController::class, 'terminate'])->whereNumber('id');

Route::get('/buscar', SearchController::class);
Route::controller(CommunicationController::class)->group(function () {
    Route::get('/comunicaciones', 'index');
    Route::post('/comunicaciones/{company}', 'post')->whereNumber('company');
    Route::post('/comunicaciones/{company}/canales', 'configure')->whereNumber('company');
});

Route::post('/indicadores', [IndicatorController::class, 'store']);
Route::post('/indicadores/{id}/mediciones', [IndicatorController::class, 'measure'])->whereNumber('id');

require __DIR__.'/diligence.php';
require __DIR__.'/exchange.php';
