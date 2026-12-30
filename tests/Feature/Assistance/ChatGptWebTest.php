<?php

use App\Models\User;
use Laravel\Passport\ClientRepository;

beforeEach(function () {
    config([
        'app.url' => 'https://grc.example.org/',
        'connector.enabled' => true,
        'connector.providers' => ['ChatGPT', 'Claude'],
        'connector.users' => ['*'],
        'connector.categories' => ['controls'],
    ]);
    $this->actingAs(User::factory()->create());
});

it('muestra a la persona elegible solo la URL MCP de un cliente válido de ChatGPT', function () {
    $clients = app(ClientRepository::class);
    $clients->createAuthorizationCodeGrantClient('Claude', ['https://claude.ai/api/mcp/auth_callback']);
    $clients->createAuthorizationCodeGrantClient('ChatGPT', ['https://grc.example.org/callback']);
    $page = fn () => $this->get('/asistencia-local')->assertOk()->inertiaProps('chatgptWeb');
    expect($page())->toEqual(['status' => 'unregistered', 'url' => null]);

    $valid = $clients->createAuthorizationCodeGrantClient('ChatGPT', ['https://chatgpt.com/connector/oauth/abc_123']);
    $response = $this->get('/asistencia-local')->assertOk()->assertDontSee($valid->plainSecret)->assertDontSee($valid->id);
    expect($response->inertiaProps('chatgptWeb'))->toEqual([
        'status' => 'available', 'url' => 'https://grc.example.org/mcp',
    ]);

    $valid->revoked = true;
    $valid->save();
    expect($page())->toEqual(['status' => 'unregistered', 'url' => null]);
});

it('oculta el recurso remoto cuando falla la habilitación individual o del conector', function (string $key, mixed $value, string $status) {
    app(ClientRepository::class)->createAuthorizationCodeGrantClient('ChatGPT', ['https://chatgpt.com/connector_platform_oauth_redirect']);
    config([$key => $value]);
    $props = $this->get('/asistencia-local')->assertOk()->inertiaProps('chatgptWeb');
    expect($props)->toEqual(['status' => $status, 'url' => null]);
})->with([
    ['connector.users', ['0'], 'ineligible'],
    ['connector.enabled', false, 'disabled'],
    ['connector.categories', [], 'disabled'],
    ['connector.providers', ['Claude'], 'disabled'],
]);

it('evita recomendar orígenes locales, privados o no canónicos a ChatGPT web', function (string $origin) {
    config(['app.url' => $origin]);
    $props = $this->get('/asistencia-local')->assertOk()->inertiaProps('chatgptWeb');
    expect($props)->toEqual(['status' => 'private', 'url' => null]);
})->with([
    'http://localhost:8080', 'https://localhost', 'https://demo.localhost', 'https://grc',
    'https://intra.local', 'https://grc.internal', 'https://grc.lan', 'https://grc.home.arpa',
    'https://127.0.0.1', 'https://127.1', 'https://192.168.0.1:8443', 'https://[::1]',
    'https://[fd00::1]', 'http://grc.example.org', 'https://grc.example.org/base',
    'https://grc.example.org?test=1', 'https://demo@grc.example.org',
]);
