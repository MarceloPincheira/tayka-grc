<?php

namespace App\Identity\Policies;

use App\Identity\Models\Position;
use App\Identity\Models\PrivilegeRequest;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use App\Risk\Policies\RiskPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Facades\DB;

final class AccessPolicy
{
    public const ROLES = ['oficial', 'tecnico', 'comite'];

    public const RESOURCES = ['inventory', 'dashboard', 'diligence', 'exchange', 'communication', 'audit_events', 'control', 'document', 'evidence', 'risks', 'actions', 'incidents', 'audits', 'continuity', 'training', 'changes', 'privacy', 'privacy_cases'];

    public const ACTIONS = ['view', 'manage', 'update', 'approve', 'create', 'upload', 'extend'];

    public const INVENTORY_TYPES = ['assets', 'services', 'processes', 'contracts', 'integrations'];

    public const COMPANY_ONLY = ['dashboard', 'communication', 'exchange', 'audit_events'];

    /** @return list<string> */
    public static function actionsFor(string $resource): array
    {
        return match ($resource) {
            'audit_events' => ['view'],
            'control', 'diligence' => ['view', 'manage', 'update'],
            'document', 'changes' => ['view', 'manage', 'approve'],
            'evidence' => ['view', 'manage', 'approve', 'create', 'upload', 'extend'],
            default => ['view', 'manage'],
        };
    }

    public function administer(User $user): bool
    {
        return $user->enabled() && ! AuditReaderPolicy::active($user->id) && $user->hasAnyRole(['oficial', 'tecnico', 'arranque']);
    }

    public function isOrganizationOfficer(User $user): bool
    {
        return $user->enabled() && ! AuditReaderPolicy::active($user->id) && $user->hasRole('oficial');
    }

    public function manageGroupLogo(User $user): bool
    {
        return $user->enabled() && ! AuditReaderPolicy::active($user->id) && $user->hasRole('oficial');
    }

    public function canReset(User $actor, User $target): bool
    {
        return $this->resettableUsers($actor)->whereKey($target->id)->exists();
    }

