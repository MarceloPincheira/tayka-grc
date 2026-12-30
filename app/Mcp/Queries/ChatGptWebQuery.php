<?php

namespace App\Mcp\Queries;

use App\Mcp\Services\Connector;
use App\Models\User;
use Illuminate\Support\Str;

final class ChatGptWebQuery
{
    /** @return array{status:string, url:?string} */
    public static function forUser(User $user): array
    {
        $status = match (true) {
            ! self::supportsRemoteAccess(Connector::issuer()) => 'private',
            ! Connector::enabled(), ! in_array('ChatGPT', config('connector.providers'), true) => 'disabled',
            ! Connector::eligible($user) => 'ineligible',
            ! Connector::registered('ChatGPT') => 'unregistered',
            default => 'available',
        };

        return ['status' => $status, 'url' => $status === 'available' ? Connector::resource() : null];
    }

    // Se valida el origen configurado sin resolver DNS ni contactar al proveedor.
    private static function supportsRemoteAccess(string $origin): bool
    {
        $parts = parse_url($origin);
        if (! filter_var($origin, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
            || ! isset($parts['host']) || ($parts['port'] ?? 443) === 0
            || array_diff(array_keys($parts), ['scheme', 'host', 'port'])) {
            return false;
        }

        $host = strtolower(trim($parts['host'], '[]'));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
        }

        return preg_match('/\.[a-z]{2,}$/D', $host) === 1
            && ! Str::endsWith($host, ['.localhost', '.local', '.internal', '.lan', '.home.arpa', '.test', '.invalid']);
    }
}
