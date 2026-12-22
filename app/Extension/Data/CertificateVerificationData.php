<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class CertificateVerificationData extends Data
{
    public function __construct(public ?string $file_sha256 = null) {}

    /** @return array<string,string|list<string>> */
    public static function rules(): array
    {
        return [
            'file_sha256' => ['sometimes', 'required', 'string', 'regex:/\A[0-9a-fA-F]{64}\z/'],
            'actor_id' => 'prohibited',
            'person_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
