<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string|null $duties
 * @property int $revision
 */
final class CatalogEntry extends Model
{
    public const TYPES = ['areas', 'positions', 'functions'];

    public $timestamps = false;

    /** @return Builder<self> */
    public static function forType(string $type): Builder
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        return (new self)->setTable($type)->newQuery();
    }
}
