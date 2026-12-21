<?php

namespace App\Identity\Actions;

use App\Identity\Data\PrivilegeData;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Risk\Actions\Committee;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Privilege
{
    public static function request(User $actor, PrivilegeData $data): int
    {
        if (! app(AccessPolicy::class)->administer($actor)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $data) {
            $user = User::lockForUpdate()->findOrFail($data->user_id);
            if (! $user->enabled() || $user->hasRole('arranque') || ($actor->is($user) && ! $actor->hasRole('oficial'))) {
                throw new AuthorizationException;
            }

            $role = in_array($data->resource, AccessPolicy::ROLES, true);
            $starts = CarbonImmutable::parse($data->starts_at)->utc();
            if ($actor->hasRole('arranque') && (! $role || $data->action !== 'grant')) {
                throw new AuthorizationException;
            }
            if ($data->action !== 'remove' && self::externalAuditor($user)) {
                throw ValidationException::withMessages(['user_id' => 'La cuenta tiene acceso de auditor externo. Elige una cuenta interna.']);
            }
            if ($role !== in_array($data->action, ['grant', 'remove'], true)
                || ($role && ($data->company_id || $data->resource_id || $data->ends_at || $data->starts_at || $data->slack_url))) {
                throw ValidationException::withMessages(['resource' => 'Los roles organizacionales requieren alta o baja sin alcance temporal ni filtro.']);
            }
            if (! $role && ! in_array($data->action, AccessPolicy::actionsFor($data->resource), true)) {
                throw ValidationException::withMessages(['action' => 'Elige una acción disponible para este recurso.']);
            }
            if ($data->company_id && $data->resource === 'audit_events') {
                throw ValidationException::withMessages(['company_id' => 'La bitácora se consulta para todo el grupo.']);
            }
            if ($data->resource_id && (in_array($data->resource, AccessPolicy::COMPANY_ONLY, true) || $data->action === 'create')) {
                throw ValidationException::withMessages(['resource_id' => 'Esta operación no admite un registro individual.']);
            }
            if (! self::validInventoryScope($data)) {
                throw ValidationException::withMessages(['inventory_type' => 'Para consultar un registro de inventario indica su empresa, tipo e identificador.']);
            }
            if ($data->ends_at && CarbonImmutable::parse($data->ends_at)->lte($starts)) {
                throw ValidationException::withMessages(['ends_at' => 'La vigencia debe terminar después de su inicio.']);
            }

            $committee = ! $actor->hasRole('arranque') && ($user->hasRole('oficial') || $data->resource === 'oficial');
            $id = DB::table('privilege_requests')->insertGetId([
                ...$data->toArray(), 'starts_at' => $starts,
                'ends_at' => $data->ends_at ? CarbonImmutable::parse($data->ends_at)->utc() : null,
                'status' => $committee ? 'committee' : 'pending',
                'requested_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($committee) {
                $details = "{$user->name} (#{$user->id}) · {$data->action} {$data->resource} · {$data->reason}";
                $details .= ' · Empresa '.($data->company_id ?? 'todas').' · Registro '.($data->inventory_type ? $data->inventory_type.' ' : '').($data->resource_id ?? 'todos');
                $details .= ' · Desde '.$starts->toDateTimeString().' hasta '.($data->ends_at ?? 'sin vencimiento');
                $topic = Committee::requestPrivilege($id, $details);
                DB::table('privilege_requests')->where('id', $id)->update(['committee_id' => $topic]);
            } else {
                Committee::informOfficers("privilege.$id", "Solicitud de acceso #$id pendiente de revisión.", '/accesos');
            }
            Audit::record('privilege.requested', 'privilege_request', $id, ['user_id' => $user->id, 'committee' => $committee]);

            return $id;
        });
    }

    public static function decide(User $actor, int $id, string $decision, ?string $reason): void
    {
        DB::transaction(function () use ($actor, $id, $decision, $reason) {
            $item = DB::table('privilege_requests')->lockForUpdate()->find($id);
            abort_unless(is_object($item), 404);
            $user = User::lockForUpdate()->findOrFail($item->user_id);
            $bootstrap = $actor->hasRole('arranque') && $actor->enabled();
            $ownBootstrapGrant = $bootstrap && $item->requested_by === $actor->id && $item->action === 'grant';
            $approvedByCommittee = $item->committee_id && $item->status === 'verification'
                && DB::table('committee_topics')->where('id', $item->committee_id)->where('status', 'aprobado')->exists();
            $officer = $actor->enabled() && $actor->hasRole('oficial')
                && ((! $user->hasRole('oficial') && $item->resource !== 'oficial') || $approvedByCommittee);
            if ((! $ownBootstrapGrant && ! $officer) || $actor->is($user) || $item->status === 'committee' || ! $user->enabled()) {
                throw new AuthorizationException;
            }

            $status = match (true) {
                $decision === 'aprobar' && $item->status === 'pending' => $item->slack_url ? 'verification' : 'granted',
                $decision === 'rechazar' && in_array($item->status, ['pending', 'verification'], true) => 'rejected',
                $decision === 'verificar' && $item->status === 'verification' => 'granted',
                $decision === 'revocar' && $item->status === 'granted' && ! in_array($item->resource, AccessPolicy::ROLES, true) => 'revoked',
                default => throw new AuthorizationException,
            };
            self::apply($item, $user, $status, $actor->id, $reason);
        });
    }

    /** Se ejecuta en la misma transacción que cierra la votación. */
    public static function committeeDecision(int $requestId, int $decisionId, bool $approved): void
    {
        $item = DB::table('privilege_requests')->where('committee_id', $decisionId)->lockForUpdate()->find($requestId);
        abort_unless(is_object($item), 409);
        if ($item->status === 'revoked') {
            return;
        }
        abort_unless($item->status === 'committee' && DB::table('committee_topics')->where([
            'id' => $decisionId, 'origin_id' => $requestId, 'origin_type' => 'privilege',
            'status' => $approved ? 'aprobado' : 'rechazado',
        ])->exists(), 409);
        $user = User::lockForUpdate()->findOrFail($item->user_id);
        $status = $approved ? ($item->slack_url ? 'verification' : 'granted') : 'rejected';
        self::apply($item, $user, $user->enabled() ? $status : 'revoked');
    }

    private static function externalAuditor(User $user): bool
    {
        return DB::table('audit_readers')->join('audits', 'audit_id', '=', 'audits.id')
            ->where('user_id', $user->id)->whereNull('revoked_at')->where('ends_on', '>=', today())->exists();
    }

    private static function validInventoryScope(object $item): bool
    {
        if ($item->resource !== 'inventory' || ! $item->resource_id) {
            return $item->inventory_type === null;
        }

        return $item->action === 'view' && $item->company_id && in_array($item->inventory_type, AccessPolicy::INVENTORY_TYPES, true)
            && DB::table($item->inventory_type)->where(['id' => $item->resource_id, 'company_id' => $item->company_id])->exists();
    }

    private static function apply(object $item, User $user, string $status, ?int $by = null, ?string $reason = null): void
    {
        if ($item->ends_at && CarbonImmutable::parse($item->ends_at)->isPast() && in_array($status, ['verification', 'granted'], true)) {
            $status = 'expired';
        }
        if (in_array($status, ['verification', 'granted'], true) && $item->action !== 'remove'
            && (self::externalAuditor($user) || ! self::validInventoryScope($item))) {
            $status = 'revoked';
        }
        if ($status === 'granted' && $item->action === 'grant') {
            $user->assignRole($item->resource);
        }
        if ($status === 'granted' && $item->action === 'remove') {
            $user->removeRole($item->resource);
            DB::table('privilege_requests')->where([
                'user_id' => $user->id, 'resource' => $item->resource, 'action' => 'grant', 'status' => 'granted',
            ])->update(['status' => 'revoked', 'updated_at' => now()]);
        }
        DB::table('privilege_requests')->where('id', $item->id)->update([
            'status' => $status, 'decided_by' => $item->decided_by ?? $by, 'updated_at' => now(),
            'granted_at' => $status === 'granted' ? now() : $item->granted_at,
        ]);
        Audit::record("privilege.$status", 'privilege_request', $item->id, [
            'user_id' => $user->id, 'action' => $item->action, 'resource' => $item->resource,
            'inventory_type' => $item->inventory_type, 'resource_id' => $item->resource_id, 'company_id' => $item->company_id,
            'reason' => $reason, 'committee_id' => $item->committee_id,
        ]);
        Inbox::send($user->id, "privilege.$item->id.$status", "Se actualizó tu solicitud de acceso #$item->id.", '/accesos');
    }
}
