<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class ImpactData extends Data
{
    public function __construct(
        public int $version,
        public string $risks,
        public string $measures,
        public string $residual,
        public string $reason,
        public int $owner_position_id,
        public string $decision,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'risks' => 'required|string|max:4000',
            'measures' => 'required|string|max:4000',
            'residual' => 'required|string|max:4000',
            'reason' => 'required|string|max:4000',
            'owner_position_id' => 'required|integer|between:1,2147483647',
            'decision' => 'required|string|in:aceptar,mitigar,rechazar',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
