<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class DecisionData extends Data
{
    /** @param list<int|numeric-string>|null $company_ids */
    public function __construct(
        public int $scope_id,
        public int $edition_id,
        public bool $applicable,
        public string $justification,
        public int $owner_position_id,
        public ?string $review_on = null,
        public ?int $declaration_id = null,
        public ?array $company_ids = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'scope_id' => 'required|integer|exists:control_scopes,id',
            'declaration_id' => 'nullable|integer|min:1',
            'company_ids' => 'sometimes|required|array|list|min:1',
            'company_ids.*' => 'required|integer|min:1|distinct',
            'edition_id' => 'required|integer|exists:control_editions,id',
            'applicable' => 'required|boolean',
            'justification' => 'required|string|max:4000',
            'owner_position_id' => 'required|integer|min:1',
            'owner_id' => 'missing',
            'review_on' => 'nullable|date_format:Y-m-d',
        ];
    }
}
