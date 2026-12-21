<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ScheduleData extends Data
{
    /** @param list<int|numeric-string> $decision_ids */
    public function __construct(
        public int $owner_position_id,
        public string $title,
        public array $decision_ids,
        public string $period_from,
        public string $period_until,
        public string $due_on,
        public int $interval_days,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'owner_position_id' => 'required|integer|min:1', 'owner_id' => 'missing',
            'title' => 'required|string|max:255',
            'decision_ids' => 'required|array|list|min:1|max:100',
            'decision_ids.*' => 'required|integer|distinct|min:1',
            'period_from' => 'required|date_format:Y-m-d',
            'period_until' => 'required|date_format:Y-m-d|after_or_equal:period_from',
            'due_on' => 'required|date_format:Y-m-d|after_or_equal:period_until',
            'interval_days' => 'required|integer|min:0|max:3650',
        ];
    }
}
