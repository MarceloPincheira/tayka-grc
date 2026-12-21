<?php

namespace App\Mcp\OAuth;

use Spatie\LaravelData\Data;

final class ConsentData extends Data
{
    public function __construct(public string $nonce, public string $decision) {}

    public static function rules(): array
    {
        return [
            'nonce' => ['required', 'string', 'size:64'],
            'decision' => ['required', 'string', 'in:approve,deny'],
        ];
    }
}
