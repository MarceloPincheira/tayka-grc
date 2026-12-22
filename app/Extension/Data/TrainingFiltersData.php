<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class TrainingFiltersData extends Data
{
    public function __construct(
        public ?int $id = null,
        public ?int $page = null,
        public ?int $year = null,
        public ?string $q = null,
        public ?int $company = null,
        public string $scope = 'all',
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            ...ExtensionFiltersData::rules(),
            'q' => 'nullable|string|max:150',
            'company' => 'nullable|integer|between:1,2147483647',
            'scope' => 'sometimes|string|in:all,mine',
            'person_id' => 'prohibited',
        ];
    }
}
