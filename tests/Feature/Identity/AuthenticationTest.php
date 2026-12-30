<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

it('impide entrar sin confirmar un TOTP y rechaza volver a configurar los factores desde una sesión confirmada', function () {
    $user = User::factory()->withoutMfa()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/mfa');
    $this->get('/')->assertRedirect('/mfa');
    $this->get('/mfa')->assertInertia(fn (Assert $page) => $page->where('changePassword', true));
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $this->postJson('/mfa/confirmar', ['code' => 'x'])->assertUnprocessable();
    $this->get('/')->assertRedirect('/mfa');
    $personal = 'Personal-segura-473';
    $this->postJson('/mfa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($key), 'password' => $personal, 'password_confirmation' => $personal])
        ->assertOk()->assertJsonCount(8, 'codes');
    expect($user->refresh()->two_factor_confirmed_at)->not->toBeNull();
    $this->postJson('/mfa/activar')->assertForbidden();
    $this->delete('/user/two-factor-authentication')->assertNotFound();
    $this->post('/logout')->assertRedirect('/login');
    $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
    $this->post('/login', ['email' => $user->email, 'password' => $personal])->assertRedirect('/two-factor-challenge');
    $this->assertGuest();
    $this->get('/')->assertRedirect('/login');
});

it('exige una contraseña nueva y confirmada antes de activar el segundo factor', function (array $fields) {
    $initial = 'Clave-temporal-147';
    $user = User::factory()->withoutMfa()->create(['password' => $initial]);
    $this->post('/login', ['email' => $user->email, 'password' => $initial])->assertRedirect('/mfa');
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $this->postJson('/mfa/confirmar', $fields + ['code' => (new Google2FA)->getCurrentOtp($key)])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->get('/')->assertRedirect('/mfa');
    expect(Hash::check($initial, $user->refresh()->password))->toBeTrue()
        ->and($user->two_factor_confirmed_at)->toBeNull();
})->with([
    'omitida' => [[]],
    'reutilizada' => [['password' => 'Clave-temporal-147', 'password_confirmation' => 'Clave-temporal-147']],
    'distinta de la confirmación' => [['password' => 'Personal-segura-473', 'password_confirmation' => 'otra']],
    'corta' => [['password' => 'corta', 'password_confirmation' => 'corta']],
    'demasiados bytes' => [['password' => str_repeat('á', 37), 'password_confirmation' => str_repeat('á', 37)]],
]);

it('descarta la contraseña propuesta si falla el código y no reutiliza un QR anterior', function () {
    $user = User::factory()->withoutMfa()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $previous = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    expect($key)->not->toBe($previous);
    $personal = 'Personal-segura-473';
    $invalid = '000000';
    while ((new Google2FA)->verifyKey($key, $invalid, 10)) {
        $invalid = str_pad((string) ((int) $invalid + 1), 6, '0', STR_PAD_LEFT);
    }
    $this->postJson('/mfa/confirmar', ['code' => $invalid, 'password' => $personal, 'password_confirmation' => $personal])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
    expect(Hash::check('password', $user->refresh()->password))->toBeTrue()
        ->and($user->two_factor_confirmed_at)->toBeNull();
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.password_changed']);
});

it('impide confirmar un QR desde otra sesión autenticada con la misma contraseña inicial', function () {
    $user = User::factory()->withoutMfa()->create();
    $login = ['email' => $user->email, 'password' => 'password'];
    $this->post('/login', $login);
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $this->post('/logout');
    $this->post('/login', $login);
    $this->postJson('/mfa/confirmar', [
        'code' => (new Google2FA)->getCurrentOtp($key),
        'password' => 'Personal-segura-473', 'password_confirmation' => 'Personal-segura-473',
    ])->assertForbidden();
    expect($user->refresh()->two_factor_confirmed_at)->toBeNull();
});

it('permite un solo uso de cada código de recuperación y audita sin registrar credenciales', function () {
    $user = User::factory()->create();
    $code = $user->recoveryCodes()[0];
    $login = ['email' => $user->email, 'password' => 'password'];
    $this->post('/login', $login)->assertRedirect('/two-factor-challenge');
    $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
    $this->post('/logout');
    $this->post('/login', $login);
    $this->postJson('/two-factor-challenge', ['recovery_code' => $code])->assertUnprocessable();
    $this->assertGuest();
    $this->assertDatabaseHas('audit_events', ['event' => 'mfa.recovered']);
    expect(DB::table('audit_events')->get()->toJson())->not->toContain($code);
});

it('autoriza el segundo factor TOTP correcto y rechaza el acceso tras desactivación', function () {
    $user = User::factory()->create();
    $login = ['email' => $user->email, 'password' => 'password', 'remember' => true];
    $this->post('/login', $login)->assertRedirect('/two-factor-challenge');
    $this->post('/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret))])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
    $user->update(['active' => false]);
    $this->get('/')->assertRedirect('/login');
    $this->assertGuest();
    $this->postJson('/login', $login)->assertUnprocessable();
    $this->assertDatabaseHas('audit_events', ['event' => 'login.disabled']);
});

it('bloquea la autenticación si se revoca la cuenta durante el desafío', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $user->update(['active' => false]);
    $this->post('/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertRedirect('/login');
    $this->assertGuest();
});

it('restringe el ritmo de intentos de acceso', function () {
    $user = User::factory()->create();
    $login = ['email' => $user->email, 'password' => 'error'];
    foreach (range(1, 5) as $attempt) {
        $this->postJson('/login', $login)->assertUnprocessable();
    }
    $this->postJson('/login', $login)->assertStatus(429);
});

it('restablece el segundo factor y termina las sesiones anteriores con autorización y motivo', function () {
    $tech = User::factory()->create()->assignRole('tecnico');
    $user = User::factory()->create();
    $this->actingAs($tech)->post("/organizacion/cuentas/$tech->id/restablecer", ['reason' => 'Celular extraviado'])->assertForbidden();
    $this->post("/organizacion/cuentas/$user->id/restablecer", ['reason' => 'Celular extraviado'])->assertRedirect();
    expect($user->refresh()->two_factor_secret)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull();
    $this->assertDatabaseHas('audit_events', ['event' => 'mfa.reset', 'user_id' => $tech->id]);
    $this->actingAs($user)->withSession(['identity.version' => 0])->get('/')->assertRedirect('/login');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/mfa');
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $code = (new Google2FA)->getCurrentOtp($key);
    $this->postJson('/mfa/confirmar', compact('code'))->assertUnprocessable()->assertJsonValidationErrors('password');
    $personal = 'Personal-renovada-252';
    $this->postJson('/mfa/confirmar', compact('code') + ['password' => $personal, 'password_confirmation' => $personal])->assertOk();
    expect(Hash::check($personal, $user->refresh()->password))->toBeTrue();
    $this->assertDatabaseHas('audit_events', ['event' => 'account.password_changed', 'user_id' => $user->id]);
    expect(DB::table('audit_events')->get()->toJson())->not->toContain($personal);
});

it('desactiva el arranque y aplica la caducidad de su recuperación antes del scheduler', function () {
    $this->artisan('tayka:bootstrap', ['email' => 'init@tayka.test'])
        ->expectsQuestion('Contraseña', 'Inicial-temporal-37')->assertSuccessful();
    $user = User::whereEmail('init@tayka.test')->firstOrFail();
    expect($user->hasRole('arranque'))->toBeTrue();
    $this->post('/login', ['email' => $user->email, 'password' => 'Inicial-temporal-37'])->assertRedirect('/mfa');
    $this->get('/mfa')->assertInertia(fn (Assert $page) => $page->where('changePassword', false));
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $this->postJson('/mfa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($key)])->assertOk();
    $officer = User::factory()->create();
    $this->post('/accesos', ['user_id' => $officer->id, 'action' => 'grant', 'resource' => 'oficial', 'reason' => 'Oficial inicial'])->assertRedirect();
    $this->post('/accesos/'.DB::table('privilege_requests')->value('id').'/aprobar')->assertRedirect();
    expect($officer->fresh()->hasRole('oficial'))->toBeTrue();
    $this->post('/organizacion/finalizar')->assertRedirect('/login');
    expect($user->refresh()->active)->toBeFalse();
    $this->artisan('tayka:bootstrap', ['email' => 'other@tayka.test'])->assertFailed();
    $this->artisan('tayka:bootstrap', ['email' => $user->email, '--recover' => true, '--restart-setup' => true, '--reason' => 'Pérdida de acceso'])->assertFailed();
    $this->artisan('tayka:bootstrap', ['email' => $user->email, '--recover' => true, '--reason' => 'Pérdida de acceso'])->assertFailed();
    $officer->update(['active' => false]);
    $this->artisan('tayka:bootstrap', ['email' => $user->email, '--recover' => true, '--minutes' => 10, '--reason' => 'Pérdida de acceso'])
        ->expectsQuestion('Contraseña', 'Emergencia-311-OK')->assertSuccessful();
    $this->assertDatabaseHas('audit_events', ['event' => 'bootstrap.recovered']);
    $this->travel(11)->minutes();
    $this->actingAs($user->refresh())->withSession(['identity.version' => $user->session_version])->get('/organizacion')->assertRedirect('/login');
});

it('vence la inscripción sin exponer el secreto y expira un desafío de autenticación pendiente', function () {
    $candidate = User::factory()->withoutMfa()->create();
    $this->post('/login', ['email' => $candidate->email, 'password' => 'password']);
    $this->travel(6)->minutes();
    $this->post('/mfa/activar')->assertRedirect('/login');
    $this->assertGuest();
    expect($candidate->refresh()->two_factor_secret)->toBeNull();
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->travel(6)->minutes();
    $this->post('/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertRedirect('/login');
    $this->assertGuest();
    $this->assertDatabaseHas('audit_events', ['event' => 'mfa.invalidated']);
});

it('completa la instalación sin comité previo y exige al comité para el cambio posterior del oficial', function () {
    $this->artisan('tayka:bootstrap', ['email' => 'instalacion@tayka.test'])
        ->expectsQuestion('Contraseña', 'Instalación-segura-123')->assertSuccessful();
    $this->post('/login', ['email' => 'instalacion@tayka.test', 'password' => 'Instalación-segura-123'])->assertRedirect('/mfa');
    $key = $this->postJson('/mfa/activar')->json('key');
    $this->postJson('/mfa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($key)])->assertOk();
    $this->postJson('/organizacion/finalizar')->assertUnprocessable();
    $this->get('/organizacion')->assertOk();
    $this->post('/organizacion/personas', ['name' => 'Oficial inicial'])->assertSessionHasNoErrors();
    $person = DB::table('people')->value('id');
    $credentials = ['email' => 'oficial@tayka.test', 'password' => 'Clave-temporal-inicial-26'];
    $this->post("/organizacion/personas/$person/cuenta", $credentials)->assertSessionHasNoErrors();
    $user = User::where('person_id', $person)->firstOrFail();
    $change = ['user_id' => $user->id, 'resource' => 'oficial', 'action' => 'grant', 'reason' => 'Habilitación inicial'];
    $this->post('/accesos', $change)->assertSessionHasNoErrors();
    $this->post('/accesos/'.DB::table('privilege_requests')->value('id').'/aprobar')->assertSessionHasNoErrors();
    expect(DB::table('committee_topics')->count())->toBe(0)->and($user->fresh()->hasRole('oficial'))->toBeTrue();
    $this->post('/organizacion/finalizar')->assertRedirect('/login');
    $this->post('/login', $credentials)->assertRedirect('/mfa');
    $key = $this->postJson('/mfa/activar')->json('key');
    $this->postJson('/mfa/confirmar', [
        'code' => (new Google2FA)->getCurrentOtp($key),
        'password' => 'Nueva-contraseña-759', 'password_confirmation' => 'Nueva-contraseña-759',
    ])->assertOk();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Workspace/Home')
        ->where('perspective', 'osi')->has('companies', 0)->missing('records')
        ->where('auth.nav', fn ($urls) => $urls->contains('/organizacion')));
    $this->get('/organizacion')->assertOk();
    $this->post('/accesos', array_replace($change, ['resource' => 'tecnico', 'group_confirmed' => true]))->assertSessionHasNoErrors();
    $pending = DB::table('privilege_requests')->where('status', 'committee')->firstOrFail();
    $this->post("/accesos/$pending->id/aprobar")->assertForbidden();
    expect($user->fresh()->hasRole('tecnico'))->toBeFalse();
});
