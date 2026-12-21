<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class RiskCycleData extends Data
{
    /** @param list<int|numeric-string> $risk_ids */
    public function __construct(
        public string $name,
        public int $company_id,
        public string $method,
        public string $starts_on,
        public string $ends_on,
        public string $review_on,
        public int $threshold,
        public string $criteria,
        public array $risk_ids,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'company_id' => 'required|integer|min:1',
            'method' => 'required|in:asset,process,simple',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'review_on' => 'required|date_format:Y-m-d|after:ends_on',
            'threshold' => 'required|integer|between:0,100',
            'criteria' => 'required|string|max:5000',
            'risk_ids' => 'required|array|list|min:1|max:500',
            'risk_ids.*' => 'required|integer|min:1|distinct',
        ];
    }
}
