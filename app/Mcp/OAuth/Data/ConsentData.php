<?php

namespace App\Mcp\OAuth\Data;

use Spatie\LaravelData\Data;

final class ConsentData extends Data
{
    public function __construct(public string $nonce, public string $decision) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'nonce' => ['required', 'string', 'size:64'],
            'decision' => ['required', 'string', 'in:approve,deny'],
        ];
    }
}
