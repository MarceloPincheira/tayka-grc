<?php

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Assert;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('omite la guía de diseño y protege el panel en producción', function () {
    app()->instance('env', 'production');
    config(['app.env' => 'production']);

    // Volvemos a cargar las rutas web sin las que Laravel ya registró en testing.
    Route::setRoutes(new RouteCollection);
    Route::middleware('web')->group(base_path('routes/web.php'));

    Route::getRoutes()->refreshNameLookups();
    $uris = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => $route->uri());

    Assert::assertNotContains('diseno', $uris);
    Assert::assertContains('/', $uris);
    Assert::assertContains('auth', Route::getRoutes()->getByName('dashboard')->middleware());
});
