<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        config(['inertia.pages.paths' => [resource_path('js/Pages')], 'inertia.ssr.enabled' => false]);
        DB::prohibitDestructiveCommands($this->app->isProduction());
        if ($this->app->isProduction()) {
            $endpoint = config('filesystems.disks.private.endpoint');
            if ($endpoint && parse_url($endpoint, PHP_URL_SCHEME) !== 'https') {
                throw new \RuntimeException('El almacenamiento privado requiere HTTPS.');
            }
            URL::forceScheme('https');
            config(['session.secure' => true, 'app.debug' => false]);
        }
        Horizon::auth(fn (Request $request) => $request->user()?->enabled() && $request->session()->get('identity.version', 0) === $request->user()->session_version && $request->user()->hasRole('tecnico') && $request->user()->two_factor_confirmed_at !== null);
    }
}
