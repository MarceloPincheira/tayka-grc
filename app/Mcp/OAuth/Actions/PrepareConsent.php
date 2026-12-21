<?php

namespace App\Mcp\OAuth\Actions;

use App\Mcp\OAuth\Data\AuthorizationData;
use App\Mcp\Services\Connector;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Client;

final class PrepareConsent
{
    /** @return array<string, string|list<string>|null|false> */
    public function execute(User $actor, Session $session, AuthorizationData $data): array
    {
        $client = Connector::client($data->client_id);
        if (! $client || ! in_array($data->redirect_uri, Client::find($data->client_id)->redirect_uris ?? [], true)) {
            throw ValidationException::withMessages(['client_id' => 'invalid_request']);
        }
        abort_unless(Connector::eligible($actor), 403);

        $nonce = Str::random(64);
        $categories = Connector::categories();
        $session->put('mcp.consent', [
            'nonce' => $nonce,
            'user' => $actor->id,
            'version' => $actor->session_version,
            'expires' => now()->addMinutes(10)->timestamp,
            'request' => $data->toArray(),
            'client' => $client,
            'categories' => $categories,
        ]);

        return [
            'client' => $client,
            'account' => $actor->email,
            'categories' => $categories,
            'redirectHost' => parse_url($data->redirect_uri, PHP_URL_HOST),
            'nonce' => $nonce,
            'csrf' => $session->token(),
        ];
    }
}
