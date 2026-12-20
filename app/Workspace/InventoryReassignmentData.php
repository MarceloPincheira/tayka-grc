<?php

namespace App\Workspace;

use Spatie\LaravelData\Data;

final class InventoryReassignmentData extends Data
{
    public function __construct(public string $field, public ?int $previous_id, public int $new_id) {}

    public static function rules(): array
    {
        return [
            'field' => 'required|string|in:owner_id,custodian_id',
            'previous_id' => 'present|nullable|integer|min:1',
            'new_id' => 'required|integer|min:1|different:previous_id',
        ];
    }
}
