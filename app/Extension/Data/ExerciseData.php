<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class ExerciseData extends Data
{
    public function __construct(
        public int $plan_id,
        public string $scenario,
        public string $scheduled_on,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'plan_id' => 'required|integer|between:1,2147483647',
            'scenario' => 'required|string|max:4000',
            'scheduled_on' => 'required|date_format:Y-m-d',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
