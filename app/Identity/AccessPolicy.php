<?php

namespace App\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AccessPolicy
{
    public const ROLES = ['oficial', 'tecnico', 'comite'];

    public const RESOURCES = ['inventory', 'dashboard', 'diligence', 'exchange', 'communication', 'audit_events', 'control', 'document', 'evidence', 'risks', 'actions', 'incidents', 'audits'];

    public const ACTIONS = ['view', 'manage', 'update', 'approve', 'create', 'upload', 'extend'];

    public function administer(User $user): bool
    {
        return $user->enabled() && $user->hasAnyRole(['oficial', 'tecnico', 'arranque']);
    }

    public function canReset(User $actor, User $target): bool
    {
        if (! $this->administer($actor) || $actor->is($target) || ! $target->enabled() || $target->hasRole('arranque')) {
            return false;
        }

        return ! $target->hasAnyRole(self::ROLES) || $actor->hasAnyRole(['oficial', 'arranque']);
    }

    public function allows(User $user, string $action, string $resource, ?int $id, ?int $companyId): bool
    {
        if (! $user->enabled()) {
            return false;
        }
        if ($user->hasRole('oficial')) {
            return true;
        }

        if (DB::table('privilege_requests')->where('user_id', $user->id)->where('resource', $resource)
            ->where('status', 'granted')->whereIn('action', [$action, 'manage'])
            ->where(fn ($q) => $q->whereNull('resource_id')->orWhere('resource_id', $id))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
            ->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->exists()) {
            return true;
        }

        return in_array($resource, ['risks', 'actions', 'incidents', 'audits', 'evidence'], true)
            && DB::table('substitutions')->where('delegate_id', $user->id)
                ->whereIn('holder_id', User::role('oficial')->select('id')->where('active', true)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())))
                ->whereNotNull('approved_at')->whereNull('revoked_at')
                ->where('starts_at', '<=', now())->where('ends_at', '>', now())
                ->whereJsonContains('permissions', $resource)->exists();
    }
}
