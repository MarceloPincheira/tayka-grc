<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passport\ClientRepository;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    config(['connector.enabled' => true, 'connector.categories' => ['risks', 'documents']]);
});

/** @return array{array<string, string>, array<string, string>} */
function mcpAuthorization(): array
{
    $redirect = 'https://claude.ai/api/mcp/auth_callback';
    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('Claude', [$redirect]);
    $verifier = Str::random(64);
    $common = ['client_id' => $client->id, 'redirect_uri' => $redirect, 'resource' => config('app.url').'/mcp'];

    return [
        $common + [
            'response_type' => 'code', 'state' => Str::random(32), 'scope' => 'mcp:use',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ],
        $common + ['grant_type' => 'authorization_code', 'client_secret' => $client->plainSecret, 'code_verifier' => $verifier],
    ];
}

/** @param array<string, string> $params */
function mcpApprovedCode(array $params): string
{
    $nonce = test()->get('/oauth/authorize?'.http_build_query($params))->assertOk()->inertiaProps('nonce');
    $response = test()->post('/oauth/authorize', ['nonce' => $nonce, 'decision' => 'approve'])->assertRedirect();
    $location = $response->headers->get('Location');
    expect($location)->toStartWith($params['redirect_uri'].'?');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($query['state'])->toBe($params['state']);
    expect($query['iss'])->toBe(rtrim(config('app.url'), '/'));

    return $query['code'];
}

it('retoma el consentimiento tras Fortify y el segundo factor, conservando el estado del cliente', function () {
    $user = User::factory()->create();
    [$params] = mcpAuthorization();
    $url = '/oauth/authorize?'.http_build_query($params);
    $this->get($url)->assertRedirect('/login');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
    $this->assertGuest();
    $otp = (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret));
    $return = $this->post('/two-factor-challenge', ['code' => $otp])->assertRedirect()->headers->get('Location');
    $this->get($return)->assertInertia(fn (Assert $page) => $page->component('Identity/McpConsent')
        ->where('client', 'Claude')->where('redirectHost', 'claude.ai')->where('account', $user->email)
        ->where('categories', ['risks', 'documents'])->has('nonce')->has('csrf'));
    $this->assertDatabaseCount('oauth_auth_codes', 0);
});

it('deniega el acceso antes de confirmar el segundo factor', function () {
    [$params] = mcpAuthorization();
    $user = User::factory()->withoutMfa()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/mfa');
    $this->get('/oauth/authorize?'.http_build_query($params))->assertRedirect('/mfa');
    $this->assertDatabaseCount('oauth_auth_codes', 0);
});

it('ofrece volver al consentimiento al terminar la inscripción inicial del autenticador', function () {
    [$params] = mcpAuthorization();
    $user = User::factory()->withoutMfa()->create();
    $this->get('/oauth/authorize?'.http_build_query($params))->assertRedirect('/login');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/mfa');
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $next = $this->postJson('/mfa/confirmar', [
        'code' => (new Google2FA)->getCurrentOtp($key), 'password' => 'Nueva-privada-913', 'password_confirmation' => 'Nueva-privada-913',
    ])->assertOk()->assertJsonCount(8, 'codes')->json('next');
    expect($next)->toStartWith('/oauth/authorize?');
    $this->get($next)->assertInertia(fn (Assert $page) => $page->component('Identity/McpConsent')->where('account', $user->email));
});

it('acepta el cliente confidencial por HTTP Basic y el recurso y alcance únicos por omisión', function () {
    [$params, $form] = mcpAuthorization();
    $this->actingAs(User::factory()->create());
    $basic = base64_encode($form['client_id'].':'.$form['client_secret']);
    unset($params['resource'], $params['scope'], $form['resource'], $form['client_id'], $form['client_secret']);
    $form['code'] = mcpApprovedCode($params);
    $this->withHeader('Authorization', 'Basic '.$basic)->post('/oauth/token', $form)
        ->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
});

it('vincula la aprobación a la cuenta y a las categorías mostradas al titular', function () {
    [$params] = mcpAuthorization();
    $url = '/oauth/authorize?'.http_build_query($params);
    $nonce = $this->actingAs(User::factory()->create())->get($url)->assertOk()->inertiaProps('nonce');
    $this->actingAs(User::factory()->create())->post('/oauth/authorize', ['nonce' => $nonce, 'decision' => 'approve'])->assertForbidden();
    $nonce = $this->get($url)->assertOk()->inertiaProps('nonce');
    config(['connector.categories' => ['risks', 'evidence']]);
    $this->post('/oauth/authorize', ['nonce' => $nonce, 'decision' => 'approve'])->assertForbidden();
    $this->assertDatabaseCount('oauth_auth_codes', 0);
});

it('registra la denegación de una solicitud identificada sin guardar parámetros del cliente', function () {
    [$params] = mcpAuthorization();
    $user = User::factory()->create();
    $params['resource'] = 'https://otro.example/mcp';
    $this->actingAs($user)->get('/oauth/authorize?'.http_build_query($params))->assertBadRequest();
    $event = DB::table('audit_events')->where(['user_id' => $user->id, 'event' => 'mcp.denied'])->sole();
    expect($event->object_id)->toBe($params['client_id']);
    expect($event->result)->toBe('denied');
    expect($event->changes)->not->toContain($params['resource'], $params['state'], $params['code_challenge']);
});

it('invalida una decisión caducada y registra la denegación sin el nonce', function () {
    [$params] = mcpAuthorization();
    $user = User::factory()->create();
    $nonce = $this->actingAs($user)->get('/oauth/authorize?'.http_build_query($params))->assertOk()->inertiaProps('nonce');
    $this->travel(11)->minutes();
    $this->post('/oauth/authorize', ['nonce' => $nonce, 'decision' => 'approve'])->assertForbidden();
    $this->assertDatabaseCount('oauth_auth_codes', 0);
    $event = DB::table('audit_events')->where(['user_id' => $user->id, 'event' => 'mcp.denied'])->sole();
    expect($event->object_id)->toBe($params['client_id']);
    expect($event->changes)->not->toContain($nonce);
});

