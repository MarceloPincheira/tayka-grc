<?php

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Assert;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('no registra la guía de diseño ni la redirección de la raíz en producción', function () {
    app()->instance('env', 'production');
    config(['app.env' => 'production']);

    // Volvemos a cargar las rutas web sin las que Laravel ya registró en testing.
    Route::setRoutes(new RouteCollection);
    Route::middleware('web')->group(base_path('routes/web.php'));

    $uris = collect(Route::getRoutes())->map(fn ($route) => $route->uri());

    Assert::assertNotContains('diseno', $uris);
    Assert::assertNotContains('/', $uris);
});
