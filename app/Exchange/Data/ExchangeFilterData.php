<?php

namespace App\Exchange\Data;

use Spatie\LaravelData\Data;

final class ExchangeFilterData extends Data
{
    public function __construct(public ?int $company = null, public ?int $batch = null) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'company' => 'nullable|integer|min:1',
            'batch' => 'nullable|integer|min:1',
        ];
    }
}
