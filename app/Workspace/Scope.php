<?php

namespace App\Workspace;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class Scope
{
    /** Permisos funcionales con alcance de empresa, independientes del vínculo laboral. */
    public static function companies(User $user, string $resource, string $action = 'view'): Collection
    {
        if (! $user->enabled()) {
            return collect();
        }
        $query = DB::table('companies')->orderBy('name');
        if (! $user->hasRole('oficial')) {
            $grants = DB::table('privilege_requests')->where('user_id', $user->id)
                ->where('resource', $resource)->whereNull('resource_id')->where('status', 'granted')
                ->whereIn('action', [$action, 'manage'])->where('starts_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->pluck('company_id');
            if (! $grants->containsStrict(null)) {
                $query->whereIn('id', $grants);
            }
        }

        return $query->get(['id', 'name', 'country']);
    }

    public static function actors(): Collection
    {
        return DB::table('users')->where('active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderBy('name')->get(['id', 'name']);
    }
}
