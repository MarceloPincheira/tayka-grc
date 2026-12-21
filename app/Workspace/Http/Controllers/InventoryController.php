<?php

namespace App\Workspace\Http\Controllers;

use App\Identity\Models\Position;
use App\Support\Services\Audit;
use App\Workspace\Actions\InventoryRegistration;
use App\Workspace\Actions\ManageSupplier;
use App\Workspace\Data\InventoryDependencyData;
use App\Workspace\Data\InventoryEditData;
use App\Workspace\Data\InventoryEvidenceData;
use App\Workspace\Data\InventoryReassignmentData;
use App\Workspace\Data\InventoryRecordData;
use App\Workspace\Data\InventoryTerminationData;
use App\Workspace\Data\SupplierIdentityData;
use App\Workspace\Data\SupplierServiceData;
use App\Workspace\Models\SupplierService;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class InventoryController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $rows = InventoryQuery::rows($user);
        $nodes = InventoryQuery::nodes($rows);
        $allowed = Scope::companies($user, 'inventory')->pluck('id');
        $supplierServices = SupplierService::listing($allowed);
        $companyIds = $allowed->merge(array_column($nodes, 'company_id'))->filter()->unique();
        abort_unless($companyIds->isNotEmpty() || $user->allows('view', 'inventory'), 403);
        $companies = DB::table('companies')->whereIn('id', $companyIds)->orderBy('name')->get(['id', 'name']);
        $manageable = Scope::companies($user, 'inventory', 'manage')->pluck('id')->intersect($allowed)->values();
        $edges = InventoryQuery::edges($rows, $nodes);
        $global = $user->allows('manage', 'inventory');
        InventoryQuery::prepareEditing($rows, $edges, $nodes, $manageable, $global);
        $key = $request->validate(['impact' => 'nullable|string|max:64'])['impact'] ?? null;
        $impact = $key !== null ? InventoryQuery::trace($key, $edges, $nodes) : [];
        $positions = Position::options($manageable->isEmpty() ? collect($nodes)->pluck('owner_position_id')
            ->merge($supplierServices->pluck('owner_position_id'))
            ->merge($rows['assets']->pluck('custodian_position_id'))->filter()->unique()->all() : null);
        $versions = InventoryQuery::contractVersions($user, $rows['contracts'], $manageable);
        Audit::record('inventory.view', 'inventory', $key ?? 'list');

        return Inertia::render('Workspace/Inventory', compact('companies', 'rows', 'edges', 'positions', 'nodes', 'impact', 'versions', 'manageable') + [
            'origin' => $key, 'global' => $global,
            'supplierServices' => $supplierServices,
            'today' => today()->toDateString(),
            'staffed' => Position::staffed($manageable->all()),
        ]);
    }

    public function store(Request $request, string $type, InventoryRegistration $action)
    {
        $user = $request->user();
        $company = in_array($type, ['clients', 'suppliers'], true) ? null : $request->integer('company_id');
        abort_unless($user->allows('manage', 'inventory', null, $company), 403);
        $fields = array_keys(InventoryRecordData::fields($type, (int) $company));
        $input = $request->only($fields);
        if ($type === 'suppliers') {
            // Se mantiene la entrada histórica de un único nombre sin atribuirle carácter legal.
            $input['name'] = $input['legal_name'] ?? $input['trade_name'] ?? $input['name'] ?? null;
        }
        $action->store($user, InventoryRecordData::validateAndCreate(['type' => $type] + $input));

        return back()->with('success', 'Registro incorporado al inventario.');
    }

    public function update(Request $request, string $type, int $id, InventoryRegistration $action)
    {
        $actor = $request->user();
        $record = InventoryPolicy::correction($actor, $type, $id);
        $data = InventoryEditData::validateAndCreate([
            'type' => $type, 'id' => $record->id, 'company_id' => $record->company_id ?? null,
        ] + $request->only('edit_version', 'fields'));
        $action->update($actor, $data);

        return back()->with('success', 'Registro actualizado.');
    }

    public function identify(Request $request, int $supplier, ManageSupplier $action)
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'inventory'), 403);
        $action->identify($actor, $supplier, SupplierIdentityData::validateAndCreate($request->all()));

        return back()->with('success', 'Identidad del proveedor actualizada.');
    }

    public function service(Request $request, ManageSupplier $action, int $supplier, ?int $service = null)
    {
        $actor = $request->user();
        abort_unless(Scope::companies($actor, 'inventory', 'manage')->isNotEmpty(), 403);
        $input = $request->except($service === null ? 'revision' : 'company_ids');
        $action->saveService($actor, $supplier, $service, SupplierServiceData::validateAndCreate($input));

        return back()->with('success', 'Servicio del proveedor guardado.');
    }

    public function reassign(Request $request, string $type, int $id, InventoryRegistration $action)
    {
        $action->reassign($request->user(), $type, $id, InventoryReassignmentData::validateAndCreate($request->all()));

        return back()->with('success', 'Responsabilidad reasignada.');
    }

    public function attach(Request $request, int $id, InventoryRegistration $action)
    {
        $action->attach($request->user(), $id, InventoryEvidenceData::validateAndCreate($request->all()));

        return back()->with('success', 'Evidencia vinculada al contrato.');
    }

    public function terminate(Request $request, int $id, InventoryRegistration $action)
    {
        $action->terminate($request->user(), $id, InventoryTerminationData::validateAndCreate($request->all()));

        return back()->with('success', 'Vigencia actualizada.');
    }

    public function link(Request $request, InventoryRegistration $action)
    {
        $action->link($request->user(), InventoryDependencyData::validateAndCreate($request->all()));

        return back()->with('success', 'Dependencia registrada.');
    }
}
