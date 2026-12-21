<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class InventoryDependencyData extends Data
{
    public function __construct(public string $source, public string $target, public string $reason) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'source' => 'required|string|max:64',
            'target' => 'required|string|max:64|different:source',
            'reason' => 'required|string|max:500',
        ];
    }
}
