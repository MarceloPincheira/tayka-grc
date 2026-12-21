<?php

namespace App\Identity\Data;

use App\Identity\Actions\Account;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

final class ProfilePasswordData extends Data
{
    public function __construct(
        #[Hidden] public string $current_password,
        #[Hidden] public string $password,
    ) {}

    /** @return array<string, string|list<string>> */
    public static function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'regex:/\A[^\x00]{1,72}\z/'],
            'password' => Account::PASSWORD_RULES,
            'password_confirmation' => 'required|string|same:password',
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'current_password.*' => 'Escribe tu contraseña actual.',
            'password.*' => 'Usa al menos 14 caracteres y un máximo de 72 bytes.',
            'password_confirmation.*' => 'Las contraseñas no coinciden. Vuelve a escribir la nueva contraseña.',
        ];
    }
}
