<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class CommitmentData extends Data
{
    public function __construct(
        public string $external_due,
        public ?int $action_id = null,
        public ?string $name = null,
        public ?int $owner_position_id = null,
        public ?string $due_on = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'action_id' => 'nullable|integer|min:1',
            'name' => 'required_without:action_id|nullable|string|max:255',
            'owner_position_id' => 'required_without:action_id|prohibits:action_id|nullable|integer|min:1',
            'owner_id' => 'missing',
            'due_on' => 'required_without:action_id|nullable|date_format:Y-m-d',
            'external_due' => 'required|date_format:Y-m-d',
        ];
    }
}
