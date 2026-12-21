<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class PersonCorrectionData extends Data
{
    public function __construct(public string $name, public ?string $contact, public string $revision) {}

    /** @return array<string, string|list<string>> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'not_regex:/[\p{Cc}\p{Zl}\p{Zp}]/u'],
            'contact' => ['present', 'nullable', 'string', 'max:255', 'not_regex:/[\p{Cc}\p{Zl}\p{Zp}]/u'],
            'revision' => 'required|string|size:64',
            'id' => 'missing', 'company_id' => 'missing', 'email' => 'missing', 'user_id' => 'missing',
            'password' => 'missing', 'roles' => 'missing', 'terminated_at' => 'missing',
        ];
    }
}
