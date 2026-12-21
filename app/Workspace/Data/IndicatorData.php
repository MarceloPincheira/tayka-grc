<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class IndicatorData extends Data
{
    public function __construct(
        public int $company_id,
        public string $name,
        public string $kind,
        public string $unit,
        public ?string $objective = null,
        public ?string $direction = null,
        public ?string $threshold = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer',
            'name' => 'required|string|max:140',
            'kind' => 'required|in:KPI,KRI,OKR',
            'unit' => 'required|string|max:40',
            'objective' => 'required_if:kind,OKR|nullable|string|max:255',
            'direction' => 'required_with:threshold|nullable|in:min,max',
            'threshold' => 'nullable|numeric|decimal:0,4|between:-99999999999,99999999999',
        ];
    }
}
