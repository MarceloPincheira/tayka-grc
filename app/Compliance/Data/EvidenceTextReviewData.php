<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class EvidenceTextReviewData extends Data
{
    public function __construct(public int $revision) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['revision' => 'required|integer|min:1|max:2147483647'];
    }
}
