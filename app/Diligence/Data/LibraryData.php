<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class LibraryData extends Data
{
    public function __construct(public string $scope, public ?int $owner_position_id = null, public bool $assign_pending = false) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'scope' => 'required|in:empresa,corporativo',
            'owner_position_id' => 'required_if:assign_pending,1|nullable|integer|min:1',
            'assign_pending' => 'sometimes|boolean',
            'owner_id' => 'missing',
        ];
    }
}
