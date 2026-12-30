<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\EvidencePolicy;
use App\Identity\Models\Company;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class Scope
{
    /**
     * Permisos funcionales con alcance de empresa, independientes del vínculo laboral.
     *
     * @return Collection<int, \stdClass>
     */
    public static function companies(User $user, string $resource, string $action = 'view', ?string $operation = null): Collection
    {
        return self::companyQuery($user, $resource, $action, $operation)->orderBy('name')->get(['id', 'name', 'country']);
    }

    public static function hasCompanies(User $user, string $resource, string $action = 'view', ?string $operation = null): bool
    {
        return self::companyQuery($user, $resource, $action, $operation)->exists();
    }

    private static function companyQuery(User $user, string $resource, string $action, ?string $operation = null): Builder
    {
        $query = Company::query()->toBase();
        if (! $user->enabled() || AuditReaderPolicy::active($user->id)) {
            return $query->whereRaw('false');
        }
        if ($user->hasRole('oficial')) {
            return $query;
        }

        $grants = AccessPolicy::grants($user, $action, $resource, $operation)
            ->whereNull('resource_id')
            ->pluck('company_id');

        // Una concesión sin empresa abarca todas las sociedades.
        return $grants->containsStrict(null) ? $query : $query->whereIn('id', $grants);
    }

    /** Aplica el permiso antes del límite y del recuento. Las columnas proceden de la consulta del módulo. */
    public static function restrict(
        Builder $query,
        User $actor,
        string $resource,
        ?string $record,
        string $company,
    ): Builder {
        if (! $actor->enabled()) {
            return $query->whereRaw('false');
        }
        if ($actor->allows('view', $resource)) {
            // Rol de oficial, concesión global o suplencia que incluye este recurso.
            return $query;
        }
        $grants = fn (string $action) => AccessPolicy::grants($actor, $action, $resource)
            ->where(fn ($scope) => $scope->whereNull('resource_id')
                ->when($record, fn ($grant) => $grant->orWhereColumn('resource_id', $record)))
            ->where(fn ($scope) => $scope->whereNull('company_id')->orWhereColumn('company_id', $company))
            ->selectRaw('1');

        return $query->where(function ($scope) use ($grants, $resource, $actor, $record) {
            $scope->whereExists($grants('view'));
            if ($resource === 'control') {
                $scope->orWhereExists($grants('update'));
            }
            if ($resource === 'evidence' && $record !== null) {
                $scope->orWhereIn($record, EvidencePolicy::ownedBy($actor)->select('r.id'));
            }
        });
    }

    /** @return Collection<int, \stdClass> */
    public static function actors(): Collection
    {
        return DB::table('users')
            ->where('active', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
