<?php

namespace App\Identity;

use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class RaciData extends Data
{
    public const TYPES = ['assets', 'suppliers', 'clients'];

    public function __construct(
        public string $type,
        public string $activity,
        public int $resource_id,
        public int $responsible_id,
        public int $accountable_id,
        public int $consulted_id,
        public int $informed_id
    ) {}

    public static function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'activity' => 'required|string|max:255',
            'resource_id' => 'required|integer|min:1',
            'responsible_id' => 'required|integer|exists:people,id',
            'accountable_id' => 'required|integer|exists:people,id',
            'consulted_id' => 'required|integer|exists:people,id',
            'informed_id' => 'required|integer|exists:people,id',
        ];
    }
}
