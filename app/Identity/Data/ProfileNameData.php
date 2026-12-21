<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class ProfileNameData extends Data
{
    public function __construct(public string $name) {}

    public static function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255', 'not_regex:/[\p{Cc}\p{Zl}\p{Zp}]/u']];
    }

    public static function messages(): array
    {
        return ['name.*' => 'Escribe un nombre de hasta 255 caracteres en una sola línea.'];
    }
}
