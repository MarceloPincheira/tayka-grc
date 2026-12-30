<?php

namespace App\Risk\Policies;

use App\Identity\Models\Position;
use App\Identity\Rbac\Catalog;
use App\Models\User;
use App\Risk\Actions\Committee;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AuditReaderPolicy
{
    private const OPEN = ['granted', 'pending', 'verification', 'committee'];

    public static function readOnly(string $code): bool
    {
        return isset(Catalog::operations()[$code]) && (str_ends_with($code, '.view') || str_ends_with($code, '.file'));
    }

    private static function overlapping(Builder $query, CarbonImmutable $starts, ?CarbonImmutable $ends): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $starts->utc()))
            ->when($ends, fn ($q, $end) => $q->where('starts_at', '<', $end->utc()));
    }

    public static function conflictingUsers(CarbonImmutable $starts, ?CarbonImmutable $ends): Builder
    {
        return self::overlapping(DB::table('privilege_requests'), $starts, $ends)
            ->where(fn ($q) => $q->whereNull('replaced_at')->orWhere('replaced_at', '>', $starts->utc()))
            ->where('resource', 'auditor')->whereIn('status', self::OPEN)->select('user_id');
    }

    public static function conflicts(int $userId, CarbonImmutable $starts, ?CarbonImmutable $ends): bool
    {
        return self::conflictingUsers($starts, $ends)->where('user_id', $userId)->exists();
    }

    public static function validateAssignment(User $user, int $company, int $audit, CarbonImmutable $starts, ?CarbonImmutable $ends, ?int $ignoreRequestId = null): void
    {
        $record = DB::table('audits')->where('company_id', $company)->whereNull('closed_at')->sharedLock()->find($audit);
        if (! is_object($record)) {
            throw ValidationException::withMessages(['resource_id' => 'Selecciona una auditoría de la empresa indicada.']);
        }

        if (! $ends || $ends <= $starts || $starts < CarbonImmutable::parse($record->starts_on)
            || $ends > CarbonImmutable::parse($record->ends_on)->addDay()) {
            throw ValidationException::withMessages(['ends_at' => 'El período completo debe quedar dentro de las fechas de la auditoría.']);
        }

        if (! $user->enabled() || RiskPolicy::external($user->id) || self::incompatible($user, $starts, $ends, $ignoreRequestId)) {
            throw ValidationException::withMessages(['user_id' => 'La cuenta tiene un rol, permiso, suplencia o encargo incompatible con la lectura de auditoría.']);
        }
    }

    private static function incompatible(User $user, CarbonImmutable $starts, CarbonImmutable $ends, ?int $ignore = null): bool
    {
        if ($user->roles()->exists() || $user->permissions()->exists()
            || DB::table('document_readers')->where('user_id', $user->id)->whereNull('revoked_at')->exists()
            || DB::table('evidence_requests')->where('owner_id', $user->id)->exists()
            || DB::table('evidence_schedules')->where('owner_id', $user->id)->whereNotNull('next_start')->exists()
            || self::overlapping(DB::table('substitutions'), $starts, $ends)
                ->where('delegate_id', $user->id)->whereNull('revoked_at')->exists()) {
            return true;
        }

        if ($user->person_id && self::overlapping(DB::table('assignments as a'), $starts, $ends)
            ->where('a.person_id', $user->person_id)->where(fn ($q) => $q
            ->whereExists(DB::table('evidence_requests as er')->whereColumn('er.company_id', 'a.company_id')
                ->whereColumn('er.owner_position_id', 'a.position_id'))
            ->orWhereExists(Position::scheduledResponsibilities()->whereColumn('s.company_id', 'a.company_id')
                ->whereColumn('e.owner_position_id', 'a.position_id')))->exists()) {
            return true;
        }

        $readOnly = array_filter(array_keys(Catalog::operations()), self::readOnly(...));

        return self::overlapping(DB::table('privilege_requests'), $starts, $ends)
            ->where(fn ($q) => $q->whereNull('replaced_at')->orWhere('replaced_at', '>', $starts->utc()))
            ->where('user_id', $user->id)->whereIn('status', self::OPEN)
            ->when($ignore, fn ($q) => $q->where('id', '<>', $ignore))
            ->whereNotIn('resource', ['auditor', 'withdrawal'])->whereNotIn('action', ['view', 'remove'])
            ->where(fn ($q) => $q->whereNull('permission_code')->orWhereNotIn('permission_code', $readOnly))
            ->where(fn ($q) => $q->whereNull('profile_version_id')->orWhereExists(
                DB::table('permission_profile_items as i')->whereColumn('i.profile_version_id', 'privilege_requests.profile_version_id')
                    ->whereNotIn('i.code', $readOnly)
            ))->exists();
    }

    /** Un mismo origen y período para la vista, la autorización del OSI y el expediente. */
    public static function admissions(): Builder
    {
        $day = today()->toDateString();
        $internal = DB::table('privilege_requests as p')->join('audits as a', 'a.id', 'p.resource_id')
            ->whereNull('a.closed_at')->whereColumn('a.company_id', 'p.company_id')->where(['p.resource' => 'auditor', 'p.action' => 'grant',
                'p.status' => 'granted', 'p.scope_kind' => 'R', 'p.scope_type' => 'audits'])
            ->where('p.starts_at', '<=', now())->where('p.ends_at', '>', now())
            ->where(fn ($q) => $q->whereNull('p.replaced_at')->orWhere('p.replaced_at', '>', now()))
            ->select(['a.id as audit_id', 'a.starts_on', 'a.ends_on', 'p.user_id', 'p.id as grant_id']);
        $external = DB::table('audit_readers as r')->join('audits as a', 'a.id', 'r.audit_id')
            ->whereNull('a.closed_at')->whereNull('r.revoked_at')->select(['a.id as audit_id', 'a.starts_on', 'a.ends_on', 'r.user_id'])
            ->selectRaw('0 as grant_id');

        return DB::query()->fromSub($internal->unionAll($external), 'readers')
            ->where('starts_on', '<=', $day)->where('ends_on', '>=', $day);
    }

    public static function forget(int $userId): void
    {
        request()->attributes->remove("audit.readers.$userId");
    }

    /** @return array<int,int> Por auditoría, el trámite P06 o cero para certificación externa. */
    private static function grants(int $userId): array
    {
        $attributes = request()->attributes;
        $key = "audit.readers.$userId";
        if ($attributes->has($key)) {
            return $attributes->get($key);
        }
        $grants = self::admissions()->where('user_id', $userId)->pluck('grant_id', 'audit_id')->all();
        if ($attributes->get('audit.session')) {
            $attributes->set($key, $grants);
        }

        return $grants;
    }

    public static function active(int $userId): bool
    {
        return self::grants($userId) !== [];
    }

    public static function grant(int $userId, int $audit): ?int
    {
        return self::grants($userId)[$audit] ?? null;
    }

    public static function checkSession(User $user): void
    {
        $now = now()->toImmutable();
        if (self::incompatible($user, $now, $now->addSecond())) {
            Committee::informOfficers("security.auditor.$user->id.".$now->toDateString(),
                "Revisa las autorizaciones incompatibles de la cuenta de auditoría #$user->id.", '/accesos');
            abort(403, 'Hay autorizaciones incompatibles. Solicita al OSI que revise tus accesos.');
        }
    }
}
