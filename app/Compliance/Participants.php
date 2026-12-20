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

    /** @param int|array<int|string, int|string> $ids */
    public static function require(int|array $ids, string $field = 'owner_id'): void
    {
        $accounts = (array) $ids;
        if (! $accounts) {
            return;
        }
        // Comparte el bloqueo de certificación y vuelve a consultar permisos después de adquirirlo.
        User::whereIn('id', $accounts)->orderBy('id')->lockForUpdate()->get(['id']);
        if (self::eligible()->whereIn('id', $accounts)->count() !== count($accounts)) {
            throw ValidationException::withMessages([$field => 'Selecciona una cuenta interna habilitada.']);
        }
    }
}
