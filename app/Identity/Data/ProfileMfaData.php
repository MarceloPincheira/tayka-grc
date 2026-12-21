<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

final class ProfileMfaData extends Data
{
    public function __construct(
        #[Hidden] public string $current_password,
        #[Hidden] public ?string $code = null,
        #[Hidden] public ?string $recovery_code = null,
    ) {}

    /** @return array<string, string|list<string>> */
    public static function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'regex:/\A[^\x00]{1,72}\z/'],
            'code' => 'required_without:recovery_code|prohibits:recovery_code|nullable|string|digits:6',
            'recovery_code' => 'required_without:code|nullable|string|max:100',
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'current_password.*' => 'Escribe tu contraseña actual.',
            'code.prohibits' => 'Elige un solo método de verificación.',
            'code.*' => 'Escribe los seis dígitos de tu autenticador actual.',
            'recovery_code.*' => 'Escribe un código de recuperación válido.',
        ];
    }
}
