<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use phpseclib4\Crypt\RSA;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/**
 * Pest vuelve a enlazar cada cierre al caso de prueba. Conservar el par solo en este proceso.
 *
 * @return array{'passport.private_key': string, 'passport.public_key': string}
 */
function mcpTestKeys(): array
{
    static $keys;
    if (! $keys) {
        $key = RSA::createKey(2048);
        $keys = ['passport.private_key' => (string) $key, 'passport.public_key' => (string) $key->getPublicKey()];
    }

    return $keys;
}

pest()->beforeEach(function () {
    config(mcpTestKeys() + [
        'connector.users' => ['*'],
        'connector.providers' => ['ChatGPT', 'Claude'],
        'connector.categories' => ['controls', 'maturity', 'risks', 'documents', 'evidence'],
    ]);
})->in('Feature/Mcp');

require_once __DIR__.'/Rbac.php';
