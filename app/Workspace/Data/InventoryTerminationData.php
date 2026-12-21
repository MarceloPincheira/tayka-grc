<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class InventoryTerminationData extends Data
{
    public function __construct(public string $ends_on) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['ends_on' => 'required|date_format:Y-m-d'];
    }
}
