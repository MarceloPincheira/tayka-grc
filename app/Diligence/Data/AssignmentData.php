<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class AssignmentData extends Data
{
    public function __construct(public int $owner_position_id, public int $area_id, public string $due_on) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'owner_position_id' => 'required|integer|min:1', 'owner_id' => 'missing',
            'area_id' => 'required|integer|min:1', 'due_on' => 'required|date_format:Y-m-d',
        ];
    }
}
