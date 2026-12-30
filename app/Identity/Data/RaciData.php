<?php

namespace App\Identity\Data;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class RaciData extends Data
{
    public const TYPES = ['assets', 'processes', 'suppliers', 'clients'];

    public function __construct(
        public string $type,
        public string $activity,
        public int $resource_id,
        public int $responsible_position_id,
        public int $accountable_position_id,
        public int $consulted_position_id,
        public int $informed_position_id
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'activity' => 'required|string|max:255',
            'resource_id' => 'required|integer|min:1',
            'responsible_id' => 'missing',
            'responsible_position_id' => 'required|integer|exists:positions,id',
            'accountable_id' => 'missing',
            'accountable_position_id' => 'required|integer|exists:positions,id',
            'consulted_id' => 'missing',
            'consulted_position_id' => 'required|integer|exists:positions,id',
            'informed_id' => 'missing',
            'informed_position_id' => 'required|integer|exists:positions,id',
        ];
    }
}
