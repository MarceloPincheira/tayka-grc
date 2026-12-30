<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class MeasureLinkData extends Data
{
    public function __construct(public int $decision_id) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['decision_id' => 'required|integer|min:1'];
    }
}
