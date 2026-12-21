<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class LegalData extends Data
{
    public function __construct(
        public int $decision_id,
        public string $regulation,
        public string $article,
        public string $duty,
        public int $owner_position_id,
        public string $valid_from,
        public string $valid_until,
        public string $status,
        public ?int $version_id = null,
        public bool $clear_version = false,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'decision_id' => 'required|integer|exists:control_decisions,id',
            'regulation' => 'required|string|max:255',
            'article' => 'required|string|max:255',
            'duty' => 'required|string|max:4000',
            'owner_position_id' => 'required|integer|min:1',
            'owner_id' => 'missing',
            'valid_from' => 'required|date_format:Y-m-d',
            'valid_until' => 'required|date_format:Y-m-d|after_or_equal:valid_from',
            'version_id' => 'nullable|integer|prohibited_if:clear_version,true,1',
            'clear_version' => 'sometimes|boolean',
            'status' => 'required|in:pending,compliant,partial,non_compliant',
        ];
    }
}
