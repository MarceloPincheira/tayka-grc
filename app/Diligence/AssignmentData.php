<?php

namespace App\Diligence;

use Spatie\LaravelData\Data;

final class AssignmentData extends Data
{
    public function __construct(public int $owner_id, public int $area_id, public string $due_on) {}

    public static function rules(): array
    {
        return ['owner_id' => 'required|integer|min:1', 'area_id' => 'required|integer|min:1', 'due_on' => 'required|date_format:Y-m-d'];
    }
}
