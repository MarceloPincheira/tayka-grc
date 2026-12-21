<?php

namespace App\Identity\Data;

use App\Identity\Actions\Account;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

final class EnrollmentPasswordData extends Data
{
    public function __construct(#[Hidden] public string $password) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['password' => [...Account::PASSWORD_RULES, 'confirmed']];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.*' => 'Usa al menos 14 caracteres y un máximo de 72 bytes.',
        ];
    }
}
