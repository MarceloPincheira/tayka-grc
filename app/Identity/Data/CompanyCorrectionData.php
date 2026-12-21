<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class CompanyCorrectionData extends Data
{
    public function __construct(public string $name, public string $country, public string $revision) {}

    /** @return array<string, string|list<string>> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'not_regex:/[\p{Cc}\p{Zl}\p{Zp}]/u'],
            'country' => ['required', 'string', 'max:255', 'not_regex:/[\p{Cc}\p{Zl}\p{Zp}]/u'],
            'revision' => 'required|string|size:64',
            'id' => 'missing',
        ];
    }
}
