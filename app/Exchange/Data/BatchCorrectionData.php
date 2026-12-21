<?php

namespace App\Exchange\Data;

use Spatie\LaravelData\Data;

final class BatchCorrectionData extends Data
{
    /** @param array<string, string|null> $fields */
    public function __construct(public array $fields = [], public ?string $choice = null) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'fields' => 'sometimes|array:'.implode(',', array_keys(TemplateData::FIELDS)),
            'fields.*' => 'nullable|string|max:2000',
            'choice' => 'nullable|string|max:48',
        ];
    }
}
