<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class RiskDecisionData extends Data
{
    public function __construct(
        public string $kind,
        public string $conditions,
        public string $limits,
        public ?string $compensation = null,
        public ?string $review_on = null,
        public ?string $expires_on = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(ValidationContext $context): array
    {
        $expiration = 'nullable|date_format:Y-m-d|after_or_equal:today';
        if (filled($context->payload['review_on'] ?? null)) {
            $expiration .= '|after_or_equal:review_on';
        }

        return [
            'kind' => 'required|in:aceptacion,excepcion',
            'conditions' => 'required|string|max:5000',
            'limits' => 'required|string|max:5000',
            'compensation' => 'required_if:kind,excepcion|nullable|string|max:5000',
            'review_on' => 'required_if:kind,excepcion|nullable|date_format:Y-m-d|after_or_equal:today',
            'expires_on' => $expiration,
        ];
    }
}
