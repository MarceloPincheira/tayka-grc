<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class RetentionData extends Data
{
    public function __construct(
        public int $version,
        public string $category,
        public string $starts_on,
        public string $due_on,
        public string $disposition,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'category' => 'required|string|max:255',
            'starts_on' => 'required|date_format:Y-m-d',
            'due_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'disposition' => 'required|string|max:4000',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
