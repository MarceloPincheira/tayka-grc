<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Actions\InventoryRegistration;
use App\Workspace\Actions\ManageAssetCoding;
use App\Workspace\Actions\ManageSupplier;
use App\Workspace\Data\AssetCodingData;
use App\Workspace\Data\InventoryDependencyData;
use App\Workspace\Data\InventoryEditData;
use App\Workspace\Data\InventoryEvidenceData;
use App\Workspace\Data\InventoryReassignmentData;
use App\Workspace\Data\InventoryRecordData;
use App\Workspace\Data\InventoryTerminationData;
use App\Workspace\Data\SupplierIdentityData;
use App\Workspace\Data\SupplierServiceData;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Queries\InventoryPageQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class InventoryController
{
    public function index(Request $request, InventoryPageQuery $query): Response|RedirectResponse
    {
        if ($request->query('tab') === 'dependencias' && ! $request->filled('impact')) {
            return redirect('/inventario');
        }

        if ($request->query('tab') === 'assets' && $request->query('tipo') === 'personas') {
            return redirect($request->fullUrlWithoutQuery('tipo'));
        }

        $page = $query->read($request->user(), $request->input('impact'));
        Audit::record(
            'inventory.view', 'inventory', $page['origin'] ?? 'list',
            isset($page['peopleAssets']) ? ['includes_people_assets' => true] : [],
        );

        return Inertia::render('Workspace/Inventory', $page);
    }

    public function store(Request $request, string $type, InventoryRegistration $action): RedirectResponse
    {
        $user = $request->user();
        $company = in_array($type, ['clients', 'suppliers'], true) ? null : $request->integer('company_id');
        abort_unless($user->allows('manage', 'inventory', null, $company, $type.'.create'), 403);
        $fields = array_keys(InventoryRecordData::fields($type, (int) $company));
        $input = $request->only($fields);
        if ($type === 'suppliers') {
            // Se mantiene la entrada histórica de un único nombre sin atribuirle carácter legal.
            $input['name'] = $input['legal_name'] ?? $input['trade_name'] ?? $input['name'] ?? null;
        }
        $action->store($user, InventoryRecordData::validateAndCreate(['type' => $type] + $input));

        return back()->with('success', 'Registro incorporado al inventario.');
    }

    public function update(Request $request, string $type, int $id, InventoryRegistration $action): RedirectResponse
    {
        $actor = $request->user();
        $record = InventoryPolicy::correction($actor, $type, $id);
        $data = InventoryEditData::validateAndCreate([
            'type' => $type,
            'id' => $record->id,
            'company_id' => $record->company_id ?? null,
            'current_asset' => $type === 'assets' ? $record : null,
        ] + $request->only('edit_version', 'fields'));
        $action->update($actor, $data);

        return back()->with('success', 'Registro actualizado.');
    }

    public function coding(Request $request, ManageAssetCoding $action, ?int $id = null): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'inventory', null, null, 'inventory.coding'), 403);
        $input = $request->only('name', 'prefix', 'active');
        if (is_string($input['prefix'] ?? null)) {
            $input['prefix'] = strtoupper(trim($input['prefix']));
        }
        $action->save($actor, $id, AssetCodingData::validateAndCreate($input));

        return back()->with('success', 'Codificación guardada.');
    }

    public function identify(Request $request, int $supplier, ManageSupplier $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'inventory', null, null, 'suppliers.update'), 403);
        $action->identify($actor, $supplier, SupplierIdentityData::validateAndCreate($request->all()));

        return back()->with('success', 'Identidad del proveedor actualizada.');
    }

    public function service(
        Request $request,
        ManageSupplier $action,
        int $supplier,
        ?int $service = null,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless(Scope::hasCompanies($actor, 'inventory', 'manage', 'suppliers.service'), 403);
        $input = $request->except($service === null ? 'revision' : 'company_ids');
        $action->saveService($actor, $supplier, $service, SupplierServiceData::validateAndCreate($input));

        return back()->with('success', 'Servicio del proveedor guardado.');
    }

    public function reassign(Request $request, string $type, int $id, InventoryRegistration $action): RedirectResponse
    {
        $data = InventoryReassignmentData::validateAndCreate($request->all());
        $action->reassign($request->user(), $type, $id, $data);

        return back()->with('success', 'Responsabilidad reasignada.');
    }

    public function attach(Request $request, int $id, InventoryRegistration $action): RedirectResponse
    {
        $action->attach($request->user(), $id, InventoryEvidenceData::validateAndCreate($request->all()));

        return back()->with('success', 'Evidencia vinculada al contrato.');
    }

    public function terminate(Request $request, int $id, InventoryRegistration $action): RedirectResponse
    {
        $action->terminate($request->user(), $id, InventoryTerminationData::validateAndCreate($request->all()));

        return back()->with('success', 'Vigencia actualizada.');
    }

    public function link(Request $request, InventoryRegistration $action): RedirectResponse
    {
        $action->link($request->user(), InventoryDependencyData::validateAndCreate($request->all()));

        return back()->with('success', 'Dependencia registrada.');
    }
}
