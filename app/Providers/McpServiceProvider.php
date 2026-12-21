<?php

namespace App\Providers;

use App\Mcp\Console\Commands\RegisterClient;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

final class McpServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Passport::ignoreRoutes();
    }

    public function boot(): void
    {
        $this->commands([RegisterClient::class]);
        if ($path = config('connector.keys_path')) {
            Passport::loadKeysFrom($path);
        }
        Passport::tokensCan(['mcp:use' => 'Consultar información autorizada en Tayka GRC']);
        Passport::defaultScopes(['mcp:use']);
        Passport::tokensExpireIn(now()->addMinutes(15));
        Passport::refreshTokensExpireIn(now()->addDays(14));
    }
}
