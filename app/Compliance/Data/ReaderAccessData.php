<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ReaderAccessData extends Data
{
    public function __construct(
        public int $user_id,
        public bool $enabled,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'user_id' => 'required|integer|exists:users,id,active,true',
            'enabled' => 'required|boolean',
        ];
    }
}
