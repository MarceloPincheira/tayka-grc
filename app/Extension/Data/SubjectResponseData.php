<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class SubjectResponseData extends Data
{
    public function __construct(
        public string $resolution,
        public string $reason,
        public string $delivered_on,
        public UploadedFile $evidence,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'resolution' => 'required|string|max:4000',
            'reason' => 'required|string|max:4000',
            'delivered_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'evidence' => 'required|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
