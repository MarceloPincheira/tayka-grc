<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;

it('exige una sesión vigente con segundo factor antes de consultar o modificar el perfil', function () {
    $this->get('/perfil')->assertRedirect('/login');
    $this->patchJson('/perfil/nombre')->assertUnauthorized();
    $this->putJson('/perfil/contrasena')->assertUnauthorized();

    $user = User::factory()->withoutMfa()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/mfa');
    $this->get('/perfil')->assertRedirect('/mfa');
    $this->patch('/perfil/nombre', ['name' => 'Nuevo nombre'])->assertRedirect('/mfa');
    $this->put('/perfil/contrasena')->assertRedirect('/mfa');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name, 'session_version' => 0]);
});

it('comparte solo los roles de la cuenta autenticada aunque se indique otra identidad', function () {
    $actor = User::factory()->create()->assignRole(['tecnico', 'comite']);
    $other = User::factory()->create()->assignRole('oficial');
    $this->actingAs($actor)->get("/perfil?user_id=$other->id&role=oficial")->assertInertia(fn (Page $page) => $page
        ->where('auth.id', $actor->id)
        ->where('auth.roles', fn ($roles) => $roles->sort()->values()->all() === ['comite', 'tecnico'])
        ->missing('profile.roles'));
});

it('actualiza solo el nombre visible de la cuenta y conserva el correo y la ficha de Organización', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Nombre en directorio']);
    $user = User::factory()->create(['name' => 'Nombre anterior', 'person_id' => $person]);
    $this->actingAs($user)->get('/perfil')->assertInertia(fn (Page $page) => $page
        ->component('Identity/Profile')->where('profile', ['name' => $user->name, 'email' => $user->email]));
    $this->patch('/perfil/nombre', ['name' => '  Alba  '])->assertRedirect('/perfil')->assertValid();
    $this->get('/perfil')->assertInertia(fn (Page $page) => $page
        ->where('auth.name', 'Alba')->where('profile.name', 'Alba')->where('profile.email', $user->email));
    $this->assertDatabaseHas('people', ['id' => $person, 'name' => 'Nombre en directorio']);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'person_id' => $person, 'session_version' => 0]);
    $this->assertDatabaseHas('audit_events', ['event' => 'account.name_changed', 'user_id' => $user->id, 'object_id' => (string) $user->id]);
});

it('rechaza nombres vacíos, demasiado largos o con caracteres de control', function (string $name) {
    $user = User::factory()->create();
    $this->actingAs($user)->patchJson('/perfil/nombre', compact('name'))->assertInvalid('name');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.name_changed']);
})->with(['   ', str_repeat('a', 256), "Línea\nsiguiente"]);

it('rechaza identificadores y correo enviados al modificar el perfil incluso para el oficial', function () {
    $user = User::factory()->create()->assignRole('oficial');
    $other = User::factory()->create();
    $foreign = ['id' => $other->id, 'user_id' => $other->id, 'person_id' => 42, 'email' => $other->email];
    $this->actingAs($user)->patchJson('/perfil/nombre', $foreign + ['name' => 'Otro nombre'])->assertInvalid(array_keys($foreign));
    $next = Str::random(32);
    $this->putJson('/perfil/contrasena', $foreign + [
        'current_password' => 'password', 'password' => $next, 'password_confirmation' => $next,
    ])->assertInvalid(array_keys($foreign));
    foreach ([$user, $other] as $actor) {
        $this->assertDatabaseHas('users', ['id' => $actor->id, 'name' => $actor->name, 'email' => $actor->email,
            'password' => $actor->password, 'session_version' => 0]);
    }
});

