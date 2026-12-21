<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ControlEditionData extends Data
{
    public function __construct(
        public string $code,
        public string $name,
        public string $framework,
        public string $edition,
        public ?string $guidance = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'code' => 'required|string|max:80',
            'name' => 'required|string|max:255',
            'framework' => 'required|in:annex,requirement,cis',
            'edition' => 'required|string|max:80',
            'guidance' => 'nullable|string|max:10000|prohibited_unless:framework,annex',
        ];
    }
}
