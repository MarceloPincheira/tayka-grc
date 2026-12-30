<?php

namespace App\Assistance\Data;

use Spatie\LaravelData\Data;

final class SelectionData extends Data
{
    /** @param list<int> $rows */
    public function __construct(public string $revision, public array $rows) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['revision' => 'required|string|size:64', 'rows' => 'required|array|list|max:500', 'rows.*' => 'integer|distinct|min:0|max:499'];
    }
}
