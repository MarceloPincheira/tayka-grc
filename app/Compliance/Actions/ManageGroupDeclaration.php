<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\GroupCertificateData;
use App\Compliance\Data\GroupDeclarationData;
use App\Compliance\Models\GroupDeclaration;
use App\Compliance\Models\GroupDeclarationCompany;
use App\Identity\Models\CorporateGroup;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageGroupDeclaration
{
    public function create(User $actor, GroupDeclarationData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $base = $this->lockLatest($actor, 'declaration', $data->previous_id);
            $name = $this->requireGroup($data->group_name);
            $companies = DB::table('companies')->whereIntegerInRaw('id', $data->company_ids)
                ->orderBy('id')->sharedLock()->get(['id as company_id', 'name', 'country']);
            if ($companies->count() !== count($data->company_ids)) {
                throw ValidationException::withMessages(['company_ids' => 'Selecciona sociedades existentes y sin repetir.']);
            }
            $snapshots = $companies->map(fn ($company) => (array) $company)->all();
            if ($base && $base->group_name === $name && $base->statement === $data->statement
                && ($base->valid_until === null || $base->valid_until >= today()->toDateString())
                && $base->companies->map(fn ($company) => $company->only('company_id', 'name', 'country'))->all() === $snapshots) {
                throw ValidationException::withMessages(['statement' => 'Esta declaración coincide con la última versión.']);
            }
            $version = ($base->version ?? 0) + 1;
            $id = GroupDeclaration::query()->insertGetId([
                'version' => $version, 'previous_id' => $base?->id, 'group_name' => $name,
                'statement' => $data->statement, 'created_by' => $actor->id, 'created_at' => now(),
            ]);
            GroupDeclarationCompany::query()->insert(array_map(fn ($company) => ['declaration_id' => $id] + $company, $snapshots));
            Audit::record('sgsi.declaration.created', 'sgsi_declaration', $id, [
                'version' => $version, 'previous_id' => $base?->id, 'company_ids' => $companies->pluck('company_id')->all(),
            ]);
        });
    }

    public function requestCertification(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $declaration = $this->lockLatest($actor, 'request', $id);
            $this->requireGroup($declaration->group_name);
            if ($declaration->requested_at !== null) {
                throw ValidationException::withMessages(['requested_at' => 'Ya se registró una solicitud para esta versión.']);
            }
            GroupDeclaration::whereKey($id)->update(['requested_by' => $actor->id, 'requested_at' => now()]);
            Audit::record('sgsi.certification.requested', 'sgsi_declaration', $id, ['version' => $declaration->version]);
        });
    }

    public function recordCertificate(User $actor, int $id, GroupCertificateData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $declaration = $this->lockLatest($actor, 'certify', $id);
            $this->requireGroup($declaration->group_name);
            if ($declaration->requested_at === null) {
                throw ValidationException::withMessages(['requested_at' => 'Registra primero la solicitud de certificación de esta versión.']);
            }
            if ($declaration->certified_on !== null) {
                throw ValidationException::withMessages(['certificate_reference' => 'Esta versión ya tiene un certificado registrado.']);
            }
            if (GroupDeclaration::query()->where('certified_on', '>', $data->certified_on)->exists()) {
                throw ValidationException::withMessages(['certified_on' => 'La nueva emisión no puede ser anterior al último certificado del grupo.']);
            }
            if (GroupDeclaration::query()->where($data->except('valid_until')->toArray())->exists()) {
                throw ValidationException::withMessages(['certificate_reference' => 'Esta emisión ya se registró para otra versión.']);
            }
            GroupDeclaration::whereKey($id)->update($data->toArray() + ['recorded_by' => $actor->id, 'recorded_at' => now()]);
            Audit::record('sgsi.certification.recorded', 'sgsi_declaration', $id, ['version' => $declaration->version] + $data->toArray());
        });
    }

    private function requireGroup(?string $expected): string
    {
        $name = CorporateGroup::lockedName();
        if ($name === null || ($expected !== null && $expected !== $name)) {
            throw ValidationException::withMessages(['group_name' => 'Revisa el grupo en Organización y actualiza la declaración.']);
        }

        return $name;
    }

    /** @return ($expectedId is null ? null : GroupDeclaration) */
    private function lockLatest(User $actor, string $operation, ?int $expectedId): ?GroupDeclaration
    {
        // También serializa dos altas simultáneas cuando aún no hay una primera fila que bloquear.
        DB::statement('LOCK TABLE sgsi_declarations IN SHARE ROW EXCLUSIVE MODE');
        abort_unless($actor->refresh()->allows('manage', 'control', null, null, 'frameworks.'.$operation), 403);
        $latest = GroupDeclaration::query()->orderByDesc('version')->first();
        if ($latest?->id !== $expectedId) {
            throw ValidationException::withMessages(['previous_id' => 'La declaración cambió. Actualiza la vista y revisa la última versión.']);
        }

        return $latest;
    }
}
