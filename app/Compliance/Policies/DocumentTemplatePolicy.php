<?php

namespace App\Compliance\Policies;

use App\Models\User;

final class DocumentTemplatePolicy
{
    public static function manage(User $user): bool
    {
        return $user->enabled() && $user->hasRole('oficial');
    }

    /** @return list<'policy'|'procedure'|'annex'> */
    public static function types(User $user): array
    {
        if (self::manage($user)) {
            return ['policy', 'procedure', 'annex'];
        }

        return $user->allows('manage', 'document') ? ['procedure'] : [];
    }
}
