<?php

namespace App\Http\Middleware;

use App\Workspace\Queries\NavigationQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private NavigationQuery $navigation) {}

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        if ($request->is('diseno', 'login', 'two-factor-challenge', 'mfa')) {
            return parent::share($request);
        }

        return [
            ...parent::share($request),
            'auth' => fn () => $this->authenticatedContext($request),
            'success' => fn () => $request->session()->get('success'),
        ];
    }

    /** @return array<string, mixed>|null */
    private function authenticatedContext(Request $request): ?array
    {
        $actor = $request->user();
        if (! $actor || ! $actor->enabled() || ! $actor->two_factor_confirmed_at) {
            return null;
        }

        return [
            ...$this->navigation->forUser($actor),
            'themeContext' => $request->session()->remember('identity.theme_context', fn () => Str::random(32)),
        ];
    }
}
