<?php

namespace App\Compliance\Data;

use App\Compliance\Services\VersionVault;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class EvidenceSubmissionData extends Data
{
    public function __construct(
        public UploadedFile $file,
        public string $valid_until,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'file' => VersionVault::FILE,
            'valid_until' => 'required|date_format:Y-m-d|after_or_equal:today',
        ];
    }
}
