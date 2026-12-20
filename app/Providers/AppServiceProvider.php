<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        config(['inertia.pages.paths' => [resource_path('js/Pages')], 'inertia.ssr.enabled' => false]);
        DB::prohibitDestructiveCommands($this->app->isProduction());
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            config(['session.secure' => true, 'app.debug' => false]);
        }
        // Requiere autorización explícita antes de habilitar el panel operativo.
        Horizon::auth(static fn (): bool => false);
    }
}
