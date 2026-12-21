<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class InventoryEvidenceData extends Data
{
    public function __construct(public int $version_id) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['version_id' => 'required|integer|min:1'];
    }
}
