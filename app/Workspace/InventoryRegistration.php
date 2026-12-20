<?php

namespace App\Workspace;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryRegistration
{
    public function store(User $actor, InventoryRecordData $item): void
    {
        DB::transaction(function () use ($actor, $item) {
            abort_unless($actor->allows('manage', 'inventory', null, $item->company_id), 403);
            $data = $item->recordFields();
            $owners = array_unique(array_filter([$item->owner_id, $item->custodian_id]));
            InventoryPolicy::owners($owners);

            if ($item->document_version_id) {
                InventoryPolicy::requireVersion($actor, (int) $item->company_id, $item->document_version_id);
            }
            if (in_array($item->type, ['integrations', 'contracts'], true)) {
                [$table, $column] = $item->type === 'contracts' ? ['suppliers', 'supplier_id'] : ['clients', 'client_id'];
                $visible = $actor->allows('view', 'inventory')
                    ? DB::table($table)->where('id', $data[$column])
                    : InventoryQuery::visible($actor, $item->type)->where($column, $data[$column]);
                abort_unless($visible->exists(), 403);
            }

            $id = DB::table($item->type)->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            Audit::record('inventory.created', $item->type, $id, [
                'company_id' => $item->company_id, 'fields' => array_keys($data),
            ]);
        });
    }

    public function reassign(User $actor, string $type, int $id, InventoryReassignmentData $data): void
    {
        DB::transaction(function () use ($actor, $type, $id, $data) {
            $record = InventoryPolicy::editable($actor, $type, $id);
            if ($data->field !== 'owner_id' && ! ($type === 'assets' && $data->field === 'custodian_id')) {
                throw ValidationException::withMessages(['field' => 'Solo los activos tienen custodio.']);
            }
            if ($record->{$data->field} !== $data->previous_id || $data->previous_id === $data->new_id) {
                throw ValidationException::withMessages(['previous_id' => 'El responsable cambió. Comprueba la ficha y elige otra cuenta.']);
            }
            InventoryPolicy::owners([$data->new_id], 'new_id');
            DB::table($type)->where('id', $id)->update([$data->field => $data->new_id, 'updated_at' => now()]);
            Audit::record('inventory.reassigned', $type, $id, $data->toArray() + ['company_id' => $record->company_id]);
        });
    }

    public function attach(User $actor, int $id, InventoryEvidenceData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $contract = InventoryPolicy::editable($actor, 'contracts', $id);
            InventoryPolicy::requireVersion($actor, $contract->company_id, $data->version_id);
            if ($contract->document_version_id === $data->version_id || ! DB::table('contract_evidence')->insertOrIgnore([
                'contract_id' => $id, 'version_id' => $data->version_id, 'created_by' => $actor->id, 'created_at' => now(),
            ])) {
                throw ValidationException::withMessages(['version_id' => 'Esta versión ya está vinculada al contrato.']);
            }
            Audit::record('contract.evidence_added', 'contracts', $id, ['company_id' => $contract->company_id]);
        });
    }

    public function terminate(User $actor, int $id, InventoryTerminationData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $contract = InventoryPolicy::editable($actor, 'contracts', $id);
            if ($contract->starts_on > $data->ends_on || ($contract->ends_on && $contract->ends_on < $data->ends_on)) {
                throw ValidationException::withMessages(['ends_on' => 'Elige una fecha dentro de la vigencia actual del contrato.']);
            }
            DB::table('contracts')->where('id', $id)->update(['ends_on' => $data->ends_on, 'updated_at' => now()]);
            Audit::record('contract.ended', 'contracts', $id, ['ends_on' => $data->ends_on, 'previous' => $contract->ends_on]);
        });
    }

    public function link(User $actor, InventoryDependencyData $link): void
    {
        DB::transaction(function () use ($actor, $link) {
            $manageable = Scope::companies($actor, 'inventory', 'manage')->pluck('id');
            $nodes = InventoryQuery::nodes(InventoryQuery::rows($actor, $manageable));
            foreach ([$link->source, $link->target] as $key) {
                $node = $nodes[$key] ?? null;
                abort_unless($node && $actor->allows('manage', 'inventory', null, $node['company_id']), 403);
            }
            $created = DB::table('dependencies')->insertOrIgnore($link->toArray() + ['created_at' => now(), 'updated_at' => now()]);
            if (! $created) {
                throw ValidationException::withMessages(['source' => 'El vínculo ya existe.']);
            }
            Audit::record('dependency.created', 'dependencies', $link->source, ['target' => $link->target]);
        });
    }
}
