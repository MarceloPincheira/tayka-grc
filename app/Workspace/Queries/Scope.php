<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\EvidencePolicy;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class Scope
{
    /** Permisos funcionales con alcance de empresa, independientes del vínculo laboral. */
    public static function companies(User $user, string $resource, string $action = 'view'): Collection
    {
        return self::companyQuery($user, $resource, $action)->orderBy('name')->get(['id', 'name', 'country']);
    }

    public static function hasCompanies(User $user, string $resource): bool
    {
        return self::companyQuery($user, $resource, 'view')->exists();
    }

    private static function companyQuery(User $user, string $resource, string $action): Builder
    {
        $query = DB::table('companies');
        if (! $user->enabled()) {
            return $query->whereRaw('false');
        }
        if (! $user->hasRole('oficial')) {
            $grants = DB::table('privilege_requests')->where('user_id', $user->id)
                ->where('resource', $resource)->whereNull('resource_id')->where('status', 'granted')
                ->whereIn('action', [$action, 'manage'])->where('starts_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->pluck('company_id');
            if (! $grants->containsStrict(null)) {
                $query->whereIn('id', $grants);
            }
        }

        return $query;
    }

    /** Aplica el permiso antes del límite y del recuento. Las columnas proceden de la consulta del módulo. */
    public static function restrict(Builder $query, User $actor, string $resource, ?string $record, string $company): Builder
    {
        if (! $actor->enabled()) {
            return $query->whereRaw('false');
        }
        if ($actor->allows('view', $resource)) {
            // Rol de oficial, concesión global o suplencia que incluye este recurso.
            return $query;
        }
        $grants = fn (string $action) => AccessPolicy::grants($actor, $action, $resource)
            ->where(fn ($q) => $q->whereNull('resource_id')->when($record, fn ($g) => $g->orWhereColumn('resource_id', $record)))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhereColumn('company_id', $company));

        return $query->where(fn ($q) => $q->whereExists($grants('view')->selectRaw('1'))
            ->when($resource === 'control', fn ($g) => $g->orWhereExists($grants('update')->selectRaw('1')))
            ->when($resource === 'evidence' && $record !== null,
                fn ($g) => $g->orWhereIn($record, EvidencePolicy::ownedBy($actor)->select('r.id'))));
    }

    public static function actors(): Collection
    {
        return DB::table('users')->where('active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderBy('name')->get(['id', 'name']);
    }
}
