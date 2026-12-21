<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class TranscriptionCorrectionData extends Data
{
    public function __construct(public int $base_revision, public string $markdown) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['base_revision' => 'required|integer|min:1|max:2147483647', 'markdown' => 'required|string'];
    }
}
