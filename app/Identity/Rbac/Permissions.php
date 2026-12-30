<?php

namespace App\Identity\Rbac;

use App\Identity\Models\PrivilegeRequest;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class Permissions
{
    public static function allows(User $actor, string $code, ?int $id = null, ?int $company = null): bool
    {
        if (! $actor->enabled() || ! isset(Catalog::operations()[$code]) || AuditReaderPolicy::active($actor->id)) {
            return false;
        }
        if ($actor->hasRole('oficial')) {
            return in_array($code, Catalog::profiles()['P01']['permissions'], true);
        }

        $query = PrivilegeRequest::query()->activeFor([$actor->id])->toBase();
        self::matching($query, [$actor->id], $code);

        return self::at($query, $id, $company)->exists();
    }

    private static function at(Builder $query, ?int $id, ?int $company): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $company))
            ->where(fn ($q) => $q->whereNull('resource_id')->orWhere('resource_id', $id));
    }

    public static function covers(User $actor, string $code, ?int $id, ?int $company, string $starts, ?string $ends): bool
    {
        if (! $actor->enabled() || (Catalog::operations()[$code]['type'] ?? null) !== 'Configurable') {
            return false;
        }
        $query = DB::table('privilege_requests')->where('user_id', $actor->id)->where('status', 'granted')->where('starts_at', '<=', $starts);
        foreach (['ends_at', 'replaced_at'] as $column) {
            $query->where(fn ($q) => $q->whereNull($column)->when($ends, fn ($q) => $q->orWhere($column, '>=', $ends)));
        }
        self::source($query, $code);
        if (! self::at($query, $id, $company)->exists()) {
            return false;
        }
        foreach (Catalog::operations()[$code]['requires'] as $dependency) {
            if (! self::covers($actor, $dependency, $id, $company, $starts, $ends)) {
                return false;
            }
        }

        return true;
    }

    private static function source(Builder $query, string $code): void
    {
        $query->where('action', 'grant')
            ->whereIn('scope_kind', str_split(Catalog::operations()[$code]['scopes']))
            ->where(fn ($q) => $q->whereNull('scope_type')->orWhere('scope_type', Catalog::root($code)))
            ->where(fn ($q) => $q->where('permission_code', $code)->orWhereIn('profile_version_id',
                DB::table('permission_profile_items as i')->join('permission_profile_versions as v', 'v.id', 'i.profile_version_id')
                    ->whereNotNull('v.published_at')->where('i.code', $code)->select('v.id')));
    }

    /**
     * La versión publicada ya contiene todos sus requisitos. Una asignación
     * directa depende de otras fuentes activas del mismo titular y alcance.
     *
     * @param  list<int>  $ids
     */
    public static function matching(Builder $query, array $ids, string $code): void
    {
        if ((Catalog::operations()[$code]['type'] ?? null) !== 'Configurable') {
            $query->whereRaw('false');

            return;
        }
        self::source($query, $code);
        $pending = Catalog::operations()[$code]['requires'];
        $seen = [];
        while ($pending) {
            $dependency = array_pop($pending);
            if (isset($seen[$dependency])) {
                continue;
            }
            $seen[$dependency] = true;
            array_push($pending, ...Catalog::operations()[$dependency]['requires']);
            $source = PrivilegeRequest::query()->activeFor($ids)->toBase();
            self::source($source, $dependency);
            $matches = DB::query()->fromSub($source, 'dep')->whereColumn('dep.user_id', 'privilege_requests.user_id')
                ->where(fn ($q) => $q->whereNull('dep.company_id')->orWhereColumn('dep.company_id', 'privilege_requests.company_id'))
                ->where(fn ($q) => $q->whereNull('dep.resource_id')->orWhereColumn('dep.resource_id', 'privilege_requests.resource_id'));
            $query->where(fn ($q) => $q->whereNotNull('profile_version_id')->orWhereExists($matches));
        }
    }

    /** Solo para descubrir destinos de navegación. Cada destino verifica el objeto de nuevo.
     * @return list<string>
     */
    public static function operationsFor(User $actor): array
    {
        if (! $actor->enabled() || AuditReaderPolicy::active($actor->id)) {
            return [];
        }
        if ($actor->hasRole('oficial')) {
            return Catalog::profiles()['P01']['permissions'];
        }
        $grants = PrivilegeRequest::query()->activeFor([$actor->id])->where('action', 'grant')->toBase();
        $rows = DB::query()->fromSub($grants, 'g')->leftJoin('permission_profile_items as i', 'g.profile_version_id', 'i.profile_version_id')
            ->selectRaw('coalesce(g.permission_code,i.code) as code, g.resource_id,g.company_id,g.permission_code')->get();
        $codes = [];
        foreach ($rows as $row) {
            if (($row->code && ! $row->permission_code) || ($row->permission_code && self::allows($actor, $row->code, $row->resource_id, $row->company_id))) {
                $codes[$row->code] = true;
            }
        }

        return array_keys($codes);
    }
}
