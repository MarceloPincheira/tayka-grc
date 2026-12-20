<?php

namespace App\Compliance;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Participants
{
    /** @return Builder<User> */
    public static function eligible(): Builder
    {
        return User::query()->where('active', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereNotIn('id', DB::table('audit_readers as ar')->join('audits as a', 'a.id', 'ar.audit_id')
                ->whereNull('ar.revoked_at')->where('a.ends_on', '>=', today()->toDateString())->select('ar.user_id'));
    }

    public static function require(int $id, string $field = 'owner_id'): void
    {
        if (! self::eligible()->whereKey($id)->exists()) {
            throw ValidationException::withMessages([$field => 'Selecciona una cuenta interna habilitada.']);
        }
    }
}
