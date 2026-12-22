<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class AttendanceData extends Data
{
    public function __construct(
        public UploadedFile $evidence,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'evidence' => 'required|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