it('rechaza parámetros OAuth no admitidos sin redirigir a un destino externo', function (array $changes) {
    [$params] = mcpAuthorization();
    $this->actingAs(User::factory()->create())->get('/oauth/authorize?'.http_build_query($changes + $params))
        ->assertBadRequest()->assertHeaderMissing('Location');
    $this->assertDatabaseCount('oauth_auth_codes', 0);
})->with([
    'cliente desconocido' => [['client_id' => 'desconocido']],
    'retorno no exacto' => [['redirect_uri' => 'https://claude.ai/api/mcp/auth_callback/']],
    'retorno con espacios' => [['redirect_uri' => 'https://claude.ai/api/mcp/auth_callback ']],
    'recurso ajeno' => [['resource' => 'https://otro.example/mcp']],
    'concesión implícita' => [['response_type' => 'token']],
    'escritura' => [['scope' => 'mcp:use mcp:write']],
    'sin desafío' => [['code_challenge' => null]],
    'sin S256' => [['code_challenge_method' => 'plain']],
]);

it('cancelar no entrega código y la decisión no puede repetirse', function () {
    [$params] = mcpAuthorization();
    $user = User::factory()->create();
    $nonce = $this->actingAs($user)->get('/oauth/authorize?'.http_build_query($params))->assertOk()->inertiaProps('nonce');
    $location = $this->post('/oauth/authorize', ['nonce' => $nonce, 'decision' => 'deny'])->assertRedirect()->headers->get('Location');
    expect($location)->toStartWith($params['redirect_uri'].'?')->toContain('error=access_denied', 'state='.$params['state']);
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($query['iss'])->toBe(rtrim(config('app.url'), '/'));
    expect($location)->not->toContain('code=');
    $this->post('/oauth/authorize', ['nonce' => $nonce, 'decision' => 'approve'])->assertForbidden();
    $this->assertDatabaseCount('oauth_auth_codes', 0);
    $this->assertDatabaseHas('audit_events', ['event' => 'mcp.denied', 'user_id' => $user->id, 'result' => 'denied']);
});

it('canjea una vez el código, rota la renovación y exige un nuevo consentimiento aunque haya tokens', function () {
    [$params, $form] = mcpAuthorization();
    $user = User::factory()->create();
    $this->actingAs($user);
    $form['code'] = mcpApprovedCode($params);
    $tokens = $this->post('/oauth/token', $form)->assertOk()->assertJsonPath('token_type', 'Bearer')
        ->assertJsonStructure(['access_token', 'refresh_token', 'expires_in'])->json();
    $this->post('/oauth/token', $form)->assertBadRequest();
    $refresh = ['grant_type' => 'refresh_token', 'client_id' => $params['client_id'], 'client_secret' => $form['client_secret'],
        'resource' => $params['resource'], 'refresh_token' => $tokens['refresh_token']];
    $rotated = $this->post('/oauth/token', $refresh)->assertOk()->json('refresh_token');
    expect($rotated)->toBeString();
    expect($rotated)->not->toBe($tokens['refresh_token']);
    $this->post('/oauth/token', $refresh)->assertBadRequest();
    $this->get('/oauth/authorize?'.http_build_query($params))->assertInertia(fn (Assert $page) => $page->component('Identity/McpConsent'));
    $user->increment('session_version');
    $this->post('/oauth/token', ['refresh_token' => $rotated] + $refresh)->assertBadRequest()
        ->assertJsonPath('error', 'invalid_grant')->assertDontSee('access_token')->assertDontSee('refresh_token');
    expect(DB::table('audit_events')->get()->toJson())->not->toContain($form['code'], $form['client_secret'], $tokens['access_token'], $rotated);
});

it('impide el canje fuera de la concesión y la conexión autorizadas', function (array $changes) {
    [$params, $form] = mcpAuthorization();
    $this->actingAs(User::factory()->create());
    $form['code'] = mcpApprovedCode($params);
    $this->post('/oauth/token', $changes + $form)->assertBadRequest()->assertJsonMissingPath('access_token');
    $this->assertDatabaseCount('oauth_access_tokens', 0);
})->with([
    'verificador diferente' => [['code_verifier' => str_repeat('v', 64)]],
    'sin verificador' => [['code_verifier' => null]],
    'recurso distinto' => [['resource' => 'https://otro.example/mcp']],
    'otra devolución' => [['redirect_uri' => 'https://otro.example/callback']],
    'sin delegación' => [['grant_type' => 'client_credentials']],
]);

it('revocar un código pendiente conserva el del otro titular del mismo cliente', function () {
    [$params, $form] = mcpAuthorization();
    [$first, $second] = User::factory()->count(2)->create();
    $this->actingAs($first);
    $firstCode = mcpApprovedCode($params);
    $this->actingAs($second);
    $secondCode = mcpApprovedCode($params);
    $id = DB::table('mcp_connections')->where('user_id', $first->id)->value('id');
    $this->actingAs($first)->delete('/perfil/conexiones/'.$id)->assertRedirect();
    $this->post('/oauth/token', $form + ['code' => $firstCode])->assertBadRequest();
    $this->post('/oauth/token', $form + ['code' => $secondCode])->assertOk()->assertJsonStructure(['access_token']);
    $this->assertDatabaseMissing('oauth_access_tokens', ['user_id' => $first->id]);
    $this->assertDatabaseHas('oauth_access_tokens', ['user_id' => $second->id, 'revoked' => false]);
});
