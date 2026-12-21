<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

final class EvidenceRuleData extends Data
{
    public function __construct(
        public int $company_id,
        public bool $segregation,
        public ?int $scope_id = null,
        public string|Optional|null $extension_role = new Optional,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer|exists:companies,id',
            'segregation' => 'required|boolean',
            'extension_role' => 'required_without:scope_id|nullable|string|not_in:arranque,tecnico|exists:roles,name',
            'scope_id' => 'nullable|integer',
        ];
    }
}
