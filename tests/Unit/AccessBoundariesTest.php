<?php

use App\Identity\Http\Middleware\EnsureAccess;
use App\Identity\Rbac\Catalog;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('exige una decisión de acceso por entrada web, trabajo o herramienta del SGSI', function () {
    $entryPoints = require base_path('tests/Support/AccessBoundaries.php');
    $seen = [];
    foreach (Route::getRoutes()->getRoutes() as $route) {
        $controller = $route->getControllerClass();
        if (! $controller || ! str_starts_with($controller, 'App\\')) {
            continue;
        }
        $key = $route->getActionName();
        $policy = $entryPoints[$controller] ?? null;
        expect($policy)->not->toBeNull($key);
        if ($policy === 'session' || $policy === 'connector') {
            continue;
        }
        expect(class_exists($policy))->toBeTrue($key);
        expect($route->middleware())->toContain('auth', EnsureAccess::class);
        $seen[] = $key;
    }
    expect(count($seen))->toBeGreaterThan(100);
    foreach (['Jobs', 'Tools'] as $directory) {
        foreach (glob(app_path("*/$directory/*.php")) as $path) {
            $source = file_get_contents($path);
            $name = basename($path, '.php');
            expect($source)->toContain($entryPoints[$name]);
        }
    }
});

it('contrasta el catálogo distribuido con la especificación aprobada', function () {
    $matrix = array_merge((array) glob(base_path('openspec/changes/perfiles-de-permisos-rbac/matriz.csv')), (array) glob(base_path('openspec/changes/archive/*-perfiles-de-permisos-rbac/matriz.csv')));
    expect($matrix)->toHaveCount(1);
    expect(file_get_contents(resource_path('rbac.csv')))->toBe(file_get_contents($matrix[0]));
    expect(array_count_values(array_column(Catalog::operations(), 'type'))['Configurable'])->toBe(182);
});
