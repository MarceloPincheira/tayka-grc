<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\ControlScope;
use App\Identity\Models\Company;
use App\Models\User;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Collection;

/** @phpstan-import-type VisibleCell from Coverage */
final class ControlAccessQuery
{
    /**
     * El permiso sobre un control individual permite localizar su alcance y su empresa.
     *
     * @param  Collection<int, VisibleCell>  $cells
     * @return Collection<int, ControlScope>
     */
    public static function scopes(User $actor, Collection $cells, bool $manage): Collection
    {
        $fields = [
            'id', 'company_id', 'service', 'period_from', 'period_until',
            'processes', 'stakeholders', 'needs', 'cis_group', 'cis_edition',
        ];
        if ($manage) {
            $fields[] = 'declaration_id';
        }

        $visibleIds = $cells->pluck('scope_id')->flip();

        return ControlScope::query()->latest('period_from')->get($fields)
            ->filter(fn (ControlScope $scope) => $manage
                || $visibleIds->has($scope->id)
                || $actor->allows('view', 'control', null, $scope->company_id))
            ->values();
    }

    /**
     * @param  Collection<int, ControlScope>  $scopes
     * @param  list<int>  $benchmarkCompanies
     * @return Collection<int, Company>
     */
    public static function companies(User $actor, Collection $scopes, bool $manage, array $benchmarkCompanies): Collection
    {
        $visibleIds = $scopes->pluck('company_id')->flip();
        $legalCompanies = Scope::companies($actor, 'control', 'view', 'legal.view')->pluck('id')->flip();
        $companies = Company::query()->orderBy('name')->get(['id', 'name', 'country'])
            ->filter(fn (Company $company) => $manage
                || $visibleIds->has($company->id)
                || $actor->allows('view', 'control', null, $company->id)
                || in_array($company->id, $benchmarkCompanies, true)
                || $legalCompanies->has($company->id))
            ->values();

        abort_unless($manage || $actor->allows('manage', 'control', null, null, 'benchmarks.view') || $companies->isNotEmpty() || $actor->allows('view', 'control'), 403);

        return $companies;
    }
}