    /** @return Builder<User> */
    public function resettableUsers(User $actor): Builder
    {
        $users = User::query()->whereKeyNot($actor->id)->where('active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'arranque'));
        if (! $this->administer($actor)) {
            return $users->whereRaw('false');
        }
        if ($actor->hasAnyRole(['oficial', 'arranque'])) {
            return $users;
        }

        // Incluye concesiones en trámite o futuras y accesos directos sin rol.
        return $users->doesntHave('roles')->doesntHave('permissions')
            ->whereNotExists(DB::table('privilege_requests')->whereColumn('user_id', 'users.id')
                ->whereIn('status', ['pending', 'committee', 'verification', 'granted'])
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now())))
            ->whereNotExists(DB::table('substitutions')->whereColumn('delegate_id', 'users.id')
                ->whereNull('revoked_at')->where('ends_at', '>', now()))
            ->whereNotExists(DB::table('audit_readers')->join('audits', 'audit_id', '=', 'audits.id')
                ->whereNull('audits.closed_at')
                ->whereColumn('user_id', 'users.id')->whereNull('revoked_at')->where('ends_on', '>=', today()))
            ->whereNotExists(DB::table('document_readers')->whereColumn('user_id', 'users.id')->whereNull('revoked_at'))
            ->where(fn ($q) => $q->whereNull('users.person_id')->orWhereNotIn('users.person_id', Position::evidenceAssignments()))
            ->whereNotExists(DB::table('evidence_requests')->whereColumn('owner_id', 'users.id'))
            ->whereNotExists(DB::table('evidence_schedules')->whereColumn('owner_id', 'users.id')->whereNotNull('next_start'));
    }

    /** Restringe una subconsulta correlacionada. Las columnas provienen del módulo, nunca de la petición. */
    public static function scopedGrants(User $actor, string $action, string $resource, string $id, string $company, ?string $operation = null): Query
    {
        return self::grants($actor, $action, $resource, $operation)
            ->where(fn ($q) => $q->whereNull('resource_id')->orWhereColumn('resource_id', $id))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhereColumn('company_id', $company));
    }

    public static function grants(User $user, string $action, string $resource, ?string $operation = null): Query
    {
        return self::grantsForUsers([$user->id], $action, $resource, $operation)
            ->when(! $user->enabled() || AuditReaderPolicy::active($user->id), fn ($q) => $q->whereRaw('false'));
    }

    /** @param list<int> $ids */
    public static function grantsForUsers(array $ids, string $action, string $resource, ?string $operation = null): Query
    {
        $query = PrivilegeRequest::query()->activeFor($ids)->toBase();
        if (! self::known($action, $resource, $operation)) {
            return $query->whereRaw('false');
        }
        $code = $operation ?? "$resource.$action";

        return $query->where(function (Query $sources) use ($ids, $resource, $action, $code) {
            $sources->where(fn ($old) => $old->where('resource', $resource)->whereIn('action', [$action, 'manage']));
            if ($resource === 'inventory' && $code === 'inventory.view') {
                $sources->whereNull('resource_id')->whereNull('inventory_type');
            }
            if (isset(Catalog::operations()[$code])) {
                $sources->orWhere(fn (Query $new) => Permissions::matching($new, $ids, $code));
            }
        });
    }

    private static function known(string $action, string $resource, ?string $operation): bool
    {
        if (! in_array($resource, self::RESOURCES, true) || ! in_array($action, self::actionsFor($resource), true)) {
            return false;
        }
        if ($operation === null) {
            return true;
        }
        $families = match ($resource) {
            'control' => ['control', 'frameworks', 'legal', 'benchmarks'],
            'dashboard' => ['dashboard', 'indicators'],
            'inventory' => ['inventory', 'suppliers', 'clients', ...self::INVENTORY_TYPES],
            'audits' => ['audits', 'direction'],
            'exchange' => ['exchange', 'intake'],
            default => [$resource],
        };

        return (Catalog::operations()[$operation]['type'] ?? null) === 'Configurable'
            && in_array(explode('.', $operation)[0], $families, true);
    }

    /** Los permisos antiguos por número sin tipo requieren una nueva aprobación. */
    public static function inventoryGrants(User $user, string $action, string $type, ?string $operation = null): Query
    {
        $code = $operation ?? ($action === 'view' ? "$type.view" : null);

        return self::grants($user, $action, 'inventory', $code)->where(fn ($scope) => $scope
            ->whereIn('resource', ['profile', 'permission'])
            ->orWhere(fn ($all) => $all->whereNull('resource_id')->whereNull('inventory_type'))
            ->orWhere(fn ($one) => $one->where('action', 'view')->where('inventory_type', $type)
                ->whereNotNull('resource_id')->whereNotNull('company_id')));
    }

    public function allows(User $user, string $action, string $resource, ?int $id, ?int $companyId, ?string $operation = null): bool
    {
        if (! $user->enabled() || ! self::known($action, $resource, $operation) || AuditReaderPolicy::active($user->id)) {
            return false;
        }
        if ($user->hasRole('oficial')) {
            return $operation === null || in_array($operation, Catalog::profiles()['P01']['permissions'], true);
        }

        // Los consumidores históricos de un número individual consultan activos.
        // Para otros tipos de inventario se usa InventoryQuery::visible.
        $grants = $resource === 'inventory' && ($id !== null || $operation !== null)
            ? self::inventoryGrants($user, $action, 'assets', $operation)
            : self::grants($user, $action, $resource, $operation);
        if ($grants->where(fn ($q) => $q->whereNull('resource_id')->orWhere('resource_id', $id))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
            ->exists()) {
            return true;
        }

        return in_array($resource, ['risks', 'actions', 'incidents', 'audits', 'evidence'], true)
            && DB::table('substitutions')->where('delegate_id', $user->id)
                ->whereIn('holder_id', User::role('oficial')->select('id')->where('active', true)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())))
                ->whereNotNull('approved_at')->whereNull('revoked_at')
                ->where('starts_at', '<=', now())->where('ends_at', '>', now())
                ->whereJsonContains('permissions', $resource)->exists()
            && RiskPolicy::eligibleDelegate($user);
    }
}
