<?php

namespace App\Assistance\Services;

use App\Assistance\Models\IntakeBatch;
use App\Compliance\Actions\ManageControlCatalog;
use App\Compliance\Actions\SaveObligation;
use App\Compliance\Data\ControlEditionData;
use App\Compliance\Data\LegalData;
use App\Identity\Actions\SaveCatalogEntry;
use App\Identity\Data\CatalogEntryData;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Services\PositionSeparation;
use App\Identity\Services\RaciDistribution;
use App\Models\User;
use App\Risk\Actions\RiskRegistration;
use App\Risk\Data\RiskData;
use App\Risk\Data\RiskOwnerData;
use App\Risk\Data\RiskTitleData;
use App\Workspace\Actions\InventoryRegistration;
use App\Workspace\Actions\ManageSupplier;
use App\Workspace\Data\InventoryEditData;
use App\Workspace\Data\InventoryReassignmentData;
use App\Workspace\Data\InventoryRecordData;
use App\Workspace\Data\SupplierIdentityData;
use App\Workspace\Data\SupplierServiceData;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class IntakeRecords
{
    public const FIELDS = [
        'assets' => ['name', 'kind', 'sensitivity', 'criticality', 'owner_position_id', 'custodian_position_id'],
        'processes' => ['name', 'owner_position_id'],
        'suppliers' => ['name', 'legal_name', 'trade_name'],
        'clients' => ['name'],
        'positions' => ['name', 'description'],
        'controls' => ['code', 'name', 'framework', 'edition', 'guidance'],
        'legal_obligations' => ['decision_id', 'regulation', 'article', 'duty', 'owner_position_id', 'valid_from', 'valid_until', 'status'],
        'risks' => ['name', 'threat', 'vulnerability', 'method', 'owner_position_id', 'asset_id', 'process_id', 'controls'],
        'supplier_services' => ['supplier_id', 'service', 'owner_position_id', 'starts_on', 'ends_on', 'criticality', 'evaluation'],
        'integrations' => ['client_id', 'service_id', 'api', 'environment', 'data', 'operations', 'permissions'],
    ];

    public function permits(User $actor, int $company, string $module): bool
    {
        return match ($module) {
            'positions' => app(AccessPolicy::class)->administer($actor),
            'controls' => $actor->allows('manage', 'control', null, null, 'frameworks.import'),
            'legal_obligations' => $actor->allows('manage', 'control', null, $company, 'legal.update'),
            'suppliers','clients' => $actor->allows('manage', 'inventory', null, null, $module.'.create'),
            'risks' => $actor->allows('manage', 'risks', null, $company, 'risks.create'),
            default => isset(self::FIELDS[$module]) && $actor->allows('manage', 'inventory', null, $company, $module === 'supplier_services' ? 'suppliers.service' : $module.'.create'),
        };
    }

    public function scoped(string $module, int $company): Builder
    {
        abort_unless(isset(self::FIELDS[$module]), 403);
        $query = DB::table($module);

        return match ($module) {
            'positions','suppliers','clients','controls' => $query,
            'legal_obligations' => $query->whereNull('withdrawn_at')
                ->where(fn (Builder $q) => $q->where('company_id', $company)
                    ->orWhere(fn (Builder $legacy) => $legacy->whereNull('company_id')
                        ->whereIn('decision_id', $this->decisions($company)->select('d.id')))),
            default => $query->where('company_id', $company),
        };
    }

    private function decisions(int $company): Builder
    {
        return DB::table('control_decisions as d')->join('control_scopes as s', 's.id', 'd.scope_id')->where('s.company_id', $company);
    }

    /**
     * La empresa se toma del lote. Las plantillas anteriores pueden identificar una decisión de esa empresa.
     *
     * @param  array<string,mixed>  $values
     * @return array<string,mixed>
     */
    private function legalValues(int $company, array $values): array
    {
        $fields = Arr::only($values, self::FIELDS['legal_obligations']);

        return isset($fields['decision_id']) ? $fields : ['company_ids' => [$company]] + $fields;
    }

    /** @param array<string,mixed> $fields
     * @return array<string,mixed>
     */
    public function normalize(string $module, array $fields): array
    {
        $values = Arr::only($fields, self::FIELDS[$module]);
        foreach ($values as $field => $value) {
            if ($field === 'controls') {
                $ids = preg_split('/[, ]+/', trim($value), flags: PREG_SPLIT_NO_EMPTY);
                // Conservar la referencia inválida impide que una conversión parcial apunte a otro control.
                $values[$field] = array_values(array_unique(array_map(
                    fn ($id) => preg_match('/^[1-9]\d*$/D', $id) && filter_var($id, FILTER_VALIDATE_INT) !== false ? (int) $id : $id,
                    $ids
                )));
            } elseif (str_ends_with($field, '_id') && ctype_digit((string) $value)) {
                $values[$field] = (int) $value;
            } elseif ($value === '') {
                unset($values[$field]);
            }
        }
        ksort($values);

        return $values;
    }

    /** @param array<string,mixed> $values */
    public function error(User $actor, int $company, string $module, array $values, ?object $target): ?string
    {
        $id = $target->id ?? null;
        if ($module === 'legal_obligations') {
            $values = $this->legalValues($company, $values);
        }
        $rules = match ($module) {
            'positions' => ['name' => 'required|string|max:255', 'description' => 'nullable|string|max:4000'],
            'controls' => ControlEditionData::rules(),
            'legal_obligations' => LegalData::rules(),
            'risks' => ['method' => 'required|in:asset,simple,process'] + RiskData::rules(),
            'supplier_services' => ['supplier_id' => 'required|integer|min:1', 'service' => 'required|string|max:255', 'owner_position_id' => 'required|integer|min:1', 'starts_on' => 'sometimes|date_format:Y-m-d', 'ends_on' => 'sometimes|date_format:Y-m-d|after_or_equal:starts_on', 'criticality' => 'sometimes|string|max:255', 'evaluation' => 'sometimes|string|max:4000'],
            default => InventoryRecordData::fields($module, $company, $id, $target),
        };
        $check = Validator::make($values + ['company_id' => $company], $rules);
        if ($check->fails()) {
            return 'Revisa el campo '.$check->errors()->keys()[0].' y sus referencias.';
        }
        foreach (['owner_position_id', 'custodian_position_id'] as $position) {
            if (isset($values[$position]) && ! Position::whereKey($values[$position])->exists()) {
                return 'Cargo sin identificar.';
            }
        }
        if ($module === 'risks') {
            $key = $values['method'] === 'process' ? 'process' : 'asset';
            if (! InventoryQuery::visible($actor, $key === 'process' ? 'processes' : 'assets')->where('company_id', $company)->where('id', $values[$key.'_id'])->exists()) {
                return 'Referencia de inventario pendiente.';
            }
            foreach ($values['controls'] ?? [] as $control) {
                if (! $actor->allows('view', 'control', $control, $company) || ! $this->decisions($company)->where('d.control_id', $control)->exists()) {
                    return 'Control pendiente de verificar en esta empresa.';
                }
            }
            if ($id && array_diff_assoc(Arr::only($values, ['threat', 'vulnerability', 'method', 'asset_id', 'process_id']), (array) $target)) {
                return 'La modificación del escenario requiere revisión en Riesgos.';
            }
        }
        if ($module === 'legal_obligations') {
            if (isset($values['decision_id']) && ! $this->decisions($company)->where('d.id', $values['decision_id'])->where('s.period_from', '<=', $values['valid_until'])->where('s.period_until', '>=', $values['valid_from'])->exists()) {
                return 'Decisión o vigencia pendiente para esta empresa.';
            }
            if ($values['status'] !== 'pending') {
                return 'Declara el cumplimiento en el flujo de obligaciones.';
            }
        }
        if ($module === 'controls' && $id && ($target->code !== $values['code'] || $target->name !== $values['name'])) {
            return 'No se puede sustituir la identidad de un control existente.';
        }
        if ($module === 'suppliers' && $id && $target->name !== $values['name']) {
            return 'Revisa la razón social sin reemplazar el nombre de registro.';
        }
        if ($module === 'supplier_services') {
            if (! InventoryQuery::suppliers($actor)->where('id', $values['supplier_id'])->exists()) {
                return 'Proveedor pendiente.';
            }
            if ($target && $target->supplier_id !== $values['supplier_id']) {
                return 'Para asociar otro proveedor, registra una prestación independiente.';
            }
            if ($target && $target->ends_on && $target->ends_on < today()->toDateString()) {
                return 'La prestación ya finalizó. Registra un nuevo período.';
            }
        }
        if ($module === 'integrations') {
            if (! $actor->allows('view', 'inventory') || ! DB::table('clients')->where('id', $values['client_id'])->exists()) {
                return 'Cliente pendiente.';
            }
            if ($target && ($values['client_id'] !== $target->client_id || $values['service_id'] !== $target->service_id)) {
                return 'Para vincular otro cliente o servicio, registra una integración independiente.';
            }
        }

        return $this->positionError($module, $values, (array) $target);
    }

    /**
     * El libro puede cambiar solo el propietario. También se valida el estado al deshacer un lote.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $current
     */
    public function positionError(string $module, array $values, array $current): ?string
    {
        if (! in_array($module, ['assets', 'processes', 'suppliers'], true)) {
            return null;
        }
        $next = $values + $current;
        $owner = $next['owner_position_id'] ?? null;
        $custodian = $next['custodian_position_id'] ?? null;
        if ($owner === ($current['owner_position_id'] ?? null) && $custodian === ($current['custodian_position_id'] ?? null)) {
            return null;
        }
        try {
            PositionSeparation::ensure($owner, $custodian, 'rows');
            RaciDistribution::ensureReassignment($module, (object) $current, $values, 'rows');
        } catch (ValidationException $error) {
            return $error->getMessage();
        }

        return null;
    }

    /** @param array<string,mixed> $row */
    public function write(User $actor, IntakeBatch $batch, array $row): int
    {
        $company = $batch->company_id;
        $module = $row['module'];
        abort_unless($this->permits($actor, $company, $module), 403);
        $values = $row['values'];
        $id = $row['target'];
        $record = $id ? $this->scoped($module, $company)->lockForUpdate()->where('id', $id)->first() : null;
        abort_if($id && ! $record, 409);
        if ($error = $this->error($actor, $company, $module, $values, $record)) {
            throw ValidationException::withMessages(['rows' => $error]);
        }
        if ($module === 'positions') {
            return app(SaveCatalogEntry::class)->execute(CatalogEntryData::validateAndCreate(['type' => 'positions'] + ($record ? ['id' => $id, 'revision' => $record->revision] : []) + $values));
        }
        if ($module === 'controls') {
            return app(ManageControlCatalog::class)->importEdition($actor, ControlEditionData::validateAndCreate($values));
        }
        if ($module === 'legal_obligations') {
            $data = LegalData::validateAndCreate($this->legalValues($company, $values));

            return app(SaveObligation::class)->execute($actor, $data, $id, $company);
        }
        if ($module === 'risks') {
            $risks = app(RiskRegistration::class);
            if (! $record) {
                return $risks->register($actor, RiskData::validateAndCreate(['company_id' => $company] + $values));
            }
            abort_unless($actor->allows('manage', 'risks', $id, $company, 'risks.update'), 403);
            if ($record->name !== $values['name']) {
                $risks->rename($actor, 'risks', $id, new RiskTitleData($values['name'], $record->name));
            }
            if ($record->owner_position_id !== $values['owner_position_id']) {
                $risks->assignOwner($actor, $id, new RiskOwnerData($values['owner_position_id'], $record->owner_position_id));
            }
            foreach ($values['controls'] ?? [] as $control) {
                DB::table('risk_controls')->insertOrIgnore(['risk_id' => $id, 'control_id' => $control]);
            }

            return $id;
        }
        if ($module === 'supplier_services') {
            $supplier = $values['supplier_id'];
            abort_if($record && $record->supplier_id !== $supplier, 409);
            $scope = $record ? ['revision' => $record->revision] : ['company_ids' => [$company]];
            $data = SupplierServiceData::validateAndCreate(Arr::except($values, ['supplier_id']) + $scope);
            app(ManageSupplier::class)->saveService($actor, $supplier, $id, $data);

            return $id ?? $this->scoped($module, $company)->where('supplier_id', $supplier)->where('service', $values['service'])->orderByDesc('id')->value('id');
        }
        $inventory = app(InventoryRegistration::class);
        if (! $record) {
            return $inventory->store($actor, InventoryRecordData::validateAndCreate(['type' => $module, 'company_id' => in_array($module, ['suppliers', 'clients']) ? null : $company] + $values));
        }
        if ($module === 'suppliers') {
            app(ManageSupplier::class)->identify($actor, $id, new SupplierIdentityData($record->revision, $values['legal_name'] ?? $record->legal_name, $values['trade_name'] ?? $record->trade_name));
        } else {
            $changes = Arr::only($values, InventoryPolicy::CORRECTIONS[$module]);
            $inventory->update($actor, new InventoryEditData($module, $id, $record->company_id ?? null, InventoryPolicy::revision($module, $record), $changes));
            $assignments = [];
            foreach (array_keys(InventoryPolicy::positionFields($module)) as $key) {
                if (isset($values[$key]) && $record->{$key} !== $values[$key]) {
                    $assignments[$key] = new InventoryReassignmentData($key, $record->{$key}, $values[$key]);
                }
            }
            if ($module === 'assets' && isset($assignments['owner_position_id'], $assignments['custodian_position_id'])) {
                $inventory->reassignPair($actor, $id, $assignments['owner_position_id'], $assignments['custodian_position_id']);
            } else {
                foreach ($assignments as $assignment) {
                    $inventory->reassign($actor, $module, $id, $assignment);
                }
            }
        }

        return $id;
    }
}
