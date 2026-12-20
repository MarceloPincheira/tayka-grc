<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        if ($request->is('diseno', 'login', 'two-factor-challenge', 'mfa')) {
            return parent::share($request);
        }

        return [...parent::share($request),
            'auth' => function () use ($request) {
                $u = $request->user();
                if (! $u || ! $u->active || ! $u->two_factor_confirmed_at) {
                    return null;
                }
                $nav = ['/', '/bandeja', '/evidencias', '/auditorias', '/accesos'];
                if ($u->hasAnyRole(['tecnico', 'oficial', 'arranque'])) {
                    $nav[] = '/organizacion';
                }
                if ($u->hasAnyRole(['comite', 'oficial'])) {
                    $nav[] = '/comite';
                }
                $grants = DB::table('privilege_requests')->where('user_id', $u->id)->where('status', 'granted')
                    ->whereIn('action', ['view', 'manage'])->where('starts_at', '<=', now())
                    ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->pluck('resource')->all();
                foreach (['inventory' => '/inventario', 'control' => '/controles', 'risks' => '/riesgos', 'actions' => '/acciones', 'incidents' => '/incidentes', 'diligence' => '/terceros', 'communication' => '/comunicaciones', 'exchange' => '/intercambio', 'audit_events' => '/bitacora'] as $resource => $url) {
                    if ($u->allows('view', $resource) || in_array($resource, $grants, true)) {
                        $nav[] = $url;
                    }
                }

                return ['nav' => $nav, 'id' => $u->id, 'name' => $u->name, 'roles' => $u->getRoleNames(), 'unread' => DB::table('inbox_messages')->where('user_id', $u->id)->whereNull('read_at')->count()];
            },
            'success' => fn () => $request->session()->get('success')];
    }
}
