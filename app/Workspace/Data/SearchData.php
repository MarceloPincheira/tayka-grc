<?php

namespace App\Workspace\Data;

use App\Workspace\Queries\SearchQuery;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class SearchData extends Data
{
    public function __construct(
        public string $q,
        public ?string $type = null,
        public ?int $company = null,
        public int $page = 1,
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        return [
            'q' => 'required|string|min:2|max:100',
            'type' => ['nullable', 'string', Rule::in(array_keys(SearchQuery::SOURCES))],
            'company' => 'nullable|integer|min:1',
            'page' => 'sometimes|required|integer|min:1|max:2147483647',
        ];
    }
}
