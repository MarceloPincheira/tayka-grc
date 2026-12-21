<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Model;

/** Identidad de la instalación. Las declaraciones conservan su propia versión. */
final class CorporateGroup extends Model
{
    public const GROUP = 1;

    /** @return array{name:?string,revision:int} */
    public static function current(): array
    {
        return self::query()->find(self::GROUP, ['name', 'revision'])?->only('name', 'revision')
            ?? ['name' => null, 'revision' => 0];
    }
}
