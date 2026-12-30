<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class SubjectRequestData extends Data
{
    /**
     * @param  list<int|numeric-string>  $activities
     */
    public function __construct(
        public array $activities,
        public string $reference,
        public string $right,
        public int $owner_position_id,
        public string $received_on,
        public string $due_on,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'activities' => 'required|array|list|min:1|max:100',
            'activities.*' => 'required|integer|between:1,2147483647|distinct',
            'reference' => 'required|string|max:100',
            'right' => 'required|string|max:255',
            'owner_position_id' => 'required|integer|between:1,2147483647',
            'received_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'due_on' => 'required|date_format:Y-m-d|after_or_equal:received_on',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
