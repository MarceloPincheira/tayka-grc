<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ExternalReadingData extends Data
{
    public function __construct(
        public int $person_id,
        public string $proof,
        public string $read_on,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'person_id' => 'required|integer|exists:people,id,terminated_at,NULL|unique:users,person_id',
            'proof' => 'required|string|max:4000',
            'read_on' => 'required|date_format:Y-m-d|before_or_equal:today',
        ];
    }
}
