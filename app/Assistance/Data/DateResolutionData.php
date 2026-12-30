<?php

namespace App\Assistance\Data;

use Spatie\LaravelData\Data;

final class DateResolutionData extends Data
{
    public function __construct(public int $source, public string $sha256, public string $choice, public string $reason) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['source' => 'required|integer|min:1', 'sha256' => 'required|string|size:64', 'choice' => 'required|string|max:10', 'reason' => 'required|string|max:1000'];
    }
}
