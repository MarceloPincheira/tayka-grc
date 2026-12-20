<?php

namespace App\Workspace;

use App\Compliance\DocumentPolicy;
use App\Compliance\Participants;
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
            Participants::require($owners);
            if ($owners && User::role('arranque')->whereKey($owners)->exists()) {
                throw ValidationException::withMessages(['owner_id' => 'Selecciona una cuenta interna distinta de la cuenta de arranque.']);
            }

            if ($item->document_version_id) {
                $version = DocumentPolicy::versions()->where('v.company_id', $item->company_id)
                    ->where('v.id', $item->document_version_id)->whereIn('v.status', ['approved', 'published'])->first();
                abort_unless($version && DocumentPolicy::download($actor, $version), 403);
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

    public function terminate(User $actor, int $id, InventoryTerminationData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $contract = InventoryQuery::visible($actor, 'contracts')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->allows('manage', 'inventory', null, $contract->company_id), 403);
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
