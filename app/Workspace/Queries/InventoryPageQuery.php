<?php

namespace App\Workspace\Queries;

use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Workspace\Models\Asset;
use App\Workspace\Models\AssetCoding;
use App\Workspace\Models\SupplierService;
use Illuminate\Support\Collection;

final class InventoryPageQuery
{
    public function __construct(private AccessPolicy $policy) {}

    /** @return array{origin: ?string, ...} */
    public function read(User $actor, mixed $impact): array
    {
        $rows = InventoryQuery::rows($actor, clientProfiles: true);
        $nodes = InventoryQuery::nodes($rows);
        $allowed = Scope::companies($actor, 'inventory')->pluck('id');
        $capabilities = [];
        $codes = $actor->hasRole('oficial') ? [] : Permissions::operationsFor($actor);
        $extra = collect();
        foreach ($codes as $code) {
            [$type,$verb] = explode('.', $code);
            if (in_array($type, [...InventoryQuery::ENTITIES, 'inventory'], true)) {
                $capabilities[$code] = Scope::companies($actor, 'inventory', $verb === 'view' ? 'view' : 'manage', $code)->pluck('id');
                $extra = $extra->merge($capabilities[$code]);
            }
        }
        $companyIds = $allowed->merge($extra)->merge(array_column($nodes, 'company_id'))->filter()->unique();
        abort_unless($companyIds->isNotEmpty() || $actor->allows('view', 'inventory'), 403);

        $origin = validator(['impact' => $impact], ['impact' => 'nullable|string|max:64'])
            ->validate()['impact'];
        $manageable = Scope::companies($actor, 'inventory', 'manage')
            ->pluck('id')
            ->intersect($allowed)
            ->values();
        $global = $actor->allows('manage', 'inventory');
        $codings = AssetCoding::query()->select('id', 'name', 'prefix', 'active')->orderBy('name')
            ->when($global, fn ($query) => $query->withExists('assets as in_use'))->get();
        $prefixes = $codings->pluck('prefix', 'name');
        foreach ($rows['assets'] as $asset) {
            $asset->code = Asset::code($asset->id, $prefixes->get($asset->kind ?? ''));
        }
        $edges = InventoryQuery::edges($rows, $nodes);
        InventoryQuery::prepareEditing($rows, $edges, $nodes, $manageable, $global, $capabilities);

        $supplierServices = SupplierService::listing($allowed->merge($capabilities['suppliers.view'] ?? []));
        $positionIds = null;
        if (! $global && $manageable->isEmpty() && ! array_filter(array_keys($capabilities), fn ($code) => ! str_ends_with($code, '.view'))) {
            $positionIds = collect($nodes)->pluck('owner_position_id')
                ->merge($supplierServices->pluck('owner_position_id'))
                ->merge(collect($nodes)->pluck('custodian_position_id'))
                ->filter()
                ->unique()
                ->all();
        }

        return [
            ...($this->policy->isOrganizationOfficer($actor) ? ['peopleAssets' => $this->people($allowed)] : []),
            'companies' => Company::whereKey($companyIds)->orderBy('name')->get(['id', 'name']),
            'rows' => $rows,
            'assetCodings' => $global ? $codings : ($manageable->isEmpty() && ! isset($capabilities['assets.create']) && ! isset($capabilities['assets.update']) ? [] : $codings->where('active', true)->values()),
            'assetOptions' => [
                'sensitivity' => Asset::SENSITIVITY,
                'criticality' => Asset::CRITICALITY,
            ],
            'nodes' => $nodes,
            'edges' => $edges,
            'origin' => $origin,
            'impact' => $origin === null ? [] : InventoryQuery::trace($origin, $edges, $nodes),
            'positions' => Position::options($positionIds),
            'staffed' => Position::staffed(($positionIds === null ? $manageable->merge($extra) : $manageable)->unique()->values()->all()),
            'versions' => InventoryQuery::contractVersions($actor, $rows['contracts'], $manageable->merge($capabilities['contracts.proof'] ?? [])),
            'supplierServices' => $supplierServices,
            'manageable' => $manageable, 'inventoryPermissions' => $capabilities,
            'global' => $global,
            'today' => today()->toDateString(),
        ];
    }

    /**
     * @param  Collection<int, int>  $companies
     * @return list<array{person_id:int, company_id:int, name:string, positions:list<string>}>
     */
    private function people(Collection $companies): array
    {
        $rows = Position::current()
            ->join('positions as pos', 'pos.id', 'a.position_id')
            ->whereIn('a.company_id', $companies)
            ->distinct()
            ->orderBy('p.name')->orderBy('a.person_id')->orderBy('a.company_id')->orderBy('pos.name')
            ->get(['a.person_id', 'a.company_id', 'p.name', 'pos.name as position']);

        $people = [];
        foreach ($rows as $row) {
            $key = $row->person_id.':'.$row->company_id;
            $people[$key] ??= [
                'person_id' => $row->person_id, 'company_id' => $row->company_id,
                'name' => $row->name, 'positions' => [],
            ];
            $people[$key]['positions'][] = $row->position;
        }

        return array_values($people);
    }
}
