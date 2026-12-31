<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\GroupDeclaration;
use App\Models\User;

final class GroupDeclarationQuery
{
    /**
     * @return list<array{companies: list<array{id: int, name: string, country: string}>, current: bool, ...}>
     */
    public static function history(User $user): array
    {
        if (! $user->allows('manage', 'control', null, null, 'frameworks.view')) {
            return [];
        }
        $versions = GroupDeclaration::query()->with('companies')->orderByDesc('version')->get([
            'id', 'version', 'group_name', 'statement', 'created_at', 'requested_at', 'certificate_reference',
            'certifier', 'certified_on', 'valid_until',
        ]);
        // La última emisión sustituye a todas las anteriores, incluso cuando ya venció.
        $latest = $versions->first(fn ($version) => $version->certified_on !== null);
        $today = today()->toDateString();

        return $versions->map(fn (GroupDeclaration $version) => [
            ...$version->attributesToArray(),
            'companies' => $version->companies->map(fn ($company) => [
                'id' => $company->company_id, 'name' => $company->name, 'country' => $company->country,
            ])->all(),
            'current' => $version === $latest && $version->certified_on <= $today && $version->valid_until >= $today,
        ])->all();
    }
}
