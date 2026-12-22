<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class ChangeDecisionData extends Data
{
    public function __construct(
        public int $version,
        public string $decision,
        public string $reason,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'decision' => 'required|string|in:aprobar,rechazar',
            'reason' => 'required|string|max:4000',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
