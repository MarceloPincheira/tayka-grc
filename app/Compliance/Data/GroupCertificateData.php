<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class GroupCertificateData extends Data
{
    public function __construct(
        public string $certificate_reference,
        public string $certifier,
        public string $certified_on,
        public string $valid_until,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'certificate_reference' => 'required|string|max:255',
            'certifier' => 'required|string|max:255',
            'certified_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'valid_until' => 'required|date_format:Y-m-d|after_or_equal:certified_on',
        ];
    }
}
