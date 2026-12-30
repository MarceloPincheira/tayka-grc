<?php

namespace App\Workspace\Data;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class MeasurementData extends Data
{
    public function __construct(
        public int $indicator_id,
        public string $period,
        public int|float|string|null $value = null,
        public ?string $period_from = null,
    ) {}

    /** @return array<string, string|list<string|Unique>> */
    public static function rules(ValidationContext $context): array
    {
        $automatic = $context->payload['automatic'];

        return [
            'indicator_id' => 'required|integer',
            'period' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
                Rule::unique('measurements')->where('indicator_id', $context->payload['indicator_id']),
            ],
            'period_from' => $automatic ? 'required|date_format:Y-m-d|before_or_equal:period' : 'missing',
            'value' => $automatic ? 'missing' : 'required|numeric|decimal:0,4|between:-99999999999,99999999999',
        ];
    }
}
