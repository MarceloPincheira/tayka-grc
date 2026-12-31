<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class GroupDeclarationData extends Data
{
    /** @param list<int|numeric-string> $company_ids */
    public function __construct(
        public string $statement,
        public array $company_ids,
        public ?int $previous_id = null,
        public ?string $group_name = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'previous_id' => 'nullable|integer|min:1',
            'group_name' => 'sometimes|required|string|max:255',
            'statement' => 'required|string|max:4000',
            'company_ids' => 'required|array|list|min:1',
            'company_ids.*' => 'required|integer|min:1|distinct',
        ];
    }
}
