<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class ChangeReviewData extends Data
{
    /**
     * @param  list<int|numeric-string>  $actions
     */
    public function __construct(
        public int $version,
        public string $comparison,
        public string $deviations,
        public string $conclusion,
        public array $actions = [],
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'comparison' => 'required|string|max:4000',
            'deviations' => 'required|string|max:4000',
            'conclusion' => 'required|string|max:4000',
            'actions' => 'sometimes|array|list|max:250',
            'actions.*' => 'required|integer|between:1,2147483647|distinct',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
