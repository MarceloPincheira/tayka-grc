<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class MeasureReviewData extends Data
{
    public function __construct(
        public bool $approved,
        public string $comment,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'approved' => 'required|boolean',
            'comment' => 'required|string|max:4000',
            'reviewer_id' => 'missing',
        ];
    }
}
