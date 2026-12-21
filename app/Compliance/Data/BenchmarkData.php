<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class BenchmarkData extends Data
{
    public function __construct(
        public int $asset_id,
        public string $technology,
        public string $profile,
        public string $version,
        public string $tested_on,
        public string $source,
        public string $result,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'asset_id' => 'required|integer|exists:assets,id',
            'technology' => 'required|string|max:255',
            'profile' => 'required|string|max:255',
            'version' => 'required|string|max:255',
            'tested_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'source' => 'required|string|max:255',
            'result' => 'required|in:pass,fail,exception,untested',
        ];
    }
}
