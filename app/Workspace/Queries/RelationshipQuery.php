<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\EvidencePolicy;
use App\Identity\Models\Position;
use App\Models\User;
use App\Workspace\Models\SupplierService;
use Illuminate\Support\Facades\DB;

final class RelationshipQuery
{
    /** @param list<array<string,mixed>> $controls
     * @return array<string,mixed>
     */
    public function read(User $actor, array $controls): array
    {
        $inventory = InventoryQuery::rows($actor);
        $nodes = InventoryQuery::nodes($inventory);
        $edges = InventoryQuery::edges($inventory, $nodes)->map(fn ($edge) => ['source' => $edge->source, 'target' => $edge->target, 'reason' => $edge->reason])->all();
        foreach ($nodes as $key => &$node) {
            $node['url'] = '/inventario?impact='.$key;
        }
        unset($node);
        foreach (SupplierService::visible($actor)->get() as $service) {
            $supplier = 'suppliers:'.$service->supplier_id;
            if (! isset($nodes[$supplier])) {
                continue;
            }
            $key = 'supplier_services:'.$service->id;
            $nodes[$key] = [
                'name' => $service->service,
                'company_id' => $service->company_id,
                'owner_position_id' => $service->owner_position_id,
                'url' => $nodes[$supplier]['url'],
            ];
            $edges[] = [
                'source' => $supplier,
                'target' => $key,
                'reason' => $service->ends_on && $service->ends_on < today()->toDateString()
                    ? 'Servicio finalizado' : 'Servicio del proveedor',
            ];
        }
        foreach ($controls as $control) {
            foreach ($control['cells'] as $cell) {
                $company = $cell['company_id'];
                $key = 'controls:'.$control['id'].':'.$company;
                $nodes[$key] ??= ['name' => $control['code'].' · '.$control['name'], 'company_id' => $company, 'verified' => true,
                    'group' => $actor->allows('view', 'control') ? $control['verified'] : null,
                    'url' => '/controles?control_id='.$control['id'].'&company_id='.$company];
                if ($cell['applicable'] && ! $cell['verified']) {
                    $nodes[$key]['verified'] = false;
                }
                $nodes['decision:'.$cell['id']] = ['name' => $cell['service'].' · '.$cell['period_from'].' – '.$cell['period_until'],
                    'company_id' => $company, 'owner_position_id' => $cell['owner_position_id'], 'url' => $nodes[$key]['url']];
                $edges[] = ['source' => $key, 'target' => 'decision:'.$cell['id'], 'reason' => 'Aplicación del control'];
            }
        }
        $requests = EvidencePolicy::visibleTo($actor)->get(['r.id', 'r.title', 'r.company_id', 'r.decision_id', 'r.status', 'r.owner_id', 'r.owner_position_id']);
        $expired = DB::table('document_versions as v')
            ->join('documents as d', 'd.id', 'v.document_id')
            ->whereIn('d.request_id', $requests->pluck('id'))
            ->where('v.status', 'approved')
            ->whereNotNull('v.confirmed_at')
            ->whereNull('v.damaged_at')
            ->where('v.valid_until', '<', today()->toDateString())
            ->groupBy('d.request_id')
            ->selectRaw('d.request_id, max(v.valid_until) as expired')
            ->pluck('expired', 'request_id');
        foreach ($requests as $request) {
            $decision = 'decision:'.$request->decision_id;
            if (($nodes[$decision]['company_id'] ?? null) !== $request->company_id) {
                continue;
            }
            $key = 'evidence:'.$request->id;
            $nodes[$key] = ['name' => $request->title, 'company_id' => $request->company_id, 'url' => '/evidencias?request_id='.$request->id];
            if ($expired->has($request->id) && EvidencePolicy::file($actor, $request)) {
                $nodes[$key]['expired'] = $expired->get($request->id);
            }
            $edges[] = ['source' => $decision, 'target' => $key, 'reason' => 'Solicitud de respaldo'];
        }
        foreach (['risks' => 'riesgos', 'actions' => 'acciones', 'incidents' => 'incidentes', 'audits' => 'auditorias'] as $type => $path) {
            foreach (Scope::restrict(DB::table($type), $actor, $type, "$type.id", "$type.company_id")->get() as $record) {
                $key = "$type:$record->id";
                $nodes[$key] = ['name' => $record->name, 'company_id' => $record->company_id, 'owner_position_id' => $record->owner_position_id ?? null,
                    'url' => "/$path?id=$record->id", 'canManage' => $actor->allows('manage', $type, $record->id, $record->company_id)];
                if ($type === 'actions') {
                    $nodes[$key]['due'] = $record->due_on;
                }
                foreach (['asset_id' => 'assets', 'process_id' => 'processes', 'service_id' => 'services'] as $field => $table) {
                    if (isset($record->$field)) {
                        $edges[] = ['source' => $key, 'target' => $table.':'.$record->$field, 'reason' => 'Elemento afectado'];
                    }
                }
            }
        }
        foreach (DB::table('risk_controls')->get() as $link) {
            $risk = 'risks:'.$link->risk_id;
            if (isset($nodes[$risk])) {
                $edges[] = ['source' => $risk, 'target' => 'controls:'.$link->control_id.':'.$nodes[$risk]['company_id'], 'reason' => 'Control de riesgo'];
            }
        }
        foreach (DB::table('action_origins')->whereIn('origin_type', ['risk', 'incident'])->get() as $link) {
            $edges[] = ['source' => 'actions:'.$link->action_id, 'target' => $link->origin_type.'s:'.$link->origin_id, 'reason' => $link->effect ?: 'Tratamiento'];
        }
        $edges = array_values(array_filter($edges, fn ($e) => isset($nodes[$e['source']],$nodes[$e['target']])));
        $positions = Position::options(collect($nodes)->pluck('owner_position_id')->filter()->unique()->values()->all())->pluck('name', 'id');
        foreach ($nodes as &$row) {
            $row['owner'] = $positions->get($row['owner_position_id'] ?? 0);
        }
        unset($row);

        return compact('nodes', 'edges');
    }
}
