<?php

namespace App\Exchange\Data;

use Spatie\LaravelData\Data;

final class BatchSelectionData extends Data
{
    /** @param list<int|numeric-string> $rows */
    public function __construct(public array $rows, public string $revision) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'rows' => 'required|array|list|min:1|max:1000',
            'rows.*' => 'integer|distinct|min:2|max:1001',
            'revision' => 'required|string|size:64',
        ];
    }

    /** @return list<int> */
    public function numbers(): array
    {
        return array_map('intval', $this->rows);
    }
}
