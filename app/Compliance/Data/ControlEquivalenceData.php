<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ControlEquivalenceData extends Data
{
    public function __construct(
        public int $control_id,
        public int $equivalent_id,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'control_id' => 'required|integer|exists:controls,id',
            'equivalent_id' => 'required|integer|different:control_id|exists:controls,id',
        ];
    }
}
