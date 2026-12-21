<?php

namespace App\Workspace\Queries;

use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Models\User;
use App\Workspace\Models\SupplierService;

final class InventoryPageQuery
{
    /** @return array{origin: ?string, ...} */
    public function read(User $actor, mixed $impact): array
    {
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
            'companies' => Company::whereKey($companyIds)->orderBy('name')->get(['id', 'name']),
            'rows' => $rows,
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
}
