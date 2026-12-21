<?php

use App\Mcp\Services\Connector;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

/**
 * @param  array<string, string|stdClass|array<string, scalar|null>>  $params
 * @return array{
 *     jsonrpc: '2.0', id: int, method: string,
 *     params: array<string, string|stdClass|array<string, scalar|null>>|stdClass
 * }
 */
function mcpMessage(string $method, array $params = []): array
{
    return ['jsonrpc' => '2.0', 'id' => 7, 'method' => $method, 'params' => $params ?: (object) []];
}

function mcpClient(string $name = 'Claude'): Client
{
    $redirect = $name === 'Claude' ? 'https://claude.ai/api/mcp/auth_callback' : 'https://chatgpt.com/connector/oauth/example';

    return app(ClientRepository::class)->createAuthorizationCodeGrantClient($name, [$redirect]);
}

/**
 * Realiza consentimiento y canje con el servidor de esta instalación.
 *
 * @return array{
 *     array{client_id: string, client_secret: string, resource: string},
 *     array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
 * }
 */
function mcpGrant(User $actor, string $name = 'Claude'): array
{
    $client = mcpClient($name);
    $verifier = bin2hex(random_bytes(32));
    $params = [
        'response_type' => 'code', 'client_id' => $client->id, 'redirect_uri' => $client->redirect_uris[0],
        'state' => 'ejemplo-estado', 'scope' => 'mcp:use', 'resource' => Connector::resource(),
        'code_challenge_method' => 'S256',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
    ];
    $nonce = test()->actingAs($actor)->get('/oauth/authorize?'.http_build_query($params))
        ->assertOk()->inertiaProps('nonce');
    $response = test()->post('/oauth/authorize', ['nonce' => $nonce, 'decision' => 'approve'])->assertRedirect();
    parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
    expect($query['state'])->toBe($params['state']);
    $credentials = ['client_id' => $client->id, 'client_secret' => $client->plainSecret, 'resource' => $params['resource']];
    $tokens = test()->post('/oauth/token', $credentials + [
        'grant_type' => 'authorization_code', 'code' => $query['code'], 'code_verifier' => $verifier,
        'redirect_uri' => $params['redirect_uri'],
    ])->assertOk()->json();
    auth()->forgetGuards();

    return [$credentials, $tokens];
}

beforeEach(function () {
    config(['connector.enabled' => true]);
});

it('publica metadatos del recurso canónico y exige Bearer incluso con sesión web', function () {
    $base = rtrim(config('app.url'), '/');
    $this->actingAs(User::factory()->create())->postJson('/mcp', mcpMessage('tools/list'))
        ->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer resource_metadata="'.$base.'/.well-known/oauth-protected-resource/mcp"');
    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()
        ->assertJsonPath('resource', $base.'/mcp')->assertJsonPath('authorization_servers', [$base]);
    $this->getJson('/.well-known/oauth-authorization-server')->assertOk()
        ->assertJsonPath('authorization_endpoint', $base.'/oauth/authorize')
        ->assertJsonPath('issuer', $base)
        ->assertJsonPath('authorization_response_iss_parameter_supported', true)
        ->assertJsonPath('token_endpoint', $base.'/oauth/token')
        ->assertJsonPath('code_challenge_methods_supported', ['S256'])
        ->assertJsonMissingPath('registration_endpoint');
    $this->withToken('invalido')->postJson('/mcp', mcpMessage('tools/list'))->assertUnauthorized();
    $this->postJson('/oauth/register', [])->assertNotFound();
    config(['connector.enabled' => false]);
    $this->postJson('/mcp', mcpMessage('tools/list'))->assertNotFound();
    $this->getJson('/.well-known/oauth-authorization-server')->assertNotFound();
});

it('negocia MCP y publica solo consultas paginadas sin aceptar identidad ni escribir', function () {
    $user = User::factory()->create();
    [, $tokens] = mcpGrant($user, 'ChatGPT');
    $this->withToken($tokens['access_token'])->postJson('/mcp', mcpMessage('initialize', [
        'protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1'],
    ]))->assertOk()->assertJsonPath('result.serverInfo.name', 'Tayka GRC');
    $list = $this->postJson('/mcp', mcpMessage('tools/list'))->assertOk()->json('result.tools');
    expect(array_column($list, 'name'))->toEqualCanonicalizing([
        'consultar_controles', 'consultar_madurez', 'consultar_riesgos', 'consultar_documentos', 'consultar_evidencias',
    ]);
    foreach ($list as $tool) {
        expect($tool['annotations']['readOnlyHint'])->toBeTrue();
        $this->postJson('/mcp', mcpMessage('tools/call', ['name' => $tool['name'], 'arguments' => ['limite' => 1]]))
            ->assertOk()->assertJsonPath('result.structuredContent.items', []);
    }
    foreach ([
        ['actor_id' => 1], ['user_id' => $user->id], ['limite' => 51], ['empresa_id' => -1],
        ['empresa_id' => null], ['empresa_id' => true], ['limite' => '20'], ['despues' => 'texto privado'],
    ] as $invalid) {
        $this->postJson('/mcp', mcpMessage('tools/call', ['name' => 'consultar_riesgos', 'arguments' => $invalid]))
            ->assertOk()->assertJsonPath('result.isError', true);
    }
    $this->postJson('/mcp', mcpMessage('tools/call', ['name' => 'eliminar_riesgo']))->assertStatus(400)->assertJsonStructure(['error']);
    $this->assertDatabaseHas('audit_events', ['event' => 'mcp.query', 'user_id' => $user->id, 'result' => 'ok']);
    $this->assertDatabaseHas('audit_events', ['event' => 'mcp.query.denied', 'user_id' => $user->id, 'result' => 'denied']);
    $events = DB::table('audit_events')->where('event', 'like', 'mcp.%')->pluck('changes')->implode('');
    expect(str_contains($events, 'texto privado') || str_contains($events, $tokens['access_token']))->toBeFalse();
});

