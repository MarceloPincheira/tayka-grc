<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class AssetCodingData extends Data
{
    public function __construct(public string $name, public string $prefix, public bool $active = true) {}

    /** @return array<string, string|list<string>> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:80',
            'prefix' => ['required', 'string', 'regex:/\A[A-Z]{2,6}\z/', 'not_in:ACT'],
            'active' => 'sometimes|boolean',
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'prefix.regex' => 'Usa de dos a seis letras, sin espacios ni guiones.',
            'prefix.not_in' => 'ACT está reservado para los activos sin un tipo reconocido.',
        ];
    }
}
