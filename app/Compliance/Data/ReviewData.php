<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ReviewData extends Data
{
    public function __construct(
        public bool $approved,
        public ?string $comment = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['approved' => 'required|boolean', 'comment' => 'nullable|string|max:4000'];
    }
}