it('limita las categorías concedidas y vuelve a comprobar la identidad', function () {
    config(['connector.categories' => ['risks']]);
    $user = User::factory()->create();
    [, $tokens] = mcpGrant($user);
    config(['connector.categories' => ['risks', 'evidence']]);
    $this->withToken($tokens['access_token'])->postJson('/mcp', mcpMessage('tools/list'))
        ->assertJsonCount(1, 'result.tools')->assertJsonPath('result.tools.0.name', 'consultar_riesgos');
    $this->postJson('/mcp', mcpMessage('tools/call', ['name' => 'consultar_evidencias']))->assertStatus(400)->assertJsonStructure(['error']);
    $user->forceFill(['session_version' => 1])->save();
    $this->postJson('/mcp', mcpMessage('tools/list'))->assertUnauthorized();
});

it('solo permite al titular revocar y bloquea tanto el acceso como la renovación', function () {
    [$user, $other] = User::factory()->count(2)->create();
    [$credentials, $tokens] = mcpGrant($user);
    [, $retained] = mcpGrant($user, 'ChatGPT');
    /** @var list<array{id: int, client: string}> $connections */
    $connections = $this->actingAs($user)->get('/perfil')->inertiaProps('connections');
    expect($connections)->toHaveCount(2);
    $id = collect($connections)->firstWhere('client', 'Claude')['id'];
    $this->actingAs($other)->delete('/perfil/conexiones/'.$id)->assertNotFound();
    $this->actingAs($user)->delete('/perfil/conexiones/'.$id)->assertRedirect('/perfil?tab=conexiones');
    $this->assertDatabaseHas('audit_events', ['user_id' => $user->id, 'event' => 'mcp.connection.revoked']);
    $this->post('/oauth/token', $credentials + ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']])->assertStatus(400);
    $this->withToken($tokens['access_token'])->postJson('/mcp', mcpMessage('tools/list'))->assertUnauthorized();
    $this->withToken($retained['access_token'])->postJson('/mcp', mcpMessage('tools/list'))->assertOk();
});

it('limita proveedores, retornos y titulares de la instalación aun con OAuth válido', function () {
    $this->artisan('tayka:mcp-client Claude https://claude.ai.ejemplo.invalid/api/mcp/auth_callback')->assertFailed();
    $this->artisan('tayka:mcp-client ChatGPT https://chatgpt.com/connector/oauth/*')->assertFailed();
    $this->assertDatabaseCount('oauth_clients', 0);
    $this->artisan('tayka:mcp-client Claude https://claude.ai/api/mcp/auth_callback')->assertSuccessful();
    $this->assertDatabaseCount('oauth_clients', 1);
    $user = User::factory()->create();
    [, $tokens] = mcpGrant($user, 'ChatGPT');
    config(['connector.users' => ['0']]);
    $this->withToken($tokens['access_token'])->postJson('/mcp', mcpMessage('tools/list'))->assertUnauthorized();
    config(['connector.users' => ['*'], 'connector.providers' => ['Claude']]);
    $this->postJson('/mcp', mcpMessage('tools/list'))->assertUnauthorized();
});

it('rechaza un token emitido antes de la baja, el vencimiento o el retiro del segundo factor', function (array $change) {
    $user = User::factory()->create();
    [, $tokens] = mcpGrant($user);
    $user->forceFill($change)->save();
    $this->withToken($tokens['access_token'])->postJson('/mcp', mcpMessage('tools/list'))->assertUnauthorized();
})->with([
    [['active' => false]],
    [['expires_at' => '2001-01-01']],
    [['two_factor_confirmed_at' => null]],
]);

it('consulta con los roles web del titular y aplica su retiro sin renovar el token', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $company = DB::table('companies')->insertGetId(['name' => 'Empresa ficticia', 'country' => 'CL']);
    $id = DB::table('risks')->insertGetId([
        'name' => 'Escenario de ejemplo', 'company_id' => $company,
        'owner_position_id' => DB::table('positions')->insertGetId(['name' => 'Cargo de prueba']),
        'asset_id' => DB::table('assets')->insertGetId(['name' => 'Activo', 'company_id' => $company]),
        'threat' => 'Dato privado', 'vulnerability' => 'Detalle privado',
    ]);
    [, $tokens] = mcpGrant($officer);
    $message = mcpMessage('tools/call', ['name' => 'consultar_riesgos', 'arguments' => ['empresa_id' => $company]]);
    $this->withToken($tokens['access_token'])->postJson('/mcp', $message)->assertOk()
        ->assertJsonPath('result.structuredContent.items.0.id', $id)->assertDontSee('privado');
    $officer->removeRole('oficial');
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->postJson('/mcp', $message)->assertOk()->assertJsonPath('result.structuredContent.items', []);
    expect(DB::table('audit_events')->where('event', 'mcp.query')->orderByDesc('id')->value('user_id'))->toBe($officer->id);
});
