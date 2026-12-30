<?php

namespace App\Extension\Queries;

use App\Extension\Data\ExtensionFiltersData;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Queries\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class ExtensionPage
{
    /**
     * @template T of Model
     *
     * @param  Builder<T>  $visible
     * @param  list<string>  $options
     * @return array<string,mixed>
     */
    public static function listing(User $actor, ExtensionFiltersData $filters, string $resource, string $path, Builder $visible, array $options, ?Model $record): array
    {
        abort_unless(in_array($path, app(ExtensionNavigation::class)->paths($actor), true), 403);
        $table = $visible->getModel()->getTable();
        $rows = (clone $visible)->join('companies as c', 'c.id', "$table.company_id")->join('positions as p', 'p.id', "$table.owner_position_id")
            ->orderByDesc("$table.id")->simplePaginate(25, ["$table.id", "$table.company_id", "$table.name", "$table.version", 'c.name as company', 'p.name as owner',
                ...match ($resource) {
                    'changes' => ['status'],'training' => ['starts_on', 'due_on'],default => []
                }], 'page', $filters->page ?? 1);
        $companies = Scope::companies($actor, $resource, 'manage');
        $ids = $companies->pluck('id');
        $manage = $record && $actor->allows('manage', $resource, $record->getKey(), $record->getAttribute('company_id'));
        if ($manage) {
            $ids->push($record->getAttribute('company_id'));
        }
        $sources = [];
        foreach ($ids->unique() as $company) {
            $refs = new References($actor, $company);
            foreach ($options as $key) {
                if ($key === 'people' && ! $actor->allows('manage', 'changes', null, $company)) {
                    continue;
                }
                $sources[$company][$key] = $refs->options($key)->values();
            }
        }
        if ($record) {
            Audit::record("$resource.consulted", $resource, $record->getKey());
        }

        return [
            'companies' => $companies, 'positions' => $ids->isNotEmpty() ? Position::options() : [],
            'sources' => $sources, 'records' => $rows->items(), 'page' => $rows->currentPage(),
            'more' => $rows->hasMorePages(), 'manage' => $manage,
        ];
    }

    /** @return array<string,mixed> */
    public static function summary(Model $record): array
    {
        return $record->only(['id', 'name', 'company_id', 'version', 'owner_position_id']) + [
            'company' => DB::table('companies')->where('id', $record->getAttribute('company_id'))->value('name'),
            'owner' => DB::table('positions')->where('id', $record->getAttribute('owner_position_id'))->value('name'),
        ];
    }
}
