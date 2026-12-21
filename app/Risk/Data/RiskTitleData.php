<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class RiskTitleData extends Data
{
    public function __construct(public string $name, public string $previous_name) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'previous_name' => 'required|string|max:255',
        ];
    }
}
