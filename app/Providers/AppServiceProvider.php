<?php

namespace App\Providers;

use App\Support\Services\SystemEvents;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SystemEvents::class);
    }

    public function boot(): void
    {
        Event::listen(Login::class, fn (Login $event) => app(SystemEvents::class)->session('session.login', $event->user));
        Event::listen(Logout::class, fn (Logout $event) => app(SystemEvents::class)->session('session.logout', $event->user));
        Event::listen([Failed::class, TwoFactorAuthenticationFailed::class], fn () => app(SystemEvents::class)->session('session.failed', null));
        Event::listen([CommandStarting::class, CommandFinished::class, ScheduledTaskStarting::class,
            ScheduledTaskFinished::class, ScheduledTaskFailed::class], fn ($event) => app(SystemEvents::class)->scheduled($event));
        Event::listen(JobProcessing::class, fn () => app(SystemEvents::class)->begin('queue'));
        Event::listen(JobAttempted::class, fn (JobAttempted $event) => app(SystemEvents::class)->job($event));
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
