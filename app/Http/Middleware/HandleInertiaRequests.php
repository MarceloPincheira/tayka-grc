<?php

namespace App\Http\Middleware;

use App\Identity\AccessPolicy;
use App\Support\Inbox;
use App\Workspace\InventoryQuery;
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
                if (! $u || ! $u->enabled() || ! $u->two_factor_confirmed_at) {
                    return null;
                }
                $nav = ['/', '/bandeja', '/evidencias', '/accesos'];
                if ($u->hasAnyRole(['tecnico', 'oficial', 'arranque'])) {
                    $nav[] = '/organizacion';
                }
                if ($u->hasAnyRole(['comite', 'oficial'])) {
                    $nav[] = '/comite';
                }
                $grants = DB::table('privilege_requests')->where('user_id', $u->id)->where('status', 'granted')
                    ->where(fn ($q) => $q->whereIn('action', ['view', 'manage'])
                        ->orWhere(['resource' => 'control', 'action' => 'update']))
                    ->where('starts_at', '<=', now())
                    ->where(fn ($q) => $q->where('resource', '!=', 'audit_events')
                        ->orWhere(fn ($item) => $item->whereNull('company_id')->whereNull('resource_id')))
                    ->where(fn ($q) => $q->where('resource', '!=', 'inventory')
                        ->orWhere(fn ($item) => $item->whereNull('resource_id')->whereNull('inventory_type'))
                        ->orWhere(fn ($item) => $item->whereIn('inventory_type', AccessPolicy::INVENTORY_TYPES)->whereNotNull('resource_id')))
                    ->where(fn ($q) => $q->where('resource', '!=', 'audits')->orWhereNull('resource_id')
                        ->orWhereExists(DB::table('audits as a')->whereColumn('a.id', 'privilege_requests.resource_id')
                            ->where(fn ($s) => $s->whereNull('privilege_requests.company_id')->orWhereColumn('a.company_id', 'privilege_requests.company_id'))))
                    ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->distinct()->get(['resource', 'inventory_type'])
                    ->filter(fn ($grant) => $grant->resource !== 'inventory' || $grant->inventory_type === null
                        || InventoryQuery::visible($u, $grant->inventory_type)->exists())
                    ->pluck('resource')->all();
                $day = today()->toDateString();
                if ($u->allows('view', 'audits') || in_array('audits', $grants, true)
                    || DB::table('audit_readers as r')->join('audits as a', 'a.id', 'r.audit_id')
                        ->where('r.user_id', $u->id)->whereNull('r.revoked_at')
                        ->where('a.starts_on', '<=', $day)->where('a.ends_on', '>=', $day)->exists()) {
                    $nav[] = '/auditorias';
                }
                foreach (['inventory' => '/inventario', 'control' => '/controles', 'risks' => '/riesgos', 'actions' => '/acciones', 'incidents' => '/incidentes', 'diligence' => '/terceros', 'communication' => '/comunicaciones', 'exchange' => '/intercambio', 'audit_events' => '/bitacora'] as $resource => $url) {
                    if ($u->allows('view', $resource) || in_array($resource, $grants, true)) {
                        $nav[] = $url;
                    }
                }

                $version = DB::table('profile_photos')->where('user_id', $u->id)->value('version');

                return [
                    'nav' => $nav, 'id' => $u->id, 'name' => $u->name, 'roles' => $u->getRoleNames(),
                    'unread' => Inbox::visible($u, true)->count(),
                    'photo' => $version ? '/perfil/foto?v='.$version : null,
                ];
            },
            'success' => fn () => $request->session()->get('success')];
    }
}
