<?php

namespace App\Identity\Services;

use App\Identity\Data\PrivilegeData;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Policies\PrivilegePolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class GrantTerms
{
    /** @param list<string> $permissions */
    private function __construct(
        public CarbonImmutable $starts,
        public ?CarbonImmutable $ends,
        public array $permissions,
        public string $label,
    ) {}

    public static function check(User $user, PrivilegeData $data, ?int $id = null, bool $preview = false): self
    {
        $role = in_array($data->resource, AccessPolicy::ROLES, true);
        $starts = CarbonImmutable::parse($data->starts_at)->utc()->startOfSecond();
        $ends = $data->ends_at ? CarbonImmutable::parse($data->ends_at)->utc()->startOfSecond() : null;
        self::ensure(! $data->inventory_type, 'inventory_type', 'Elige la operación concreta del inventario.');
        self::ensure($user->enabled() && ! $user->hasRole('arranque'), 'user_id', 'Selecciona una cuenta interna habilitada.');
        self::ensure($data->action === 'remove' || ! PrivilegePolicy::external($user), 'user_id', 'La cuenta tiene acceso de auditor externo.');
        self::ensure(($data->resource === 'profile') === ($data->profile_version_id !== null), 'profile_version_id', 'Elige una versión funcional publicada.');
        self::ensure(($data->resource === 'permission') === ($data->permission_code !== null), 'permission_code', 'Elige una operación configurable.');
        self::ensure($data->resource === 'profile' || ! $data->supersedes_id, 'supersedes_id', 'Solo se admiten reemplazos de perfil.');
        if ($role) {
            self::ensure(! $data->scope_kind && ! $data->company_id && ! $data->resource_id && ! $data->scope_type && ! $data->slack_url && ! $ends && ! $data->starts_at && ! $data->indefinite,
                'resource', 'Los roles son globales, sin filtros ni vigencia temporal.');
            self::ensure($data->group_confirmed, 'group_confirmed', 'Confirma el alcance de todo el grupo.');
            self::ensure($user->hasRole($data->resource) === ($data->action === 'remove'), 'resource', 'La cuenta ya se encuentra en el estado solicitado.');
            self::ensure($data->resource !== 'oficial' || $data->action !== 'remove' || PrivilegePolicy::hasOfficer($user->id), 'resource', 'Habilita un relevo antes de retirar al último OSI.');
            $terms = new self($starts, null, $data->resource === 'oficial' ? Catalog::profiles()['P01']['permissions'] : [], $data->resource === 'oficial' ? 'P01 · OSI' : $data->resource);
        } else {
            self::ensure($data->action === 'grant', 'action', 'Para retirar un permiso, revoca la concesión correspondiente.');
            self::ensure($data->starts_at !== null, 'starts_at', 'Indica cuándo comienza el acceso en UTC.');
            self::ensure(($ends !== null) !== $data->indefinite && (! $ends || ($ends > $starts && $ends->isFuture())), 'ends_at', 'Indica un término posterior al inicio o confirma la vigencia indefinida.');
            $terms = self::functional($user, $data, $id, $starts, $ends);
        }
        if ($data->action === 'grant' && $data->resource !== 'auditor' &&
            ($role || array_filter($terms->permissions, fn ($code) => ! AuditReaderPolicy::readOnly($code)))) {
            self::ensure(! AuditReaderPolicy::conflicts($user->id, $starts, $ends), 'user_id', 'La asignación se superpone con una lectura de auditoría.');
        }
        if (! $preview) {
            $terms->ensureUnique($data, $id);
        }

        return $terms;
    }

    private static function functional(User $user, PrivilegeData $data, ?int $id, CarbonImmutable $starts, ?CarbonImmutable $ends): self
    {
        if ($data->resource === 'auditor') {
            self::ensure($data->scope_kind === 'R' && $data->scope_type === 'audits' && $data->resource_id && $data->company_id, 'resource_id', 'Elige empresa y auditoría para P06.');
            AuditReaderPolicy::validateAssignment($user, (int) $data->company_id, (int) $data->resource_id, $starts, $ends, $id);

            return new self($starts, $ends, Catalog::profiles()['P06']['permissions'], 'P06 · Auditor');
        }
        if ($data->profile_version_id) {
            $version = DB::table('permission_profile_versions')->where('status', 'published')->sharedLock()->find($data->profile_version_id);
            if (! is_object($version)) {
                throw ValidationException::withMessages(['profile_version_id' => 'Esta versión no está disponible. Selecciona una versión publicada.']);
            }
            $codes = ProfileDefinition::codes($version->id);
            ProfileDefinition::validate($codes);
            $label = "$version->name · v$version->number";
        } else {
            $code = (string) $data->permission_code;
            $operation = Catalog::operations()[$code] ?? null;
            if (! $operation || $operation['type'] !== 'Configurable') {
                throw ValidationException::withMessages(['permission_code' => 'Elige una operación configurable.']);
            }
            foreach ($operation['requires'] as $dependency) {
                self::ensure(Permissions::covers($user, $dependency, $data->resource_id, $data->company_id, $starts->toDateTimeString(), $ends?->toDateTimeString()),
                    'permission_code', "Falta el permiso $dependency para el mismo alcance durante toda la vigencia.");
            }
            $codes = [$code];
            $label = $operation['label'];
        }
        self::ensure($data->scope_kind !== null && in_array($data->scope_kind, str_split(ProfileDefinition::scopes($codes)), true), 'scope_kind', 'Elige un alcance compatible con todas las operaciones.');
        self::ensure(($data->scope_kind !== 'G') === ($data->company_id !== null), 'company_id', 'Indica la empresa para un alcance por empresa o registro.');
        if ($data->scope_kind === 'G') {
            self::ensure($data->group_confirmed, 'group_confirmed', 'Confirma el acceso a las empresas presentes y futuras del grupo.');
        }
        if ($data->scope_kind === 'R') {
            self::ensure($data->scope_type === Catalog::root($codes[0]) && $data->resource_id && self::recordExists($data), 'resource_id', 'El registro debe existir y corresponder al tipo y la empresa seleccionados.');
        } else {
            self::ensure(! $data->resource_id && ! $data->scope_type, 'resource_id', 'Elige alcance por registro para indicar un identificador.');
        }

        return new self($starts, $ends, $codes, $label);
    }

    public static function recordExists(PrivilegeData $data): bool
    {
        if ($data->scope_type === 'control') {
            return DB::table('control_decisions as d')->join('control_scopes as s', 's.id', 'd.scope_id')
                ->where('s.company_id', $data->company_id)->where('d.control_id', $data->resource_id)->exists();
        }
        $table = match ($data->scope_type) {
            'document' => 'documents',
            'evidence' => 'evidence_requests',
            'diligence' => 'diligence_questionnaires',
            'continuity' => 'business_analyses',
            'training' => 'training_campaigns',
            'changes' => 'change_requests',
            'privacy' => 'processing_activities',
            'assets', 'services', 'processes', 'contracts', 'integrations', 'risks', 'actions', 'incidents', 'audits' => $data->scope_type,
            default => null,
        };

        return $table && DB::table($table)->where(['id' => $data->resource_id, 'company_id' => $data->company_id])->exists();
    }

    private function ensureUnique(PrivilegeData $data, ?int $id): void
    {
        $scope = ['user_id' => $data->user_id, 'company_id' => $data->company_id, 'resource_id' => $data->resource_id, 'scope_type' => $data->scope_type, 'resource' => $data->resource];
        $matches = DB::table('privilege_requests')->where($scope)->whereIn('status', ['pending', 'committee', 'verification', 'granted'])
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $this->starts))
            ->where(fn ($q) => $q->whereNull('replaced_at')->orWhere('replaced_at', '>', $this->starts))
            ->when($this->ends, fn ($q, $end) => $q->where('starts_at', '<', $end));
        if ($data->supersedes_id) {
            $old = (clone $matches)->where('status', 'granted')->where('starts_at', '<=', $this->starts)
                ->where('starts_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->whereNull('replaced_at')->lockForUpdate()->find($data->supersedes_id);
            self::ensure(is_object($old) && $old->profile_version_id !== $data->profile_version_id &&
                ! DB::table('privilege_requests')->where('supersedes_id', $old->id)
                    ->whereIn('status', ['pending', 'committee', 'verification', 'granted'])
                    ->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 'supersedes_id', 'Elige una concesión activa de otra versión para la misma cuenta y alcance.');
        }
        $duplicate = $matches->where('action', $data->action)->where('permission_code', $data->permission_code)
            ->where('profile_version_id', $data->profile_version_id)->exists();
        self::ensure(! $duplicate, 'resource', 'Ya hay una solicitud o concesión igual en ese período.');
    }

    private static function ensure(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
