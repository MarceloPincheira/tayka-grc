<?php

namespace App\Workspace\Actions;

use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\SupplierIdentityData;
use App\Workspace\Data\SupplierServiceData;
use App\Workspace\Models\SupplierService;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageSupplier
{
    public function identify(User $actor, int $supplier, SupplierIdentityData $data): void
    {
        DB::transaction(function () use ($actor, $supplier, $data) {
            abort_unless($actor->allows('manage', 'inventory', null, null, 'suppliers.update'), 403);
            $current = DB::table('suppliers')->lockForUpdate()->find($supplier, ['legal_name', 'trade_name', 'revision']);
            abort_unless(is_object($current), 404);
            $this->checkRevision($current->revision, $data->revision);
            $fields = ['legal_name' => $data->legal_name, 'trade_name' => $data->trade_name, 'revision' => $data->revision + 1];
            DB::table('suppliers')->where('id', $supplier)->update($fields + ['updated_at' => now()]);
            Audit::record('supplier.identity.updated', 'suppliers', $supplier, ['before' => (array) $current, 'after' => $fields]);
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
