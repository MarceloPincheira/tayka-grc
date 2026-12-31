<?php

namespace App\Workspace\Queries;

use App\Extension\Queries\ExtensionNavigation;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\PrivilegeRequest;
use App\Identity\Models\ProfilePhoto;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use App\Support\Services\Inbox;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class NavigationQuery
{
    private const DESTINATIONS = [
        'inventory' => '/inventario',
        'control' => '/controles',
        'risks' => '/riesgos',
        'actions' => '/acciones',
        'incidents' => '/incidentes',
        'diligence' => '/terceros',
        'communication' => '/comunicaciones',
        'exchange' => '/intercambio',
        'audit_events' => '/bitacora',
    ];

    /** @return array<string, mixed> */
    public function forUser(User $actor): array
    {
        $reader = AuditReaderPolicy::active($actor->id);
        $group = $reader ? null : CorporateGroup::current();
        $grants = $reader ? collect() : $this->visibleGrants($actor);
        $codes = $reader ? [] : Permissions::operationsFor($actor);
        foreach ($codes as $code) {
            [$resource,$verb] = explode('.', $code);
            if (in_array($code, ['legal.view', 'frameworks.view', 'benchmarks.view'], true)) {
                $grants->push((object) ['resource' => 'control', 'inventory_type' => null]);
            }
            if ($resource === 'exchange') {
                $grants->push((object) ['resource' => 'exchange', 'inventory_type' => null]);
            }
            if ($verb !== 'view') {
                continue;
            }
            $inventory = in_array($resource, InventoryQuery::ENTITIES, true);
            $grants->push((object) ['resource' => $inventory ? 'inventory' : $resource, 'inventory_type' => $inventory ? $resource : null]);
        }
        $categories = $grants->where('resource', 'inventory')->pluck('inventory_type');
        $canViewAll = ! $reader && ($actor->allows('view', 'inventory') || $categories->containsStrict(null));
        $photo = ProfilePhoto::query()->whereKey($actor->id)->value('version');

        return [
            'nav' => $reader ? ['/auditorias', '/revision-direccion', '/accesos'] : $this->destinations($actor, $grants->pluck('resource')->all()),
            'corporateName' => $group['name'] ?? null,
            // Sólo el alta documental depende de una empresa de custodia común.
            'sgsiGroup' => isset($group['registration_company_id']) ? $group['name'] : null,
            'inventoryTypes' => $canViewAll ? AccessPolicy::INVENTORY_TYPES : $categories->unique()->values()->all(),
            'id' => $actor->id,
            'name' => $actor->name,
            'roles' => $actor->getRoleNames(),
            'unread' => $reader ? 0 : Inbox::visible($actor, true)->count(),
            'photo' => $photo ? '/perfil/foto?v='.$photo : null,
            'theme' => $actor->theme,
        ];
    }

    /**
     * @param  list<string>  $resources
     * @return list<string>
     */
    private function destinations(User $actor, array $resources): array
    {
        $links = ['/', '/mi-trabajo', '/bandeja', '/evidencias', '/accesos'];
        if ($actor->allows('manage', 'document')) {
            $links[] = '/evidencias?view=plantillas';
        }
        if (Scope::hasCompanies($actor, 'dashboard', 'view', 'indicators.view')) {
            $links[] = '/?view=indicadores';
        }
        if ($actor->hasAnyRole(['tecnico', 'oficial', 'arranque'])) {
            $links[] = '/organizacion';
        }
        if ($actor->hasAnyRole(['comite', 'oficial'])) {
            $links[] = '/comite';
        }
        if ($actor->allows('view', 'audits') || in_array('audits', $resources, true) || $this->readsAudit($actor)) {
            $links[] = '/auditorias';
        }
        foreach (self::DESTINATIONS as $resource => $url) {
            if ($actor->allows('view', $resource) || in_array($resource, $resources, true)) {
                $links[] = $url;
            }
        }

        $links[] = '/asistencia-local';
        if ($actor->allows('manage', 'exchange') || Scope::hasCompanies($actor, 'exchange', 'manage', 'intake.view')) {
            $links[] = '/incorporacion';
        }
        if ($actor->hasRole('oficial') || in_array('document', $resources, true) || AccessPolicy::grants($actor, 'approve', 'document')->exists()) {
            $links[] = '/evidencias?view=documentos';
        }
        if (in_array('/auditorias', $links, true) && ($actor->hasRole('oficial') || $this->readsAudit($actor) || AccessPolicy::grants($actor, 'view', 'audits', 'direction.view')->exists())) {
            $links[] = '/revision-direccion';
        }

        return [...$links, ...app(ExtensionNavigation::class)->paths($actor)];
    }

    /** @return Collection<int, stdClass> */
    private function visibleGrants(User $actor): Collection
    {
        return PrivilegeRequest::query()
            ->activeFor([$actor->id])
            ->toBase()
            ->where(fn ($grant) => $grant->whereIn('action', ['view', 'manage'])
                ->orWhere(['resource' => 'control', 'action' => 'update']))
            ->where(fn ($grant) => $grant->where('resource', '!=', 'audit_events')
                ->orWhere(fn ($scope) => $scope->whereNull('company_id')->whereNull('resource_id')))
            ->where($this->validInventoryGrant(...))
            ->where($this->validAuditGrant(...))
            ->distinct()
            ->get(['resource', 'inventory_type'])
            ->filter(fn ($grant) => $grant->resource !== 'inventory'
                || $grant->inventory_type === null
                || InventoryQuery::visible($actor, $grant->inventory_type)->exists());
    }

    private function validInventoryGrant(Builder $grant): void
    {
        $grant->where('resource', '!=', 'inventory')
            ->orWhere(fn ($all) => $all->whereNull('resource_id')->whereNull('inventory_type'))
            ->orWhere(fn ($item) => $item->whereIn('inventory_type', AccessPolicy::INVENTORY_TYPES)
                ->whereNotNull('resource_id'));
    }

    private function validAuditGrant(Builder $grant): void
    {
        $matchingAudit = DB::table('audits')
            ->whereColumn('audits.id', 'privilege_requests.resource_id')
            ->where(fn ($scope) => $scope->whereNull('privilege_requests.company_id')
                ->orWhereColumn('audits.company_id', 'privilege_requests.company_id'));

        $grant->where('resource', '!=', 'audits')
            ->orWhereNull('resource_id')
            ->orWhereExists($matchingAudit);
    }

    private function readsAudit(User $actor): bool
    {
        $today = today()->toDateString();

        return DB::table('audit_readers')
            ->join('audits', 'audits.id', 'audit_readers.audit_id')
            ->whereNull('audits.closed_at')
            ->where('audit_readers.user_id', $actor->id)
            ->whereNull('audit_readers.revoked_at')
            ->where('audits.starts_on', '<=', $today)
            ->where('audits.ends_on', '>=', $today)
            ->exists();
    }
}
