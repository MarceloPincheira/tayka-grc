<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class EvidenceEventData extends Data
{
    public function __construct(
        public string $kind,
        public string $note,
        public ?string $date = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'kind' => 'required|in:promise,extension,follow,escalate',
            'note' => 'required|string|max:4000',
            'date' => 'nullable|required_if:kind,promise,extension|date_format:Y-m-d|after:due_on',
        ];
    }
}
