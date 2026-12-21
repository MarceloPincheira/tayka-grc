<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class RiskReviewData extends Data
{
    public function __construct(
        public string $strategy,
        public string $justification,
        public int $inherent_id,
        public int $residual_id,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'strategy' => 'required|in:reduce,avoid,transfer,accept',
            'justification' => 'required|string|max:5000',
            'inherent_id' => 'required|integer|min:1',
            'residual_id' => 'required|integer|min:1',
        ];
    }
}
