<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class AssignmentData extends Data
{
    public function __construct(
        public int $company_id,
        public int $person_id,
        public int $area_id,
        public int $position_id,
        public int $function_id,
        public ?int $replaces_id = null,
        public ?string $starts_at = null,
        public ?string $ends_at = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer|exists:companies,id',
            'person_id' => 'required|integer|exists:people,id',
            'area_id' => 'required|integer|exists:areas,id',
            'position_id' => 'required|integer|exists:positions,id',
            'function_id' => 'required|integer|exists:functions,id',
            'replaces_id' => 'nullable|integer|exists:assignments,id',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
        ];
    }
}
