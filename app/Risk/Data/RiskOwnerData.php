<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class RiskOwnerData extends Data
{
    public function __construct(
        public int $owner_position_id,
        public ?int $previous_owner_position_id,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'owner_position_id' => 'required|integer|min:1',
            'previous_owner_position_id' => 'present|nullable|integer|min:1',
            'owner_id' => 'missing',
        ];
    }
}
