<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ControlScopeData extends Data
{
    public function __construct(
        public string $service,
        public string $processes,
        public string $stakeholders,
        public string $needs,
        public string $period_from,
        public string $period_until,
        public ?int $company_id = null,
        public ?int $declaration_id = null,
        public ?int $cis_group = null,
        public ?string $cis_edition = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'nullable|required_without:declaration_id|prohibits:declaration_id|integer|exists:companies,id',
            'declaration_id' => 'nullable|required_without:company_id|integer|min:1',
            'service' => 'required|string|max:255',
            'processes' => 'required|string|max:4000',
            'stakeholders' => 'required|string|max:4000',
            'needs' => 'required|string|max:4000',
            'period_from' => 'required|date_format:Y-m-d',
            'period_until' => 'required|date_format:Y-m-d|after_or_equal:period_from',
            'cis_group' => 'nullable|required_with:cis_edition|integer|between:1,3',
            'cis_edition' => 'nullable|required_with:cis_group|string|max:80',
            'company_ids' => 'missing',
            'author_id' => 'missing',
        ];
    }
}
