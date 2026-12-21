<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

final class SupplierServiceData extends Data
{
    /** @param list<int|numeric-string>|null $company_ids */
    public function __construct(
        public string $service,
        public int $owner_position_id,
        public ?array $company_ids = null,
        public ?int $revision = null,
        public int|Optional|null $contracting_company_id = new Optional,
        public string|Optional|null $starts_on = new Optional,
        public string|Optional|null $ends_on = new Optional,
        public string|Optional|null $criticality = new Optional,
        public string|Optional|null $evaluation = new Optional,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'service' => 'required|string|max:255',
            'owner_position_id' => 'required|integer|min:1',
            'company_ids' => 'required_without:revision|array|list|min:1',
            'company_ids.*' => 'required|integer|min:1|distinct',
            'contracting_company_id' => 'nullable|integer|min:1',
            'starts_on' => 'nullable|date_format:Y-m-d',
            'ends_on' => 'nullable|date_format:Y-m-d',
            'criticality' => 'nullable|string|max:255',
            'evaluation' => 'nullable|string|max:4000',
            'revision' => 'required_without:company_ids|integer|min:1',
        ];
    }
}
