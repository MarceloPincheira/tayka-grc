<?php

namespace App\Workspace;

use App\Compliance\DocumentPolicy;
use App\Risk\RiskPolicy;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class InventoryController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $companies = Scope::companies($user, 'inventory');
        $global = $user->allows('view', 'inventory');
        abort_unless($companies->isNotEmpty() || $global, 403);
        $manageable = Scope::companies($user, 'inventory', 'manage')->pluck('id')->intersect($companies->pluck('id'))->values();
        $rows = InventoryQuery::rows($user, $companies->pluck('id'));
        $nodes = InventoryQuery::nodes($rows);
        $edges = InventoryQuery::edges($rows, $nodes);
        $key = $request->validate(['impact' => 'nullable|string|max:64'])['impact'] ?? null;
        $impact = $key ? InventoryQuery::trace($key, $edges, $nodes) : [];
        $actors = Scope::actors();
        $versions = DocumentPolicy::versions()->whereIn('v.company_id', $companies->pluck('id'))->whereNotNull('v.confirmed_at')
            ->whereNull('v.damaged_at')->whereIn('v.status', ['approved', 'published'])->get()
            ->filter(fn ($v) => DocumentPolicy::download($user, $v))->map(fn ($v) => ['id' => $v->id, 'company_id' => $v->company_id, 'name' => $v->title.' · v'.$v->number])->values();
        foreach ($rows['contracts'] as $contract) {
            if (! $versions->contains('id', $contract->document_version_id)) {
                $contract->document_version_id = null;
            }
        }
        Audit::record('inventory.view', 'inventory', $key ?? 'list');

        return Inertia::render('Workspace/Inventory', compact('companies', 'rows', 'edges', 'actors', 'nodes', 'impact', 'versions', 'manageable') + ['origin' => $key] + ['global' => $user->allows('manage', 'inventory')]);
    }

    public function store(Request $request, string $type, RiskPolicy $policy)
    {
        $user = $request->user();
        $name = ['name' => 'required|string|max:180'];
        $text = 'required|string|max:255';
        $global = in_array($type, ['suppliers', 'clients'], true);
        $company = $global ? null : $request->integer('company_id');
        abort_unless($user->allows('manage', 'inventory', null, $company), 403);
        $base = ['company_id' => 'required|integer|exists:companies,id'];
        $owner = ['owner_id' => 'required|integer|exists:users,id'];
        $rules = match ($type) {
            'assets' => $base + $owner + $name + ['kind' => 'required|in:Información,Sistema', 'custodian_id' => 'required|integer|exists:users,id', 'sensitivity' => $text, 'criticality' => $text],
            'services','processes' => $base + $owner + $name,
            'clients','suppliers' => $name,
            'contracts' => $base + $owner + ['supplier_id' => 'required|integer|exists:suppliers,id', 'service' => $text, 'criticality' => $text, 'evaluation' => 'required|string|max:4000', 'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on', 'document_version_id' => 'nullable|integer'],
            'integrations' => $base + ['client_id' => 'required|integer|exists:clients,id', 'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('company_id', $company)], 'environment' => $text, 'api' => $text, 'permissions' => $text, 'data' => $text, 'operations' => $text],
            default => abort(404),
        };
        if (isset($rules['name'])) {
            $unique = Rule::unique($type, 'name');
            if ($company) {
                $unique->where('company_id', $company);
            }
            $rules['name'] = ['required', 'string', 'max:180', $unique];
        }
        $data = $request->validate($rules);
        foreach (['owner_id', 'custodian_id'] as $field) {
            if (isset($data[$field])) {
                $policy->ensureOwner((int) $data[$field]);
            }
        }
        if (isset($data['document_version_id'])) {
            $version = DocumentPolicy::versions()->where('v.company_id', $company)->where('v.id', $data['document_version_id'])->whereIn('v.status', ['approved', 'published'])->first();
            abort_unless($version && DocumentPolicy::download($user, $version), 403);
        }
        if (! $global && ! $user->allows('view', 'inventory')) {
            $via = match ($type) {
                'contracts' => 'supplier_id','integrations' => 'client_id',default => null
            };
            if ($via) {
                abort_unless(DB::table($type)->whereIn('company_id', Scope::companies($user, 'inventory')->pluck('id'))->where($via, $data[$via])->exists(), 403);
            }
        }
        DB::transaction(function () use ($type, $data) {
            $id = DB::table($type)->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            Audit::record('inventory.created', $type, $id, $data);
        });

        return back()->with('success', 'Registro incorporado al inventario.');
    }

    public function terminate(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $contract = DB::table('contracts')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->allows('manage', 'inventory', null, $contract->company_id), 403);
            $data = $request->validate(['ends_on' => 'required|date_format:Y-m-d|after_or_equal:'.$contract->starts_on]);
            abort_if($contract->ends_on && $contract->ends_on < $data['ends_on'], 409);
            DB::table('contracts')->where('id', $id)->update($data + ['updated_at' => now()]);
            Audit::record('contract.ended', 'contracts', $id, $data + ['previous' => $contract->ends_on]);
        });

        return back()->with('success', 'Vigencia actualizada.');
    }

    public function link(Request $request)
    {
        $data = $request->validate(['source' => 'required|string|max:64', 'target' => 'required|string|max:64|different:source', 'reason' => 'required|string|max:500']);
        $user = $request->user();
        $nodes = InventoryQuery::nodes(InventoryQuery::rows($user, Scope::companies($user, 'inventory', 'manage')->pluck('id')));
        foreach (['source', 'target'] as $side) {
            $node = $nodes[$data[$side]] ?? null;
            abort_unless($node && $user->allows('manage', 'inventory', null, $node['company_id']), 403);
        }
        DB::transaction(function () use ($data) {
            $created = DB::table('dependencies')->insertOrIgnore($data + ['created_at' => now(), 'updated_at' => now()]);
            if (! $created) {
                throw ValidationException::withMessages(['source' => 'El vínculo ya existe.']);
            }
            Audit::record('dependency.created', 'dependencies', $data['source'], $data);
        });

        return back()->with('success', 'Dependencia registrada.');
    }
}
