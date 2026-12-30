<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class TranscriptionCorrectionData extends Data
{
    public function __construct(
        public int $base_revision,
        public ?string $markdown = null,
        public ?string $editor_json = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(ValidationContext $context): array
    {
        $visual = isset($context->payload['editor_json']);

        return [
            'base_revision' => 'required|integer|min:1|max:2147483647',
            'markdown' => $visual ? 'missing' : 'required|string',
            'editor_json' => $visual ? 'required|string' : 'missing',
        ];
    }
}
