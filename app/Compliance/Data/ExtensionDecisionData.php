<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class ExtensionDecisionData extends Data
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
        ];
    }
}
