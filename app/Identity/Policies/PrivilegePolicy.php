<?php

namespace App\Identity\Policies;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

final class PrivilegePolicy
{
    public static function hasOfficer(?int $except = null): bool
    {
        return User::role('oficial')->where('active', true)
            ->when($except, fn ($query) => $query->whereKeyNot($except))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists();
    }

    public static function bootstrap(User $actor): bool
    {
        return $actor->enabled() && $actor->hasRole('arranque') && ! self::hasOfficer();
    }

    public static function officer(User $actor): bool
    {
        return app(AccessPolicy::class)->isOrganizationOfficer($actor);
    }

    public static function authorize(User $actor, bool $allowBootstrap = false): void
    {
        if (! self::officer($actor) && (! $allowBootstrap || ! self::bootstrap($actor))) {
            throw new AuthorizationException;
        }
    }

    /** Serializa el alta inicial, el relevo de OSI y las decisiones que dependen del rol. */
    public static function lockAuthority(): void
    {
        Role::where('name', 'oficial')->lockForUpdate()->firstOrFail();
    }

    public static function external(User $user): bool
    {
        return DB::table('audit_readers')->join('audits', 'audit_id', '=', 'audits.id')
            ->whereNull('audits.closed_at')->where('user_id', $user->id)->whereNull('revoked_at')->where('ends_on', '>=', today())->exists();
    }
}
