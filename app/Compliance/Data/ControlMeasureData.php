<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ControlMeasureData extends Data
{
    /**
     * @param  list<string>  $steps
     * @param  list<int|numeric-string>  $decision_ids
     */
    public function __construct(
        public string $name,
        public string $procedure,
        public array $steps,
        public int $owner_position_id,
        public int $interval_days,
        public string $first_due_on,
        public array $decision_ids,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'procedure' => 'required|string|max:10000',
            'steps' => 'required|array|list|min:1|max:100',
            'steps.*' => 'required|string|max:1000',
            'owner_position_id' => 'required|integer|min:1',
            'interval_days' => 'required|integer|between:1,3650',
            'first_due_on' => 'required|date_format:Y-m-d',
            'decision_ids' => 'required|array|list|min:1|max:1000',
            'decision_ids.*' => 'required|integer|distinct|min:1',
        ];
    }
}
