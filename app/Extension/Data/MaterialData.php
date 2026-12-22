<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class MaterialData extends Data
{
    public function __construct(
        public int $version,
        public string $material,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'material' => 'required|string|max:50000',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
