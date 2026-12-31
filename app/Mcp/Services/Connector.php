<?php

namespace App\Mcp\Services;

use App\Mcp\Models\Connection;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\Client;

final class Connector
{
    public static function enabled(): bool
    {
        return config('connector.enabled') === true && self::categories() !== []
            && (! app()->isProduction() || str_starts_with(self::resource(), 'https://'));
    }

    public static function issuer(): string
    {
        return rtrim(config('app.url'), '/');
    }

    public static function resource(): string
    {
        return self::issuer().'/mcp';
    }

    /** @return list<string> */
    public static function categories(): array
    {
        return array_values(array_unique(array_intersect(config('connector.categories'), [
            'controls', 'maturity', 'risks', 'documents', 'evidence',
        ])));
    }

    public static function eligible(User $user): bool
    {
        $users = config('connector.users');

        return self::enabled() && $user->enabled() && ! AuditReaderPolicy::active($user->id) && $user->hasEnabledTwoFactorAuthentication()
            && ($users === ['*'] || in_array((string) $user->id, $users, true));
    }

    public static function acceptsRedirect(string $name, string $redirect): bool
    {
        return match ($name) {
            'Claude' => $redirect === 'https://claude.ai/api/mcp/auth_callback',
            'ChatGPT' => $redirect === 'https://chatgpt.com/connector_platform_oauth_redirect'
                || preg_match('~\Ahttps://chatgpt\.com/connector/oauth/[a-zA-Z0-9_-]+\z~', $redirect) === 1,
            default => false,
        };
    }

    public static function client(string $id): ?string
    {
        if (! self::enabled() || ! Str::isUuid($id)) {
            return null;
        }
        $client = Client::find($id);

        return $client && self::acceptsClient($client) ? $client->name : null;
    }

    public static function registered(string $provider): bool
    {
        return self::enabled() && Client::query()
            ->where('name', $provider)
            ->where('revoked', false)
            ->cursor()
            ->contains(fn (Client $client) => self::acceptsClient($client));
    }

    private static function acceptsClient(Client $client): bool
    {
        return ! $client->revoked && $client->confidential()
            && in_array($client->name, config('connector.providers'), true)
            && $client->grant_types === ['authorization_code', 'refresh_token']
            && count($client->redirect_uris) === 1
            && self::acceptsRedirect($client->name, $client->redirect_uris[0]);
    }

    public static function access(User $user, string $clientId): ?Connection
    {
        $name = self::client($clientId);
        if (! $name || ! self::eligible($user)) {
            return null;
        }

        $connection = Connection::where([
            'user_id' => $user->id, 'client_id' => $clientId, 'client' => $name,
            'session_version' => $user->session_version, 'resource' => self::resource(),
        ])->first();

        return $connection && $connection->allowedCategories() ? $connection : null;
    }

    /** @param list<string> $categories */
    public static function grant(User $user, string $clientId, array $categories): Connection
    {
        return DB::transaction(function () use ($user, $clientId, $categories) {
            Client::lockForUpdate()->findOrFail($clientId);
            $name = self::client($clientId);
            abort_unless($name && self::eligible($user) && $categories && ! array_diff($categories, self::categories()), 403);
            self::invalidate($user, $clientId);
            $connection = new Connection;
            $connection->user_id = $user->id;
            $connection->client_id = $clientId;
            $connection->client = $name;
            $connection->session_version = $user->session_version;
            $connection->resource = self::resource();
            $connection->categories = $categories;
            $connection->save();
            Audit::record('mcp.connection.granted', 'mcp_connection', $connection->id, [
                'client' => $name, 'categories' => $categories,
            ]);

            return $connection;
        });
    }

    public static function revoke(User $user, int $id): void
    {
        DB::transaction(function () use ($user, $id) {
            $connection = Connection::where('user_id', $user->id)->findOrFail($id);
            Client::lockForUpdate()->findOrFail($connection->client_id);
            // Un consentimiento posterior pudo sustituir esta conexión mientras esperábamos.
            abort_unless(Connection::whereKey($id)->exists(), 404);
            self::invalidate($user, $connection->client_id);
            Audit::record('mcp.connection.revoked', 'mcp_connection', $id, ['client' => $connection->client], 'ok');
        });
    }

    private static function invalidate(User $user, string $clientId): void
    {
        $pair = ['user_id' => $user->id, 'client_id' => $clientId];
        $tokens = DB::table('oauth_access_tokens')->where($pair);
        DB::table('oauth_refresh_tokens')->whereIn('access_token_id', (clone $tokens)->select('id'))->update(['revoked' => true]);
        $tokens->update(['revoked' => true]);
        DB::table('oauth_auth_codes')->where($pair)->update(['revoked' => true]);
        Connection::where($pair)->delete();
    }
}
