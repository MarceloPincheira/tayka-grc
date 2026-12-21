<?php

namespace App\Mcp\OAuth\Data;

use App\Mcp\Services\Connector;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class AuthorizationData extends Data
{
    public function __construct(
        public string $client_id,
        public string $redirect_uri,
        public string $response_type,
        public string $code_challenge,
        public string $code_challenge_method,
        public string $resource,
        public string $scope,
        public ?string $state = null,
    ) {}

    /** @return array<string, list<string|In>> */
    public static function rules(): array
    {
        return [
            'client_id' => ['required', 'uuid'],
            'redirect_uri' => ['required', 'string', 'max:2048'],
            'response_type' => ['required', 'string', 'in:code'],
            'code_challenge' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{43}\z/'],
            'code_challenge_method' => ['required', 'string', 'in:S256'],
            'resource' => ['required', 'string', Rule::in([Connector::resource()])],
            'scope' => ['required', 'string', 'in:mcp:use'],
            'state' => ['nullable', 'string', 'max:4096'],
        ];
    }
}
