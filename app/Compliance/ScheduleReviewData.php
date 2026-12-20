<?php

namespace App\Compliance;

use Spatie\LaravelData\Data;

final class ScheduleReviewData extends Data
{
    public function __construct(public string $action, public ?int $owner_id = null) {}

    public static function rules(): array
    {
        return [
            'action' => 'required|in:pause,resume',
            'owner_id' => 'required_if:action,resume|nullable|integer|min:1',
        ];
    }
}
