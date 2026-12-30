<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class ReassignmentBatchData extends Data
{
    /** @param list<int> $ids */
    public function __construct(public array $ids, public int $position) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['ids' => 'required|array|list|min:1|max:100', 'ids.*' => 'required|integer|distinct|min:1', 'position' => 'required|integer|min:1'];
    }
}
