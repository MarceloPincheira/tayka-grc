<?php

namespace App\Workspace\Actions;

use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Services\PositionSeparation;
use App\Identity\Services\RaciDistribution;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\InventoryDependencyData;
use App\Workspace\Data\InventoryEditData;
use App\Workspace\Data\InventoryEvidenceData;
use App\Workspace\Data\InventoryRaciData;
use App\Workspace\Data\InventoryReassignmentData;
use App\Workspace\Data\InventoryRecordData;
use App\Workspace\Data\InventoryTerminationData;
use App\Workspace\Models\AssetCoding;
use App\Workspace\Models\PersonalEntry;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryRegistration
{
    public function __construct(private AccessPolicy $access, private ManageSupplier $suppliers) {}

    public function store(User $actor, InventoryRecordData $item): int
    {
        return DB::transaction(function () use ($actor, $item) {
            abort_unless($actor->allows('manage', 'inventory', null, $item->company_id, $item->type.'.create'), 403);
            if ($item->type === 'assets') {
                AssetCoding::requireActive($item->kind, 'kind');
            }
            $data = $item->recordFields();
            $positions = array_filter(
                Arr::only($data, ['owner_position_id', 'custodian_position_id']),
                fn ($position) => $position !== null,
            );
            foreach ($positions as $field => $position) {
                Position::require($position, $field);
            }
            PositionSeparation::ensure($positions['owner_position_id'] ?? null, $positions['custodian_position_id'] ?? null, 'custodian_position_id');

            if ($item->document_version_id) {
                InventoryPolicy::requireVersion($actor, (int) $item->company_id, $item->document_version_id);
            }
            if ($item->type === 'contracts') {
                abort_unless(InventoryQuery::suppliers($actor)->where('id', $item->supplier_id)->exists(), 403);
            } elseif ($item->type === 'integrations') {
                $visible = $actor->allows('view', 'inventory')
                    ? DB::table('clients')->where('id', $item->client_id)
                    : InventoryQuery::visible($actor, 'integrations')->where('client_id', $item->client_id);
                abort_unless($visible->exists(), 403);
            }

            $id = DB::table($item->type)->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            Audit::record('inventory.created', $item->type, $id, [
                'company_id' => $item->company_id, 'fields' => array_keys($data),
                ...$positions,
            ]);

            return $id;
        });
    }

    public function update(User $actor, InventoryEditData $edit): void
    {
        DB::transaction(function () use ($actor, $edit) {
            $record = InventoryPolicy::correction($actor, $edit->type, $edit->id, true);
            if (! hash_equals(InventoryPolicy::revision($edit->type, $record), $edit->edit_version)) {
                throw ValidationException::withMessages(['edit_version' => 'El registro cambió. Actualiza la página y vuelve a abrir la ficha.']);
            }
            if ($edit->type === 'assets') {
                PersonalEntry::owned($actor, 'draft', (string) $edit->id)->delete();
            }
            $table = $edit->type === 'dependencias' ? 'dependencies' : $edit->type;
            $editable = Arr::only($edit->fields, InventoryPolicy::CORRECTIONS[$edit->type]);
            $changes = array_diff_assoc($editable, (array) $record);
            if (! $changes) {
                return;
            }
            if ($table === 'assets' && isset($changes['kind'])) {
                AssetCoding::requireActive($changes['kind'], 'fields.kind');
            }
            try {
                DB::table($table)->where('id', $edit->id)->update($changes + ['updated_at' => now()]);
            } catch (UniqueConstraintViolationException $error) {
                if (! isset($changes['name'])) {
                    throw $error;
                }
                throw ValidationException::withMessages(['fields.name' => InventoryEditData::messages()['fields.name.unique']]);
            }
            Audit::record('inventory.updated', $table, $edit->id, [
                'company_id' => $record->company_id ?? null, 'fields' => array_keys($changes),
            ]);
        });
    }

    public function reassign(User $actor, string $type, int $id, InventoryReassignmentData $data): void
    {
        $this->applyReassignments($actor, $type, $id, [$data]);
    }

    public function reassignPair(User $actor, int $assetId, InventoryReassignmentData $owner, InventoryReassignmentData $custodian): void
    {
        $this->applyReassignments($actor, 'assets', $assetId, [$owner, $custodian]);
    }

    public function editRaci(User $actor, int $id, InventoryRaciData $data): void
    {
        abort_unless($this->access->isOrganizationOfficer($actor), 403);
        abort_unless(in_array($data->type, InventoryRaciData::TYPES, true), 404);
        PositionSeparation::ensure($data->owner_position_id, $data->custodian_position_id, 'custodian_position_id');
        if ($data->type === 'suppliers') {
            $this->suppliers->identify($actor, $id, $data);

            return;
        }
        $this->applyReassignments($actor, $data->type, $id, $data);
    }

    /** @param non-empty-list<InventoryReassignmentData>|InventoryRaciData $assignments */
    private function applyReassignments(User $actor, string $type, int $id, array|InventoryRaciData $assignments): void
    {
        DB::transaction(function () use ($actor, $type, $id, $assignments) {
            $record = InventoryPolicy::editable($actor, $type, $id);
            $fields = InventoryPolicy::positionFields($type);
            $changes = [];
            $distribution = null;
            if ($assignments instanceof InventoryRaciData) {
                $fields += array_fill_keys(InventoryRaciData::EXTRA_FIELDS, null);
                $changes = $assignments->informationRuleChange($record);
                $distribution = $assignments->distributionChange($record);
                if ($distribution !== null) {
                    $changes += RaciDistribution::primary($distribution['after']);
                }
                $assignments = $assignments->changes($record);
                if (! $assignments && ! $changes) {
                    return;
                }
            }
            foreach ($assignments as $data) {
                if (! array_key_exists($data->field, $fields) || array_key_exists($data->field, $changes)) {
                    throw ValidationException::withMessages(['field' => 'La responsabilidad indicada no corresponde a esta ficha.']);
                }
                if ($record->{$data->field} !== $data->previous_id || $data->previous_id === $data->new_id) {
                    throw ValidationException::withMessages(['previous_id' => 'La responsabilidad cambió. Revisa la ficha antes de volver a intentarlo.']);
                }
                if ($data->new_id !== null) {
                    Position::require($data->new_id, 'new_id');
                } elseif (! in_array($data->field, InventoryRaciData::EXTRA_FIELDS, true)
                    && ! ($type === 'processes' && $data->field === 'custodian_position_id')) {
                    throw ValidationException::withMessages(['new_id' => 'Esta responsabilidad requiere un cargo.']);
                }
                $changes[$data->field] = $data->new_id;
                $legacy = $fields[$data->field];
                if ($legacy !== null) {
                    $changes[$legacy] = null;
                }
            }
            // Comprobar el reparto completo antes de escribirlo en una sola operación.
            $result = $changes + (array) $record;
            PositionSeparation::ensure($result['owner_position_id'], $result['custodian_position_id'] ?? null, 'new_id');
            if (! array_key_exists('informed_position_id', $changes)) {
                RaciDistribution::ensureReassignment($type, $record, $changes, 'new_id');
            }
            DB::table($type)->where('id', $id)->update($changes + ['updated_at' => now()]);
            if ($distribution !== null) {
                RaciDistribution::sync($type, $id, $distribution['after']);
                Audit::record('inventory.reassigned', $type, $id, [
                    'company_id' => $record->company_id, 'field' => 'distribution',
                ] + $distribution);
            }
            if (isset($changes['inform_all_others'])) {
                Audit::record('inventory.reassigned', $type, $id, [
                    'company_id' => $record->company_id, 'field' => 'inform_all_others',
                    'before' => $record->inform_all_others, 'after' => $changes['inform_all_others'],
                ]);
            }
            foreach ($assignments as $data) {
                $legacy = $fields[$data->field];
                Audit::record('inventory.reassigned', $type, $id, $data->toArray() + [
                    'company_id' => $record->company_id, 'legacy_assignment_removed' => $legacy !== null && $record->{$legacy} !== null,
                ]);
            }
        });
    }

    public function attach(User $actor, int $id, InventoryEvidenceData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $contract = InventoryPolicy::editable($actor, 'contracts', $id, 'proof');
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
            $contract = InventoryPolicy::editable($actor, 'contracts', $id, 'terminate');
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
            InventoryPolicy::requireEndpoints($actor, $link->source, $link->target);
            $created = DB::table('dependencies')->insertOrIgnore($link->toArray() + ['created_at' => now(), 'updated_at' => now()]);
            if (! $created) {
                throw ValidationException::withMessages(['source' => 'El vínculo ya existe.']);
            }
            Audit::record('dependency.created', 'dependencies', $link->source, ['target' => $link->target]);
        });
    }
}
