<?php

namespace App\Identity\Actions;

use App\Identity\Data\PrivilegeData;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Policies\PrivilegePolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Identity\Services\GrantTerms;
use App\Models\User;
use App\Risk\Actions\Committee;
use App\Risk\Policies\AuditReaderPolicy;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Privilege
{
    private const TERMS = ['user_id', 'resource', 'action', 'reason', 'resource_id', 'company_id', 'starts_at', 'ends_at', 'slack_url',
        'inventory_type', 'profile_version_id', 'permission_code', 'scope_kind', 'scope_type', 'supersedes_id'];

    /** @return array<string,list<string>> */
    public static function preview(User $actor, PrivilegeData $data): array
    {
        PrivilegePolicy::authorize($actor);
        $user = User::findOrFail($data->user_id);
        $terms = GrantTerms::check($user, $data, preview: true);
        $result = ['new' => [], 'repeated' => [], 'conditional' => [], 'blocked' => []];
        foreach ($terms->permissions as $code) {
            $has = $user->hasRole('oficial') && in_array($code, Catalog::profiles()['P01']['permissions'], true)
                || Permissions::covers($user, $code, $data->resource_id, $data->company_id, $terms->starts->toDateTimeString(), $terms->ends?->toDateTimeString());
            $result[$has ? 'repeated' : 'new'][] = $code;
            if (Catalog::operations()[$code]['condition'] !== '') {
                $result['conditional'][] = $code;
            }
        }

        return $result;
    }

    public static function request(User $actor, PrivilegeData $data): int
    {
        return DB::transaction(function () use ($actor, $data) {
            PrivilegePolicy::lockAuthority();
            PrivilegePolicy::authorize($actor->refresh(), true);
            $bootstrap = PrivilegePolicy::bootstrap($actor);
            if ($bootstrap && ($data->resource !== 'oficial' || $data->action !== 'grant' || $actor->id === $data->user_id)) {
                throw new AuthorizationException;
            }
            if ($bootstrap) {
                $data->group_confirmed = true;
            }

            $user = User::lockForUpdate()->findOrFail($data->user_id);
            $terms = GrantTerms::check($user, $data);
            $committee = ! $bootstrap && ($user->hasRole('oficial') || $data->resource === 'oficial');
            $fields = Arr::only($data->toArray(), self::TERMS);
            $fields['starts_at'] = $terms->starts;
            $fields['ends_at'] = $terms->ends;

            return self::submit($actor, $user, $fields, $terms->label, $committee);
        });
    }

    /** @param array<string, mixed> $fields */
    private static function submit(User $actor, User $user, array $fields, string $label, bool $committee): int
    {
        $id = DB::table('privilege_requests')->insertGetId($fields + [
            'status' => $committee ? 'committee' : 'pending',
            'requested_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $item = DB::table('privilege_requests')->find($id);
        abort_unless(is_object($item), 409);
        $topic = null;
        if ($committee) {
            $details = "{$user->name} (#{$user->id}) · ".($item->action === 'remove' ? 'Retiro' : 'Alta')." · $label · {$item->reason}";
            $details .= ' · Empresa '.($item->company_id ?? 'todas').' · Registro '.($item->scope_type ?? '').' '.($item->resource_id ?? 'todos');
            $details .= ' · Desde '.$item->starts_at.' hasta '.($item->ends_at ?? 'sin vencimiento');
            if ($item->supersedes_id) {
                $details .= " · Reemplaza la concesión #$item->supersedes_id.";
            }
            $topic = Committee::requestPrivilege($id, $details);
        } else {
            Committee::informOfficers("privilege.$id", "Solicitud de acceso #$id pendiente de revisión.", '/accesos');
        }
        DB::table('privilege_requests')->where('id', $id)->update(['committee_id' => $topic, 'proposal_hash' => self::fingerprint($item)]);
        Audit::record('privilege.requested', 'privilege_request', $id, ['user_id' => $user->id, 'committee' => $committee,
            'profile_version_id' => $item->profile_version_id, 'permission_code' => $item->permission_code, 'scope_kind' => $item->scope_kind]);

        return $id;
    }

    private static function fingerprint(object $item): string
    {
        return hash('sha256', json_encode(Arr::only((array) $item, [...self::TERMS, 'withdraws_id', 'requested_by']), JSON_THROW_ON_ERROR));
    }

    public static function decide(User $actor, int $id, string $decision, ?string $reason): void
    {
        DB::transaction(function () use ($actor, $id, $decision, $reason) {
            PrivilegePolicy::lockAuthority();
            PrivilegePolicy::authorize($actor->refresh(), true);
            [$user, $item] = self::locked($id);
            $role = in_array($item->resource, AccessPolicy::ROLES, true);
            if (PrivilegePolicy::bootstrap($actor) && ($item->requested_by !== $actor->id || $item->action !== 'grant' || $item->resource !== 'oficial')) {
                throw new AuthorizationException;
            }
            if ($decision === 'revocar' && $item->status === 'granted' && ! $role && $user->hasRole('oficial')) {
                if (DB::table('privilege_requests')->where('withdraws_id', $id)->where('status', 'committee')->exists()) {
                    throw ValidationException::withMessages(['reason' => 'Ya existe un retiro pendiente en el comité.']);
                }
                self::submit($actor, $user, [
                    'user_id' => $user->id, 'resource' => 'withdrawal', 'action' => 'remove', 'reason' => $reason,
                    'starts_at' => now(), 'withdraws_id' => $id, 'company_id' => $item->company_id,
                    'scope_type' => $item->scope_type, 'resource_id' => $item->resource_id,
                ], "Concesión #$id ($item->resource)", true);

                return;
            }
            $agreement = $item->committee_id && $item->status === 'verification' && DB::table('committee_topics')
                ->where(['id' => $item->committee_id, 'origin_type' => 'privilege', 'origin_id' => $id, 'status' => 'aprobado'])->exists();
            if ($actor->is($user) || ! $user->enabled() || $item->status === 'committee' ||
                (! $agreement && ! PrivilegePolicy::bootstrap($actor) && ($user->hasRole('oficial') || $item->resource === 'oficial'))) {
                throw new AuthorizationException;
            }
            $status = match (true) {
                $decision === 'aprobar' && $item->status === 'pending' => $item->slack_url ? 'verification' : 'granted',
                $decision === 'rechazar' && in_array($item->status, ['pending', 'verification'], true) => 'rejected',
                $decision === 'verificar' && $item->status === 'verification' => 'granted',
                $decision === 'revocar' && $item->status === 'granted' && ! $role => 'revoked',
                default => throw new AuthorizationException,
            };
            self::apply($item, $user, $status, $actor->id, $reason);
        });
    }

    /** @return array{User, object} */
    private static function locked(int $id): array
    {
        $target = DB::table('privilege_requests')->where('id', $id)->value('user_id');
        $user = User::lockForUpdate()->findOrFail($target);
        $item = DB::table('privilege_requests')->where('user_id', $user->id)->lockForUpdate()->find($id);
        abort_unless(is_object($item), 404);

        return [$user, $item];
    }

    /** Se ejecuta en la misma transacción que cierra la votación. */
    public static function committeeDecision(int $requestId, int $decisionId, bool $approved): void
    {
        PrivilegePolicy::lockAuthority();
        [$user, $item] = self::locked($requestId);
        if (in_array($item->status, ['revoked', 'review'], true)) {
            return;
        }
        abort_unless($item->committee_id === $decisionId && $item->status === 'committee' && DB::table('committee_topics')->where([
            'id' => $decisionId, 'origin_id' => $requestId, 'origin_type' => 'privilege',
            'status' => $approved ? 'aprobado' : 'rechazado',
        ])->exists(), 409);
        $status = $approved ? ($item->slack_url ? 'verification' : 'granted') : 'rejected';
        try {
            self::apply($item, $user, $user->enabled() ? $status : 'revoked');
        } catch (ValidationException|AuthorizationException) {
            self::apply($item, $user, 'review');
        }
    }

    private static function revalidate(object $item, User $user): void
    {
        if (! $item->proposal_hash || ! hash_equals($item->proposal_hash, self::fingerprint($item))) {
            throw ValidationException::withMessages(['reason' => 'La propuesta cambió o proviene del circuito anterior. Registra otra solicitud.']);
        }
        $requester = User::findOrFail($item->requested_by);
        PrivilegePolicy::authorize($requester, $item->resource === 'oficial' && $item->action === 'grant' && ! $item->committee_id);
        if ($item->resource === 'withdrawal') {
            return;
        }
        $data = PrivilegeData::from(Arr::only((array) $item, self::TERMS));
        $data->group_confirmed = true;
        if (in_array($data->resource, AccessPolicy::ROLES, true)) {
            $data->starts_at = null;
        } else {
            $data->indefinite = ! $data->ends_at;
        }
        GrantTerms::check($user, $data, $item->id);
    }

    private static function apply(object $item, User $user, string $status, ?int $by = null, ?string $reason = null): void
    {
        $role = in_array($item->resource, AccessPolicy::ROLES, true);
        if (in_array($status, ['verification', 'granted'], true)) {
            if ($item->ends_at && CarbonImmutable::parse($item->ends_at)->lte(now())) {
                $status = 'expired';
            } elseif ($item->action !== 'remove' && PrivilegePolicy::external($user)) {
                $status = 'revoked';
            } else {
                self::revalidate($item, $user);
            }
        }
        if ($status === 'granted' && $role && $item->action === 'grant') {
            $user->assignRole($item->resource);
        }
        if ($status === 'granted' && $role && $item->action === 'remove') {
            $user->removeRole($item->resource);
            DB::table('privilege_requests')->where([
                'user_id' => $user->id, 'resource' => $item->resource, 'action' => 'grant', 'status' => 'granted',
            ])->update(['status' => 'revoked', 'updated_at' => now()]);
        }
        if ($status === 'granted' && $item->withdraws_id) {
            $prior = DB::table('privilege_requests')->where(['user_id' => $user->id, 'status' => 'granted'])->lockForUpdate()->find($item->withdraws_id);
            abort_unless(is_object($prior) && ! in_array($prior->resource, AccessPolicy::ROLES, true), 409);
            self::apply($prior, $user, 'revoked', reason: "Acuerdo de retiro #$item->committee_id");
            $status = 'executed';
        }
        if ($status === 'granted' && $item->supersedes_id) {
            DB::table('privilege_requests')->where('id', $item->supersedes_id)
                ->update(['replaced_at' => max($item->starts_at, now()->toDateTimeString()), 'updated_at' => now()]);
        }
        if ($status === 'revoked') {
            if ($item->status === 'granted' && $item->supersedes_id) {
                DB::table('privilege_requests')->where('id', $item->supersedes_id)->where('status', 'granted')
                    ->where('replaced_at', '>', now())->update(['replaced_at' => null, 'updated_at' => now()]);
            }
            DB::table('privilege_requests')->where('supersedes_id', $item->id)->whereIn('status', ['pending', 'verification', 'committee', 'granted'])
                ->where('starts_at', '>', now())->update(['status' => 'revoked', 'updated_at' => now()]);
        }
        DB::table('privilege_requests')->where('id', $item->id)->update([
            'status' => $status, 'decided_by' => $item->decided_by ?? $by, 'updated_at' => now(),
            'granted_at' => $status === 'granted' ? now() : $item->granted_at,
        ]);
        AuditReaderPolicy::forget($user->id);
        Audit::record("privilege.$status", 'privilege_request', $item->id, [
            'user_id' => $user->id, 'action' => $item->action, 'resource' => $item->resource,
            'inventory_type' => $item->inventory_type, 'resource_id' => $item->resource_id, 'company_id' => $item->company_id,
            'scope_type' => $item->scope_type, 'scope_kind' => $item->scope_kind, 'profile_version_id' => $item->profile_version_id,
            'permission_code' => $item->permission_code, 'supersedes_id' => $item->supersedes_id,
            'reason' => $reason, 'committee_id' => $item->committee_id,
        ]);
        Inbox::send($user->id, "privilege.$item->id.$status", "Se actualizó tu solicitud de acceso #$item->id.", '/accesos');
    }
}
