<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class ResponseData extends Data
{
    /**
     * @param  list<int|numeric-string>  $versions
     * @param  list<int|numeric-string>  $controls
     */
    public function __construct(
        public string $answer,
        public ?string $metric = null,
        public ?string $value = null,
        public array $versions = [],
        public array $controls = [],
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'answer' => 'required|string|max:20000',
            'metric' => 'nullable|required_with:value|string|max:255',
            'value' => 'nullable|required_with:metric|string|max:255',
            'versions' => 'array|list|max:100', 'versions.*' => 'integer|distinct|min:1',
            'controls' => 'array|list|max:100', 'controls.*' => 'integer|distinct|min:1',
        ];
    }
}
