<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class ChangeStepData extends Data
{
    public function __construct(
        public int $version,
        public string $kind,
        public int $step,
        public string $result,
        public UploadedFile $evidence,
        public ?string $reason = null,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'kind' => 'required|string|in:ejecución,reversión',
            'step' => 'required|integer|between:1,100',
            'result' => 'required|string|max:4000',
            'reason' => 'nullable|string|max:4000|required_if:kind,reversión',
            'evidence' => 'required|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
