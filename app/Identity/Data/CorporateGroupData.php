<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class CorporateGroupData extends Data
{
    public function __construct(public string $name, public int $revision) {}

    public static function rules(): array
    {
        return ['name' => 'required|string|max:255', 'revision' => 'required|integer|min:0'];
    }
}
