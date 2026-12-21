<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class ActionData extends Data
{
    public function __construct(
        public string $name,
        public int $company_id,
        public int $owner_position_id,
        public string $due_on,
        public ?string $origin_type = null,
        public ?int $origin_id = null,
        public ?string $effect = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'company_id' => 'required|integer|min:1',
            'owner_position_id' => 'required|integer|min:1',
            'owner_id' => 'missing',
            'due_on' => 'required|date_format:Y-m-d',
            'origin_type' => 'nullable|required_with:origin_id|in:risk,incident,finding,topic',
            'origin_id' => 'nullable|required_with:origin_type|integer|min:1',
            'effect' => 'nullable|string|max:5000',
        ];
    }
}
