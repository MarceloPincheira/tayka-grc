<?php

namespace App\Providers;

use App\Identity\Console\Commands\BootstrapCommand;
use App\Identity\Console\Commands\CheckRbacCommand;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Fortify;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        $this->commands([BootstrapCommand::class, CheckRbacCommand::class]);

        RateLimiter::for('identity-login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.strtolower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(40)->by('login:'.$request->ip()),
        ]);
        RateLimiter::for('identity-factor', fn (Request $request) => Limit::perMinute(5)
            ->by('mfa:'.($request->session()->get('login.id') ?? $request->user()->id ?? $request->ip())));

        Fortify::authenticateUsing(function (Request $request): ?User {
            // Fortify consulta las credenciales dos veces durante la inscripción inicial.
            if ($request->attributes->has('identity.candidate')) {
                return $request->attributes->get('identity.candidate');
            }
            $request->merge(['remember' => false]);
            // Solo se retoma el consentimiento local, nunca el retorno externo del cliente.
            $intended = $request->session()->get('url.intended');
            $consent = is_string($intended) && str_starts_with($intended, url('/oauth/authorize').'?')
                ? '/oauth/authorize?'.parse_url($intended, PHP_URL_QUERY)
                : null;
            $request->session()->forget(['login', 'identity', 'url.intended']);
            $user = User::where('email', $request->input('email'))->first();
            if (! $user || ! $user->enabled() || ! Hash::check($request->input('password'), $user->password)) {
                if ($consent) {
                    $request->session()->put('url.intended', url($consent));
                }
                Audit::record($user && ! $user->enabled() ? 'login.disabled' : 'login.failed', 'user', $user->id ?? 'unknown');

                return null;
            }
            $request->session()->put([
                'identity.version' => $user->session_version,
                'identity.deadline' => now()->addMinutes(5)->timestamp,
            ]);
            if (! $user->hasEnabledTwoFactorAuthentication()) {
                $request->session()->put('url.intended', '/mfa');
                $request->session()->put('identity.after_enrollment', $consent);
            } elseif ($consent) {
                $request->session()->put('url.intended', $consent);
            }
            $request->attributes->set('identity.candidate', $user);

            return $user;
        });
        Event::listen(Login::class, static function (Login $event) {
            Audit::record('login.accepted', 'user', $event->user->getAuthIdentifier());
        });
        Event::listen(RecoveryCodeReplaced::class, static function (RecoveryCodeReplaced $event) {
            Audit::record('mfa.recovered', 'user', $event->user->getAuthIdentifier());
        });
    }
}
