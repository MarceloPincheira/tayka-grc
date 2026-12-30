<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class PrivilegeRequest extends Model
{
    /**
     * @param  Builder<self>  $query
     * @param  list<int>  $userIds
     */
    public function scopeActiveFor(Builder $query, array $userIds): void
    {
        $now = now();
        $query->whereIn('user_id', $userIds)
            ->where('status', 'granted')
            ->where('starts_at', '<=', $now)
            ->where(fn ($end) => $end->whereNull('replaced_at')->orWhere('replaced_at', '>', $now))
            ->where(fn ($end) => $end->whereNull('ends_at')->orWhere('ends_at', '>', $now));
    }
}
