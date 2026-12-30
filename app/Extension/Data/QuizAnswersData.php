<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class QuizAnswersData extends Data
{
    /** @param list<int|numeric-string> $answers */
    public function __construct(
        public int $version, public array $answers,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'answers' => 'required|array|list|between:1,10',
            'answers.*' => 'required|integer|between:0,3',
            'score' => 'prohibited',
            'person_id' => 'prohibited',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
