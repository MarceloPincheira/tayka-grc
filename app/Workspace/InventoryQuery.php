<?php

namespace App\Workspace;

use App\Identity\AccessPolicy;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

    public static function rows(User $user, ?Collection $ids = null): array
    {
        $rows = [];
        foreach (AccessPolicy::INVENTORY_TYPES as $table) {
            $fields = match ($table) {
                'assets' => ['name', 'owner_id', 'custodian_id', 'kind', 'sensitivity', 'criticality'],
                'contracts' => ['supplier_id', 'owner_id', 'service', 'service_id', 'criticality', 'starts_on', 'ends_on', 'evaluation', 'document_version_id'],
                'integrations' => ['client_id', 'service_id', 'api', 'environment', 'permissions', 'operations', 'data'],
                default => ['name', 'owner_id'],
            };
            $rows[$table] = self::visible($user, $table)->when($ids !== null, fn ($q) => $q->whereIn('company_id', $ids))
                ->orderByDesc('id')->get(['id', 'company_id', ...$fields]);
        }
        foreach (['suppliers' => ['contracts', 'supplier_id'], 'clients' => ['integrations', 'client_id']] as $table => [$via,$ref]) {
            $rows[$table] = DB::table($table)->when(! $user->allows('view', 'inventory'), fn ($q) => $q->whereIn('id', $rows[$via]->pluck($ref)))->orderBy('name')->get(['id', 'name']);
        }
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

    public static function nodes(array $rows): array
    {
        $all = [];
        foreach (self::ENTITIES as $table) {
            foreach ($rows[$table] as $row) {
                $all[$table.':'.$row->id] = ['name' => $row->name ?? $row->service ?? $row->api, 'company_id' => $row->company_id ?? null, 'owner_id' => $row->owner_id ?? null];
            }
        }

        return $all;
    }

    public static function edges(array $rows, array $nodes): Collection
    {
        $visible = DB::table('dependencies')->get(['source', 'target', 'reason'])->filter(fn ($edge) => isset($nodes[$edge->source],$nodes[$edge->target]))->values();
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

    /** Conserva el camino más corto, incluso en dependencias circulares. */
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
