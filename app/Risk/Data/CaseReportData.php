<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class CaseReportData extends Data
{
    public function __construct(
        public string $name,
        public int $company_id,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'company_id' => 'required|integer|min:1',
        ];
    }
}
