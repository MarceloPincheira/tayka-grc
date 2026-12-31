<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class InventoryReassignmentData extends Data
{
    public function __construct(public string $field, public ?int $previous_id, public ?int $new_id) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'field' => 'required|string|in:owner_position_id,custodian_position_id',
            'owner_id' => 'missing',
            'custodian_id' => 'missing',
            'previous_id' => 'present|nullable|integer|min:1',
            'new_id' => 'present|nullable|integer|min:1|different:previous_id',
        ];
    }
}
