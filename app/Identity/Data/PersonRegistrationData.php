<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class PersonRegistrationData extends Data
{
    public function __construct(
        public string $name,
        public ?string $contact = null,
        public ?int $company_id = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'contact' => 'nullable|string|max:255',
            'company_id' => 'nullable|integer|exists:companies,id',
        ];
    }
}
