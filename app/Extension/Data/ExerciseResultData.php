<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class ExerciseResultData extends Data
{
    /**
     * @param  list<int|numeric-string>  $actions
     */
    public function __construct(
        public int $elapsed,
        public int $loss,
        public string $participants,
        public string $result,
        public UploadedFile $evidence,
        public array $actions = [],
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'elapsed' => 'required|integer|between:0,2147483647',
            'loss' => 'required|integer|between:0,2147483647',
            'participants' => 'required|string|max:4000',
            'result' => 'required|string|max:4000',
            'evidence' => 'required|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actions' => 'sometimes|array|list|max:250',
            'actions.*' => 'required|integer|between:1,2147483647|distinct',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
