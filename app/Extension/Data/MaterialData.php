<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class MaterialData extends Data
{
    /** @param list<array{prompt:string,options:list<string>,correct:int|numeric-string}> $quiz */
    public function __construct(
        public int $version,
        public string $material,
        public ?string $video_url = null,
        public ?UploadedFile $presentation = null,
        public array $quiz = [],
        public bool $remove_presentation = false,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            ...self::contentRules(),
            'remove_presentation' => 'sometimes|boolean',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }

    /** @return array<string,string> */
    public static function contentRules(): array
    {
        return [
            'material' => 'required|string|max:50000',
            'video_url' => 'nullable|string|max:2048|url:https',
            'presentation' => 'nullable|file|max:10240|mimetypes:application/pdf|extensions:pdf',
            'quiz' => 'sometimes|array|list|max:10',
            'quiz.*' => 'required|array:prompt,options,correct',
            'quiz.*.prompt' => 'required|string|max:500',
            'quiz.*.options' => 'required|array|list|between:2,4',
            'quiz.*.options.*' => 'required|string|max:250',
            'quiz.*.correct' => 'required|integer|between:0,3',
        ];
    }
}
