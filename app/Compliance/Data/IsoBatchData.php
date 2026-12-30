<?php

namespace App\Compliance\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class IsoBatchData extends Data
{
    public function __construct(public UploadedFile $file) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['file' => 'required|file|extensions:json|max:8192'];
    }
}
