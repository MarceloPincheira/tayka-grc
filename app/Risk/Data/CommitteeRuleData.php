<?php

namespace App\Risk\Data;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class CommitteeRuleData extends Data
{
    public const TYPES = ['risk', 'finding', 'control', 'action', 'exception', 'privilege'];

    public function __construct(
        public string $origin_type,
        public int $quorum,
        public int $majority,
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        return ['origin_type' => ['required', Rule::in(self::TYPES)]] + self::thresholds();
    }

    /** @return array<string, string> */
    public static function thresholds(): array
    {
        return [
            'quorum' => 'required|integer|min:1|max:32767',
            'majority' => 'required|integer|min:51|max:100',
        ];
    }
}
