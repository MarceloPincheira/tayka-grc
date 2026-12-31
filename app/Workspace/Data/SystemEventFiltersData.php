<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class SystemEventFiltersData extends Data
{
    public function __construct(
        public ?int $actor = null,
        public ?string $event = null,
        public ?string $type = null,
        public ?string $object = null,
        public ?string $request_id = null,
        public ?string $reason = null,
        public ?string $result = null,
        public ?string $sort = null,
        public ?string $direction = null,
        public ?int $snapshot = null,
        public ?int $page = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'actor' => 'nullable|integer|min:1',
            'event' => 'nullable|string|max:120',
            'type' => 'nullable|string|max:255',
            'object' => 'nullable|string|max:512',
            'request_id' => 'nullable|uuid',
            'reason' => 'nullable|string|max:100|alpha_dash:ascii',
            'result' => 'nullable|in:ok,denied,failed',
            'sort' => 'nullable|in:occurred_at,actor,event,object,result,reason',
            'direction' => 'nullable|in:asc,desc',
            'snapshot' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|between:1,2147483647',
        ];
    }
}
