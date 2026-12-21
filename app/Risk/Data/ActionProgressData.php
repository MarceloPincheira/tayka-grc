<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class ActionProgressData extends Data
{
    /** @param list<int|numeric-string> $versions */
    public function __construct(
        public int $progress,
        public int $owner_position_id,
        public ?int $previous_owner_position_id,
        public string $due_on,
        public array $versions = [],
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'progress' => 'required|integer|between:0,100',
            'owner_position_id' => 'required|integer|min:1',
            'previous_owner_position_id' => 'present|nullable|integer|min:1',
            'owner_id' => 'missing',
            'due_on' => 'required|date_format:Y-m-d',
            'versions' => 'required_if:progress,100|array|list|max:200',
            'versions.*' => 'integer|distinct|min:1',
        ];
    }
}
