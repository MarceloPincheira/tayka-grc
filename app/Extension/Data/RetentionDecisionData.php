<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class RetentionDecisionData extends Data
{
    public function __construct(
        public string $decision,
        public string $reason,
        public UploadedFile $evidence,
        public ?string $due_on = null,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'decision' => 'required|string|in:realizar,ampliar',
            'reason' => 'required|string|max:4000',
            'due_on' => 'nullable|date_format:Y-m-d|required_if:decision,ampliar|after:today|prohibited_if:decision,realizar',
            'evidence' => 'required|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