it('cambia la contraseña, rota la sesión propia y revoca las anteriores sin reiniciar el segundo factor', function () {
    $current = Str::random(32);
    $next = Str::random(32);
    $user = User::factory()->create(['password' => $current])->refresh();
    $other = User::factory()->create();
    $factors = $user->only('two_factor_secret', 'two_factor_confirmed_at', 'two_factor_recovery_codes');
    $this->actingAs($user)->withSession(['identity.version' => 0]);
    $previous = session()->getId();
    $token = session()->token();
    $cookie = config('session.cookie');
    $session = ['payload' => '', 'last_activity' => time()];
    DB::table('sessions')->insert([
        $session + ['id' => 'otra-sesion', 'user_id' => $user->id],
        $session + ['id' => 'otra-cuenta', 'user_id' => $other->id],
    ]);

    $this->withCookie($cookie, $previous)->put('/perfil/contrasena', [
        'current_password' => $current, 'password' => $next, 'password_confirmation' => $next,
    ])->assertRedirect('/perfil')->assertValid()->assertSessionHas('identity.version', 1);
    expect(session()->getId())->not->toBe($previous)
        ->and(session()->token())->not->toBe($token)
        ->and(Hash::check($next, $user->refresh()->password))->toBeTrue()
        ->and($user->session_version)->toBe(1)
        ->and($user->remember_token)->toBeNull()
        ->and(DB::table('users')->where('id', $user->id)->where($factors)->exists())->toBeTrue();
    $this->assertDatabaseMissing('sessions', ['id' => 'otra-sesion']);
    $this->assertDatabaseHas('sessions', ['id' => 'otra-cuenta']);
    $this->assertDatabaseHas('audit_events', ['event' => 'account.password_changed', 'user_id' => $user->id, 'result' => 'ok']);
    expect(DB::table('audit_events')->get()->toJson())->not->toContain($current, $next, $user->password);
    $this->withCookie($cookie, session()->getId())->get('/perfil')->assertOk();
    $this->assertAuthenticatedAs($user);
    $this->withCookie($cookie, $previous)->withSession(['identity.version' => 0])
        ->patch('/perfil/nombre', ['name' => 'Sesión antigua'])->assertRedirect('/login');
    $this->assertGuest();
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.name_changed']);
});

it('valida la contraseña y su confirmación sin guardar credenciales en la sesión ni revocar el acceso', function (array $changes, string $field, bool $reuse = false) {
    $current = Str::random(32);
    $next = $reuse ? $current : Str::random(32);
    $user = User::factory()->create(['password' => $current]);
    $data = $changes + ['current_password' => $current, 'password' => $next, 'password_confirmation' => $next];
    $this->actingAs($user)->from('/perfil')->put('/perfil/contrasena', $data)
        ->assertRedirect('/perfil')->assertSessionHasErrors($field)
        ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password_confirmation');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'password' => $user->password, 'session_version' => 0]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.password_changed']);
})->with([
    'actual incorrecta' => [['current_password' => 'Credencial-incorrecta'], 'current_password'],
    'actual ausente' => [['current_password' => null], 'current_password'],
    'reutilizada' => [[], 'password', true],
    'confirmación distinta' => [['password_confirmation' => 'Otra-contraseña'], 'password_confirmation'],
    'demasiado corta' => [['password' => 'corta', 'password_confirmation' => 'corta'], 'password'],
    'excede 72 bytes' => [['password' => str_repeat('á', 37), 'password_confirmation' => str_repeat('á', 37)], 'password'],
]);

it('limita y audita los intentos fallidos de cambio de contraseña sin registrar secretos', function () {
    $user = User::factory()->create();
    $next = Str::random(32);
    $data = ['current_password' => 'Credencial-incorrecta', 'password' => $next, 'password_confirmation' => $next];
    $this->actingAs($user);
    foreach (range(1, 5) as $attempt) {
        $this->putJson('/perfil/contrasena', $data)->assertInvalid('current_password');
    }
    $this->putJson('/perfil/contrasena', ['current_password' => 'password'] + $data)->assertStatus(429);
    $events = DB::table('audit_events')->where(['user_id' => $user->id, 'event' => 'account.password_change.failed', 'result' => 'denied'])->get();
    expect($events)->toHaveCount(5)
        ->and($events->toJson())->not->toContain('Credencial-incorrecta', $next);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'password' => $user->password, 'session_version' => 0]);
});
