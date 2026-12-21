<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class MeasureRunData extends Data
{
    /** @param list<'pass'|'fail'> $results */
    public function __construct(
        public int $decision_id,
        public int $version_id,
        public string $performed_on,
        public array $results,
        public string $notes,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'decision_id' => 'required|integer|min:1',
            'version_id' => 'required|integer|min:1',
            'performed_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'results' => 'required|array|list|min:1|max:100',
            'results.*' => 'required|string|in:pass,fail',
            'notes' => 'required|string|max:4000',
            'author_id' => 'missing',
        ];
    }
}
