<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Model;

/** Identidad de la instalación. Las declaraciones conservan su propia versión. */
final class CorporateGroup extends Model
{
    public const GROUP = 1;

    /** @return array{name:?string,revision:int,registration_company_id:?int} */
    public static function current(): array
    {
        return self::query()->find(self::GROUP)?->only('name', 'revision', 'registration_company_id')
            ?? ['name' => null, 'revision' => 0, 'registration_company_id' => null];
    }

    /** @return array{name:string,company_id:int}|null */
    public static function sharedSgsi(): ?array
    {
        $group = self::current();
        if ($group['registration_company_id'] === null || $group['name'] === null) {
            return null;
        }

        return ['name' => $group['name'], 'company_id' => $group['registration_company_id']];
    }
}
