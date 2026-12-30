<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class CorporateGroupData extends Data
{
    public function __construct(
        public string $name,
        public int $revision,
        public ?bool $shared_sgsi = null,
        public ?int $registration_company_id = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'revision' => 'required|integer|min:0',
            'shared_sgsi' => 'sometimes|required|boolean',
            'registration_company_id' => 'required_if:shared_sgsi,true,1|nullable|integer|exists:companies,id',
        ];
    }
}
