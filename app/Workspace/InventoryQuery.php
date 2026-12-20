<?php

namespace App\Workspace;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class InventoryQuery
{
    public const ENTITIES = ['assets', 'services', 'processes', 'suppliers', 'clients', 'contracts', 'integrations'];

    public static function rows(User $user, Collection $ids): array
    {
        $rows = [];
        foreach (['assets', 'services', 'processes', 'contracts', 'integrations'] as $table) {
            $rows[$table] = DB::table($table)->whereIn('company_id', $ids)->orderByDesc('id')->get();
        }
        foreach (['suppliers' => ['contracts', 'supplier_id'], 'clients' => ['integrations', 'client_id']] as $table => [$via,$ref]) {
            $rows[$table] = DB::table($table)->when(! $user->allows('view', 'inventory'), fn ($q) => $q->whereIn('id', $rows[$via]->pluck($ref)))->orderBy('name')->get();
        }

        return $rows;
    }

    public static function nodes(array $rows): array
    {
        $all = [];
        foreach (self::ENTITIES as $table) {
            foreach ($rows[$table] as $row) {
                $all[$table.':'.$row->id] = ['name' => $row->name ?? $row->service ?? $row->api, 'company_id' => $row->company_id ?? null];
            }
        }

        return $all;
    }

    public static function edges(array $rows, array $nodes): Collection
    {
        $visible = DB::table('dependencies')->get()->filter(fn ($edge) => isset($nodes[$edge->source],$nodes[$edge->target]))->values();
        foreach ($rows['contracts'] as $contract) {
            $visible->push((object) ['source' => 'suppliers:'.$contract->supplier_id, 'target' => 'contracts:'.$contract->id, 'reason' => 'Contrato de '.$contract->service]);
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
