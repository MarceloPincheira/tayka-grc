<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class GeneratePackageData extends Data
{
    public function __construct(
        public int $profile_id,
        public int $sender_id,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'profile_id' => 'required|integer',
            'sender_id' => 'required|integer',
        ];
    }
}
