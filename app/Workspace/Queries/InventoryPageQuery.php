<?php

namespace App\Workspace\Queries;

use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Workspace\Models\Asset;
use App\Workspace\Models\AssetCoding;
use App\Workspace\Models\SupplierService;
use Illuminate\Support\Collection;

final class InventoryPageQuery
{
    public function __construct(private AccessPolicy $policy) {}

    /** @return array{origin: ?string, ...} */
    public function read(User $actor, mixed $impact, bool $people = false): array
    {
        $canViewPeople = $this->policy->isOrganizationOfficer($actor);
        abort_if($people && ! $canViewPeople, 403);

        $rows = InventoryQuery::rows($actor);
        $nodes = InventoryQuery::nodes($rows);
        $allowed = Scope::companies($actor, 'inventory')->pluck('id');
        $companyIds = $allowed->merge(array_column($nodes, 'company_id'))->filter()->unique();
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
        InventoryQuery::prepareEditing($rows, $edges, $nodes, $manageable, $global);

        $supplierServices = SupplierService::listing($allowed);
        $positionIds = null;
        if ($manageable->isEmpty()) {
            $positionIds = collect($nodes)->pluck('owner_position_id')
                ->merge($supplierServices->pluck('owner_position_id'))
                ->merge($rows['assets']->pluck('custodian_position_id'))
                ->filter()
                ->unique()
                ->all();
        }

        return [
            'canViewPeople' => $canViewPeople,
            ...($people ? ['peopleAssets' => $this->people($allowed)] : []),
            'companies' => Company::whereKey($companyIds)->orderBy('name')->get(['id', 'name']),
            'rows' => $rows,
            'assetCodings' => $global ? $codings : ($manageable->isEmpty() ? [] : $codings->where('active', true)->values()),
            'assetOptions' => [
                'sensitivity' => Asset::SENSITIVITY,
                'criticality' => Asset::CRITICALITY,
            ],
            'nodes' => $nodes,
            'edges' => $edges,
            'origin' => $origin,
            'impact' => $origin === null ? [] : InventoryQuery::trace($origin, $edges, $nodes),
            'positions' => Position::options($positionIds),
            'staffed' => Position::staffed($manageable->all()),
            'versions' => InventoryQuery::contractVersions($actor, $rows['contracts'], $manageable),
            'supplierServices' => $supplierServices,
            'manageable' => $manageable,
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
