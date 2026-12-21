<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class ProfileThemeData extends Data
{
    public function __construct(public string $theme) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['theme' => ['required', 'string', 'in:system,light,dark']];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['theme.*' => 'Elige Claro, Oscuro o Sistema.'];
    }
}
