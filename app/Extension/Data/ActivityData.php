<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class ActivityData extends Data
{
    /**
     * @param  list<string>  $categories
     * @param  list<array<string,mixed>>  $purposes
     * @param  list<array<string,mixed>>  $parties
     */
    public function __construct(
        public int $company_id,
        public string $name,
        public int $owner_position_id,
        public string $subjects,
        public array $categories,
        public array $purposes,
        public ?int $version = null,
        public array $parties = [],
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer|between:1,2147483647',
            'name' => 'required|string|max:255',
            'owner_position_id' => 'required|integer|between:1,2147483647',
            'version' => 'nullable|integer|between:1,2147483647',
            'subjects' => 'required|string|max:4000',
            'categories' => 'required|array|list|min:1|max:100',
            'categories.*' => 'required|string|distinct|max:255',
            'purposes' => 'required|array|list|min:1|max:100',
            'purposes.*' => 'required|array:purpose,basis',
            'purposes.*.purpose' => 'required|string|max:4000',
            'purposes.*.basis' => 'required|string|max:4000',
            'parties' => 'sometimes|array|list|max:100',
            'parties.*' => 'required|array:supplier_id,role,starts_on,ends_on',
            'parties.*.supplier_id' => 'required|integer|between:1,2147483647',
            'parties.*.role' => 'required|string|in:encargado,destinatario',
            'parties.*.starts_on' => 'required|date_format:Y-m-d',
            'parties.*.ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:parties.*.starts_on',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
