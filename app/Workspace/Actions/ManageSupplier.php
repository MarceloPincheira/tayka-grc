<?php

namespace App\Workspace\Actions;

use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Services\PositionSeparation;
use App\Identity\Services\RaciDistribution;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\InventoryRaciData;
use App\Workspace\Data\SupplierIdentityData;
use App\Workspace\Data\SupplierServiceData;
use App\Workspace\Models\SupplierService;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageSupplier
{
    public function __construct(private AccessPolicy $access) {}

    public function identify(User $actor, int $supplier, SupplierIdentityData|InventoryRaciData $data): void
    {
        DB::transaction(function () use ($actor, $supplier, $data) {
            abort_unless($actor->allows('manage', 'inventory', null, null, 'suppliers.update'), 403);
            $positions = array_keys(SupplierIdentityData::POSITION_RULES);
            if ($data instanceof InventoryRaciData) {
                abort_unless($data->type === 'suppliers' && $this->access->isOrganizationOfficer($actor), 403);
                $positions = [...$positions, ...InventoryRaciData::EXTRA_FIELDS];
            }
            $attributes = $data instanceof InventoryRaciData ? ['inform_all_others'] : ['legal_name', 'trade_name', ...InventoryRaciData::EXTRA_FIELDS];
            $current = DB::table('suppliers')->lockForUpdate()->find($supplier, [
                'id', ...$attributes, 'revision', ...$positions,
            ]);
            abort_unless(is_object($current), 404);
            $distribution = null;
            if ($data instanceof InventoryRaciData) {
                $changes = $data->informationRuleChange($current);
                $distribution = $data->distributionChange($current);
                if ($distribution !== null) {
                    $changes += RaciDistribution::primary($distribution['after']);
                }
                foreach ($data->changes($current) as $assignment) {
                    $changes[$assignment->field] = $assignment->new_id;
                }
                if (! $changes) {
                    return;
                }
            } else {
                $this->checkRevision($current->revision, $data->revision);
                $changes = $data->except('revision')->toArray();
            }
            foreach (array_intersect_key($changes, array_flip($positions)) as $field => $position) {
                if ($position !== null) {
                    Position::require($position, $field);
                }
            }
            if (! array_key_exists('informed_position_id', $changes)) {
                RaciDistribution::ensureReassignment('suppliers', $current, $changes);
            }
            if ($data instanceof SupplierIdentityData) {
                unset($current->id, $current->consulted_position_id, $current->informed_position_id);
            }
            $fields = ['revision' => $current->revision + 1] + $changes + (array) $current;
            if ($fields['owner_position_id'] !== $current->owner_position_id || $fields['custodian_position_id'] !== $current->custodian_position_id) {
                PositionSeparation::ensure(
                    $fields['owner_position_id'],
                    $fields['custodian_position_id'],
                    array_key_exists('custodian_position_id', $changes) ? 'custodian_position_id' : 'owner_position_id',
                );
            }
            DB::table('suppliers')->where('id', $supplier)->update($changes + ['revision' => $fields['revision'], 'updated_at' => now()]);
            if ($distribution !== null) {
                RaciDistribution::sync('suppliers', $supplier, $distribution['after']);
            }
            Audit::record('supplier.identity.updated', 'suppliers', $supplier, [
                'before' => (array) $current + ($distribution['before'] ?? []),
                'after' => $fields + ($distribution['after'] ?? []),
            ]);
        });
    }

    public function saveService(User $actor, int $supplier, ?int $service, SupplierServiceData $data): void
    {
        DB::transaction(function () use ($actor, $supplier, $service, $data) {
            // Serializar también altas concurrentes, cuando todavía no existe ninguna fila de servicio.
            $provider = InventoryQuery::suppliers($actor)->lockForUpdate()->find($supplier, ['id']);
            abort_unless($provider !== null, 403);
            $manageable = Scope::companies($actor, 'inventory', 'manage', 'suppliers.service')->pluck('id');
            $current = $service === null ? null : SupplierService::query()->where('supplier_id', $supplier)
                ->whereIn('company_id', $manageable)->lockForUpdate()->find($service);
            abort_if($service !== null && ! $current, 403);
            $companies = $current ? [$current->company_id] : array_map('intval', $data->company_ids ?? []);
            abort_if(! $companies || array_diff($companies, $manageable->all()), 403);
            $fields = $data->except('company_ids', 'revision')->toArray();
            $payer = $fields['contracting_company_id'] ?? null;
            if ($current?->contracting_company_id && ! $manageable->containsStrict($current->contracting_company_id)) {
                // La edición de una usuaria no puede borrar una contratante fuera de su alcance.
                abort_if($payer && ($payer !== $current->contracting_company_id || ! $actor->allows('view', 'inventory', null, $payer)), 403);
                unset($fields['contracting_company_id']);
            } else {
                abort_if($payer && ! $manageable->containsStrict($payer), 403);
            }
            Position::require($data->owner_position_id);
            if ($current) {
                $this->checkRevision($current->revision, $data->revision);
                if ($current->ends_on && $current->ends_on < today()->toDateString()) {
                    throw ValidationException::withMessages(['ends_on' => 'La prestación ya finalizó. Registra un nuevo período.']);
                }
            }
            $period = $fields + ['starts_on' => $current?->starts_on, 'ends_on' => $current?->ends_on];
            if ($period['starts_on'] && $period['ends_on'] && $period['starts_on'] > $period['ends_on']) {
                throw ValidationException::withMessages(['ends_on' => 'El término debe ser igual o posterior al inicio.']);
            }
            $overlap = SupplierService::query()->where('supplier_id', $supplier)->whereIn('company_id', $companies)
                ->whereRaw('lower(service) = lower(?)', [$data->service])
                ->when($service, fn ($q) => $q->whereKeyNot($service))
                ->when($period['starts_on'], fn ($q, $from) => $q->where(fn ($d) => $d->whereNull('ends_on')->orWhere('ends_on', '>=', $from)))
                ->when($period['ends_on'], fn ($q, $until) => $q->where(fn ($d) => $d->whereNull('starts_on')->orWhere('starts_on', '<=', $until)))
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['service' => 'El servicio ya existe para una de las empresas en ese período. Revisa las fechas.']);
            }

            foreach ($companies as $company) {
                $row = $current ?? new SupplierService(['supplier_id' => $supplier, 'company_id' => $company]);
                $row->fill($fields + ['revision' => ($current->revision ?? 0) + 1]);
                $changed = array_keys($row->getDirty());
                $row->save();
                Audit::record($current ? 'supplier.service.updated' : 'supplier.service.created', 'supplier_services', $row->id,
                    ['company_id' => $company, 'supplier_id' => $supplier, 'revision' => $row->revision, 'fields' => $changed]);
            }
        });
    }

    private function checkRevision(int $current, ?int $expected): void
    {
        if ($current !== $expected) {
            throw ValidationException::withMessages(['revision' => 'Otra persona modificó la ficha. Actualiza la página para revisar los cambios.']);
        }
    }
}
