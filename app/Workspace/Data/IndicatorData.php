<?php

namespace App\Workspace\Data;

use App\Workspace\Queries\IndicatorMetric;
use Spatie\LaravelData\Data;

final class IndicatorData extends Data
{
    public function __construct(
        public int $company_id,
        public string $name,
        public string $kind,
        public ?string $unit = null,
        public ?string $objective = null,
        public ?string $direction = null,
        public ?string $threshold = null,
        public ?string $metric = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer',
            'name' => 'required|string|max:140',
            'kind' => 'required|in:KPI,KRI,OKR',
            'unit' => 'required_without:metric|nullable|string|max:40',
            'metric' => 'nullable|string|in:'.implode(',', array_column(IndicatorMetric::cases(), 'value')),
            'objective' => 'required_if:kind,OKR|nullable|string|max:255',
            'direction' => 'required_with:threshold|nullable|in:min,max',
            'threshold' => 'nullable|numeric|decimal:0,4|between:-99999999999,99999999999',
        ];
    }
}
