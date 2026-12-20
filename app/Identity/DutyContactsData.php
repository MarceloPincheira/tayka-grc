<?php

namespace App\Identity;

use Spatie\LaravelData\Data;

class DutyContactsData extends Data
{
    public function __construct(
        public int $primary_id,
        public int $substitute_id,
        public int $escalation_id,
    ) {}

    public static function rules(): array
    {
        return [
            'primary_id' => 'required|integer|min:1',
            'substitute_id' => 'required|integer|min:1',
            'escalation_id' => 'required|integer|min:1',
        ];
    }
}
