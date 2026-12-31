<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Workspace\Models\SupplierService;
use App\Workspace\Policies\InventoryPolicy;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type InventoryRows array<string, Collection<int, \stdClass>>
 * @phpstan-type InventoryNodes array<string, array{name: string, company_id: int|null, owner_position_id?: int|null, custodian_position_id?: int|null}>
 */
final class InventoryQuery
{
    public const ENTITIES = ['assets', 'services', 'processes', 'suppliers', 'clients', 'contracts', 'integrations'];

    public static function visible(User $user, string $table): Builder
    {
        abort_unless(in_array($table, AccessPolicy::INVENTORY_TYPES, true), 404);
        $query = DB::table($table);
        if ($user->enabled() && $user->hasRole('oficial')) {
            return $query;
        }
        $grants = AccessPolicy::inventoryGrants($user, 'view', $table)
            ->where(fn ($q) => $q->whereNull('resource_id')->orWhereColumn('resource_id', "$table.id"))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhereColumn('company_id', "$table.company_id"));

        return $query->whereExists($grants->selectRaw('1'));
    }

    /** @param Collection<int, int>|null $ids */
    public static function suppliers(User $user, ?Collection $ids = null): Builder
    {
        $query = DB::table('suppliers');
        if ($user->allows('view', 'inventory', null, null, 'suppliers.view')) {
            return $query;
        }
        $contracts = self::visible($user, 'contracts')->select('supplier_id');
        $services = SupplierService::visible($user)->select('supplier_id');
        if ($ids !== null) {
            $contracts->whereIn('company_id', $ids);
            $services->whereIn('company_id', $ids);
        }

        return $query->where(fn ($q) => $q->whereIn('id', $contracts)->orWhereIn('id', $services));
    }

    /**
     * @param  Collection<int, int>|null  $ids
     * @return InventoryRows
     */
    public static function rows(User $user, ?Collection $ids = null, bool $clientProfiles = false): array
    {
        $rows = [];
        foreach (AccessPolicy::INVENTORY_TYPES as $table) {
            $fields = match ($table) {
                'assets' => ['name', 'owner_position_id', 'custodian_position_id', 'kind', 'sensitivity', 'criticality'],
                'contracts' => ['supplier_id', 'owner_position_id', 'service', 'service_id', 'criticality', 'starts_on', 'ends_on', 'evaluation', 'document_version_id'],
                'integrations' => ['client_id', 'service_id', 'api', 'environment', 'permissions', 'operations', 'data'],
                'services' => ['name', 'owner_position_id'],
                'processes' => ['name', 'owner_position_id', 'custodian_position_id'],
            };
            $rows[$table] = self::visible($user, $table)->when($ids !== null, fn ($q) => $q->whereIn('company_id', $ids))
                ->orderByDesc('id')->get(['id', 'company_id', ...$fields]);
        }
        $rows['suppliers'] = self::suppliers($user, $ids)->orderByRaw('coalesce(trade_name, legal_name, name), id')
            ->get(['id', 'name', 'legal_name', 'trade_name', 'owner_position_id', 'custodian_position_id', 'revision']);
        $clientFields = ['id', 'name'];
        if ($clientProfiles && $user->allows('manage', 'inventory', null, null, 'clients.update')) {
            $clientFields = [...$clientFields, ...InventoryPolicy::CLIENT_PROFILE_FIELDS];
        }
        $rows['clients'] = DB::table('clients')->when(! $user->allows('view', 'inventory', null, null, 'clients.view'), fn ($q) => $q->whereIn('id', $rows['integrations']->pluck('client_id')))
            ->orderBy('name')->orderBy('id')->get($clientFields);
        $services = $rows['services']->keyBy('id');
        foreach (['integrations', 'contracts'] as $type) {
            foreach ($rows[$type] as $item) {
                if (! $services->has($item->service_id)) {
                    $item->service_id = null;
                }
            }
        }

        return $rows;
    }

    /**
     * Oculta cada referencia que ya no se puede descargar, sin eliminar su vínculo histórico.
     *
     * @param  Collection<int, \stdClass>  $contracts
     * @param  Collection<int, int>  $manageable
     * @return Collection<int, covariant array{id: int, company_id: int, name: string, previewable: bool}>
     */
    public static function contractVersions(User $user, Collection $contracts, Collection $manageable): Collection
    {
        $extra = DB::table('contract_evidence')->whereIn('contract_id', $contracts->pluck('id'))
            ->orderBy('id')->get(['contract_id', 'version_id']);
        $linked = $contracts->pluck('document_version_id')->merge($extra->pluck('version_id'))->filter()->unique();
        $additional = $extra->groupBy('contract_id');
        $permitted = InventoryPolicy::versions()->where(fn ($q) => $q->whereIn('v.company_id', $manageable)
            ->orWhereIn('v.id', $linked))->get()->filter(fn ($v) => DocumentPolicy::download($user, $v))
            ->map(fn ($v) => ['id' => $v->id, 'company_id' => $v->company_id, 'name' => $v->title.' · v'.$v->number,
                'previewable' => DocumentPolicy::previewable($v)])->keyBy('id');
        $visible = $permitted->whereIn('company_id', $manageable);
        foreach ($contracts as $contract) {
            $ids = $additional->get($contract->id, collect())->pluck('version_id')->prepend($contract->document_version_id)->filter();
            $authorized = $permitted->only($ids->all())->where('company_id', $contract->company_id);
            if (! $authorized->has($contract->document_version_id)) {
                $contract->document_version_id = null;
            }
            $contract->evidence_ids = $authorized->keys()->values()->all();
            foreach ($authorized as $id => $version) {
                $visible->put($id, $version);
            }
        }

        return $visible->values();
    }

    /**
     * @param  InventoryRows  $rows
     * @return InventoryNodes
     */
    public static function nodes(array $rows): array
    {
        $all = [];
        foreach (self::ENTITIES as $table) {
            foreach ($rows[$table] as $row) {
                $all[$table.':'.$row->id] = [
                    'name' => $row->trade_name ?? $row->legal_name ?? $row->name ?? $row->service ?? $row->api,
                    'company_id' => $row->company_id ?? null,
                    ...Arr::only((array) $row, ['owner_position_id', 'custodian_position_id']),
                ];
            }
        }

        return $all;
    }

    /**
     * @param  InventoryRows  $rows
     * @param  InventoryNodes  $nodes
     * @return Collection<int, \stdClass>
     */
    public static function edges(array $rows, array $nodes): Collection
    {
        $visible = DB::table('dependencies')->get(['id', 'source', 'target', 'reason'])->filter(fn ($edge) => isset($nodes[$edge->source],$nodes[$edge->target]))->values();
        foreach ($rows['contracts'] as $contract) {
            $today = today()->toDateString();
            $status = $contract->starts_on > $today ? 'programado' : ($contract->ends_on && $contract->ends_on < $today ? 'finalizado' : 'vigente');
            $visible->push((object) ['source' => 'suppliers:'.$contract->supplier_id, 'target' => 'contracts:'.$contract->id, 'reason' => "Contrato $status de ".$contract->service]);
            if ($contract->service_id) {
                $visible->push((object) ['source' => 'contracts:'.$contract->id, 'target' => 'services:'.$contract->service_id, 'reason' => "Servicio del contrato $status"]);
            }
        }
        foreach ($rows['integrations'] as $api) {
            $visible->push((object) ['source' => 'clients:'.$api->client_id, 'target' => 'integrations:'.$api->id, 'reason' => 'Cliente de '.$api->api]);
            $visible->push((object) ['source' => 'integrations:'.$api->id, 'target' => 'services:'.$api->service_id, 'reason' => 'Servicio expuesto en '.$api->environment]);
        }

        return $visible->filter(fn ($edge) => isset($nodes[$edge->source],$nodes[$edge->target]))->values();
    }

    /**
     * Solo los registros editables llevan la revisión que vuelve a comprobarse al guardar.
     *
     * @param  InventoryRows  $rows
     * @param  Collection<int, \stdClass>  $edges
     * @param  InventoryNodes  $nodes
     * @param  Collection<int, int>  $manageable
     * @param  array<string, Collection<int,int>>  $rights
     */
    public static function prepareEditing(array $rows, Collection $edges, array $nodes, Collection $manageable, bool $global, array $rights = []): void
    {
        $access = $manageable->flip();
        $today = today()->toDateString();
        foreach ($rows as $type => $records) {
            if (! isset(InventoryPolicy::CORRECTIONS[$type])) {
                continue;
            }
            foreach ($records as $record) {
                $companies = $rights[$type.'.update'] ?? collect();
                if ($type === 'clients' ? ! $global && $companies->isEmpty() : ! $access->has($record->company_id) && ! $companies->contains($record->company_id)) {
                    continue;
                }
                if ($type === 'contracts' && $record->ends_on && $record->ends_on < $today) {
                    continue;
                }
                $record->edit_version = InventoryPolicy::revision($type, $record);
            }
        }
        $canManage = static fn ($company) => $company === null ? $global : ($access->has($company) || ($rights['inventory.link'] ?? collect())->contains($company));
        foreach ($edges as $edge) {
            if (isset($edge->id) && $canManage($nodes[$edge->source]['company_id']) && $canManage($nodes[$edge->target]['company_id'])) {
                $edge->edit_version = InventoryPolicy::revision('dependencias', $edge);
            } else {
                unset($edge->id);
            }
        }
    }

    /**
     * Conserva el camino más corto, incluso en dependencias circulares.
     *
     * @param  Collection<int, \stdClass>  $edges
     * @param  InventoryNodes  $nodes
     * @return list<array{key: string, name: string, path: list<string>}>
     */
    public static function trace(string $origin, Collection $edges, array $nodes): array
    {
        abort_unless(isset($nodes[$origin]), 404);
        $adjacent = [];
        foreach ($edges as $edge) {
            $adjacent[$edge->source][$edge->target] = $edge->reason;
            $adjacent[$edge->target][$edge->source] = $edge->reason;
        }
        $paths = [$origin => []];
        $pending = [$origin];
        $result = [];
        for ($cursor = 0; $cursor < count($pending); $cursor++) {
            $key = $pending[$cursor];
            foreach ($adjacent[$key] ?? [] as $next => $reason) {
                if (isset($paths[$next])) {
                    continue;
                }
                $paths[$next] = [...$paths[$key], $nodes[$key]['name'].' · '.$reason];
                $result[] = ['key' => $next, 'name' => $nodes[$next]['name'], 'path' => $paths[$next]];
                $pending[] = $next;
            }
        }

        return $result;
    }
}
