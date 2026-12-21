<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ScheduleReviewData extends Data
{
    public function __construct(public string $action, public ?int $owner_position_id = null) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'action' => 'required|in:pause,resume',
            'owner_position_id' => 'required_if:action,resume|nullable|integer|min:1', 'owner_id' => 'missing',
        ];
    }
}
