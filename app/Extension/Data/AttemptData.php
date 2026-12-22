<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class AttemptData extends Data
{
    public function __construct(
        public int $score,
        public UploadedFile $evidence,
        public int $version = 1,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'score' => 'required|integer|between:0,100',
            'version' => 'sometimes|integer|between:1,2147483647',
            'evidence' => 'required|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
