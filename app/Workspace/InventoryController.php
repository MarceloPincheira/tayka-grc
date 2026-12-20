<?php

namespace App\Workspace;

use App\Compliance\Participants;
use App\Support\Audit;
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
        $companyIds = $allowed->merge(array_column($nodes, 'company_id'))->filter()->unique();
        abort_unless($companyIds->isNotEmpty() || $user->allows('view', 'inventory'), 403);
        $companies = DB::table('companies')->whereIn('id', $companyIds)->orderBy('name')->get(['id', 'name']);
        $manageable = Scope::companies($user, 'inventory', 'manage')->pluck('id')->intersect($allowed)->values();
        $edges = InventoryQuery::edges($rows, $nodes);
        $key = $request->validate(['impact' => 'nullable|string|max:64'])['impact'] ?? null;
        $impact = $key !== null ? InventoryQuery::trace($key, $edges, $nodes) : [];
        $owners = collect($nodes)->pluck('owner_id')->merge($rows['assets']->pluck('custodian_id'))->filter()->unique();
        $eligible = $manageable->isEmpty() ? collect() : Participants::eligible()
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'arranque'))->pluck('id');
        $actors = DB::table('users')->whereIn('id', $owners->merge($eligible))->orderBy('name')->get(['id', 'name']);
        $versions = InventoryQuery::contractVersions($user, $rows['contracts'], $manageable);
        Audit::record('inventory.view', 'inventory', $key ?? 'list');

        return Inertia::render('Workspace/Inventory', compact('companies', 'rows', 'edges', 'actors', 'eligible', 'nodes', 'impact', 'versions', 'manageable') + ['origin' => $key] + ['global' => $user->allows('manage', 'inventory')]);
    }

    public function store(Request $request, string $type, InventoryRegistration $action)
    {
        $user = $request->user();
        $company = in_array($type, ['clients', 'suppliers'], true) ? null : $request->integer('company_id');
        abort_unless($user->allows('manage', 'inventory', null, $company), 403);
        $fields = array_keys(InventoryRecordData::fields($type, (int) $company));
        $action->store($user, InventoryRecordData::validateAndCreate(['type' => $type] + $request->only($fields)));

        return back()->with('success', 'Registro incorporado al inventario.');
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
