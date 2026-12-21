<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class OwnerPositionData extends Data
{
    public function __construct(public int $owner_position_id) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['owner_position_id' => 'required|integer|min:1', 'owner_id' => 'missing'];
    }
}
