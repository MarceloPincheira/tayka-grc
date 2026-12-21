<?php

namespace App\Workspace\Data;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class DiscussionData extends Data
{
    public const RESOURCES = ['risks', 'findings', 'controls', 'evidence_requests', 'actions'];

    public function __construct(
        public string $resource,
        public int $object_id,
        public string $body,
        public string $kind,
        public ?string $slack_url = null,
        public ?string $remind_on = null,
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        return [
            'resource' => ['required', Rule::in(self::RESOURCES)],
            'object_id' => 'required|integer|min:1',
            'body' => 'required|string|max:6000',
            'kind' => 'required|in:private,chat,slack',
            'slack_url' => [
                'exclude_unless:kind,slack',
                'required',
                'url:https',
                'max:1500',
                'regex:~^https://[a-z0-9][a-z0-9-]*\.slack\.com/archives/[a-zA-Z0-9]+/p[0-9]+(?:\?[^#\s]*)?$~D',
            ],
            'remind_on' => 'exclude_unless:kind,slack|nullable|date_format:Y-m-d|after_or_equal:today',
        ];
    }
}
