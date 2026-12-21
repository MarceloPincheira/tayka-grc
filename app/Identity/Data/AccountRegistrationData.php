<?php

namespace App\Identity\Data;

use App\Identity\Actions\Account;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

final class AccountRegistrationData extends Data
{
    public function __construct(public string $email, #[Hidden] public string $password) {}

    /** @return array<string, string|list<string>> */
    public static function rules(): array
    {
        return [
            'email' => 'required|email|max:255|unique:users',
            'password' => Account::PASSWORD_RULES,
        ];
    }
}
