<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class AuditFiltersData extends Data
{
    public function __construct(
        public ?string $event = null,
        public ?int $actor = null,
        public ?string $object = null,
        public ?string $type = null,
        public ?string $sort = null,
        public ?string $direction = null,
        public ?int $snapshot = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'event' => 'nullable|string|max:80',
            'actor' => 'nullable|integer',
            'object' => 'nullable|string|max:100',
            'type' => 'nullable|string|max:255',
            'sort' => 'nullable|in:created_at,actor,event,object,result',
            'direction' => 'nullable|in:asc,desc',
            'snapshot' => 'nullable|integer|min:1',
        ];
    }
}
