<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class DeliveryProfileData extends Data
{
    /**
     * @param  list<string>  $fields
     * @param  list<string>  $exclude_codes
     * @param  list<int|numeric-string>  $exclude_versions
     */
    public function __construct(
        public string $name,
        public array $fields,
        public array $exclude_codes = [],
        public array $exclude_versions = [],
        public ?string $redactions = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'fields' => 'required|array|list|min:1',
            'fields.*' => 'distinct|in:question,answer,controls,files',
            'exclude_codes' => 'array|list|max:500',
            'exclude_codes.*' => 'string|distinct|max:80',
            'exclude_versions' => 'array|list|max:500',
            'exclude_versions.*' => 'integer|distinct',
            'redactions' => 'nullable|string|max:3000',
        ];
    }

    /** @return list<string> */
    public function terms(): array
    {
        $lines = preg_split('/\R/u', $this->redactions ?? '') ?: [];
        $trimmed = array_map('trim', $lines);

        return array_values(array_filter($trimmed, fn ($term) => $term !== ''));
    }
}
