<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class CompanyRegistrationData extends Data
{
    public function __construct(public string $name, public string $country) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:companies',
            'country' => 'required|string|max:255',
        ];
    }
}
