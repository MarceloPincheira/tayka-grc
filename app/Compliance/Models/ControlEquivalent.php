<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;

final class ControlEquivalent extends Model
{
    public $timestamps = false;

    /** @return array{control_id: int, equivalent_id: int} */
    public static function orderedPair(int $first, int $second): array
    {
        return [
            'control_id' => min($first, $second),
            'equivalent_id' => max($first, $second),
        ];
    }

    public static function matches(int $source, int $target): bool
    {
        return $source === $target || self::query()->where(self::orderedPair($source, $target))->exists();
    }
}
