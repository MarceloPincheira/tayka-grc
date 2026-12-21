<?php

namespace App\Mcp\OAuth\Data;

use App\Mcp\Services\Connector;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class TokenData extends Data
{
    public function __construct(
        public string $client_id,
        public string $grant_type,
        public string $resource,
        public string $scope,
        public ?string $redirect_uri = null,
    ) {}

    /** @return array<string, list<string|In>> */
    public static function rules(): array
    {
        return [
            'client_id' => ['required', 'uuid'],
            'grant_type' => ['required', 'string', 'in:authorization_code,refresh_token'],
            'resource' => ['required', 'string', Rule::in([Connector::resource()])],
            'scope' => ['required', 'string', 'in:mcp:use'],
            'redirect_uri' => ['nullable', 'required_if:grant_type,authorization_code', 'string', 'max:2048'],
        ];
    }
}
