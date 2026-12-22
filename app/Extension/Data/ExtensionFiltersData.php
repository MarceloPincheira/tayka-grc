<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class ExtensionFiltersData extends Data
{
    public function __construct(
        public ?int $id = null,
        public ?int $case = null,
        public ?int $page = null,
        public ?int $year = null,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'id' => 'nullable|integer|between:1,2147483647',
            'case' => 'nullable|integer|between:1,2147483647',
            'page' => 'nullable|integer|between:1,1000000',
            'year' => 'nullable|integer|between:1900,9999',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
