<?php

namespace App\Compliance;

use Spatie\LaravelData\Data;

final class AssessmentData extends Data
{
    public function __construct(
        public int $owner_position_id,
        public bool $implemented,
        public string $measure,
        public string $justification,
        public ?int $current_level = null,
        public ?int $target_level = null,
        public ?int $document_version_id = null,
        public ?int $version_id = null,
    ) {}

    public static function rules(): array
    {
        return [
            'owner_position_id' => 'required|integer|min:1', 'owner_id' => 'missing',
            'implemented' => 'required|boolean',
            'measure' => 'required|string|max:4000', 'justification' => 'required|string|max:4000',
            'current_level' => 'nullable|required_with:target_level|integer|between:0,5',
            'target_level' => 'nullable|required_with:current_level|integer|between:0,5',
            'document_version_id' => 'nullable|integer', 'version_id' => 'nullable|required_with:current_level|integer',
        ];
    }
}
