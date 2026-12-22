<?php

use App\Identity\Actions\ChangeAuthenticator;
use App\Models\User;
use App\Support\Services\Inbox;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

function invalidProfileOtp(string $key): string
{
    $totp = new Google2FA;
    do {
        $invalid = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    } while ($totp->verifyKey($key, $invalid, 10));

    return $invalid;
}

beforeEach(function () {
    $this->base = ['current_password' => Str::random(32)];
    $this->owner = User::factory()->create(['password' => $this->base['current_password']]);
    $this->withSession(['identity.version' => 0])->withCredentials()->withCookie(config('session.cookie'), session()->getId());
});

it('conserva el factor activo hasta verificar el nuevo y entrega los códigos solo una vez', function () {
    $user = $this->owner;
    $old = decrypt($user->two_factor_secret);
    $codes = $user->recoveryCodes();
    $token = session()->token();
    $prior = session()->getId();
    $totp = new Google2FA;
    $other = User::factory()->create();
    $session = ['payload' => '', 'last_activity' => time()];
    DB::table('sessions')->insert([
        $session + ['id' => 'sesion-secundaria', 'user_id' => $user->id],
        $session + ['id' => 'sesion-ajena', 'user_id' => $other->id],
    ]);

    $start = $this->actingAs($user)->postJson('/perfil/2fa/iniciar', $this->base + ['code' => $totp->getCurrentOtp($old)])
        ->assertOk()->assertJsonStructure(['key', 'qr'])->assertJsonMissingPath('codes');
    $key = $start->json('key');
    expect($start->headers->get('Cache-Control'))->toContain('no-store')
        ->and(str_contains(base64_decode($start->json('qr')), '<svg'))->toBeTrue()
        ->and(hash_equals($old, $key))->toBeFalse();
    $this->get('/perfil')->assertDontSee($key)->assertDontSee($old);
    $this->postJson('/perfil/2fa/confirmar', ['code' => invalidProfileOtp($key)])->assertInvalid('code')->assertJsonMissingPath('codes');
    expect(decrypt($user->refresh()->two_factor_secret) === $old)->toBeTrue()
        ->and($user->recoveryCodes() === $codes)->toBeTrue()
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeTrue()->and($user->session_version)->toBe(0);
    $this->assertDatabaseCount('notice_outbox', 0);
    $this->assertDatabaseHas('sessions', ['id' => 'sesion-secundaria']);

    $code = $totp->getCurrentOtp($key);
    $done = $this->postJson('/perfil/2fa/confirmar', compact('code'))->assertOk()->assertJsonCount(8, 'codes')
        ->assertJsonMissingPath('key')->assertJsonMissingPath('qr')->assertSessionHas('identity.version', 1);
    $fresh = $user->refresh()->recoveryCodes();
    expect($done->headers->get('Cache-Control'))->toContain('no-store')
        ->and(decrypt($user->two_factor_secret) === $key)->toBeTrue()
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and($fresh === $done->json('codes'))->toBeTrue()->and(array_intersect($codes, $fresh))->toBeEmpty()
        ->and($user->session_version)->toBe(1)->and($user->remember_token)->toBeNull()
        ->and(session()->getId())->not->toBe($prior)->and(session()->token())->not->toBe($token);
    $this->assertDatabaseMissing('sessions', ['id' => 'sesion-secundaria']);
    $this->assertDatabaseHas('sessions', ['id' => 'sesion-ajena']);
    $this->withCookie(config('session.cookie'), session()->getId())->get('/perfil')->assertOk();
    $this->postJson('/perfil/2fa/confirmar', compact('code'))->assertInvalid('code')->assertJsonMissingPath('codes');
    $this->assertDatabaseHas('audit_events', ['event' => 'mfa.changed', 'user_id' => $user->id]);
    $this->assertDatabaseCount('notice_outbox', 1);
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $user->id, 'url' => '/perfil?tab=seguridad']);
    expect(Inbox::visible($user)->count())->toBe(1)->and(Inbox::visible($other)->count())->toBe(0);
    $stored = DB::table('audit_events')->get()->toJson().DB::table('notice_outbox')->get()->toJson().json_encode(session()->all());
    expect($stored)->not->toContain($this->base['current_password'], $key, $old, ...$codes, ...$fresh);
});

it('acepta un solo código de recuperación, lo consume al iniciar y permite cancelar', function () {
    $user = $this->owner;
    $old = $user->two_factor_secret;
    $data = $this->base + ['recovery_code' => $user->recoveryCodes()[0]];
    $this->actingAs($user)->postJson('/perfil/2fa/iniciar', ['current_password' => Str::random(32)] + $data)->assertInvalid('current_password');
    $start = $this->postJson('/perfil/2fa/iniciar', $data)->assertOk();
    expect(in_array($data['recovery_code'], $user->refresh()->recoveryCodes(), true))->toBeFalse();
    $this->deleteJson('/perfil/2fa')->assertNoContent();
    $this->postJson('/perfil/2fa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($start->json('key'))])->assertInvalid('code');
    $this->postJson('/perfil/2fa/iniciar', $data)->assertInvalid('recovery_code');
    expect($old === $user->refresh()->two_factor_secret)->toBeTrue()
        ->and($user->session_version)->toBe(0)
        ->and(DB::table('audit_events')->get()->toJson())->not->toContain($data['recovery_code']);
    $this->assertDatabaseCount('notice_outbox', 0);
});

it('rechaza una solicitud fuera de su plazo, cuenta, versión o sesión de origen', function (string $reason) {
    $user = $this->owner;
    $secret = $user->two_factor_secret;
    $start = $this->actingAs($user)->postJson('/perfil/2fa/iniciar', $this->base + ['recovery_code' => $user->recoveryCodes()[0]])->assertOk();
    $other = User::factory()->create();
    $otherSecret = $other->two_factor_secret;
    if ($reason === 'plazo') {
        $this->travel(10)->minutes();
    } elseif ($reason === 'cuenta') {
        $this->actingAs($other);
    } elseif ($reason === 'versión') {
        $user->increment('session_version');
        $this->withSession(['identity.version' => 1]);
        session()->save();
    } else {
        session()->regenerate();
        $this->withCookie(config('session.cookie'), session()->getId());
    }
    $this->postJson('/perfil/2fa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($start->json('key'))])
        ->assertInvalid('code')->assertJsonMissingPath('codes');
    expect($secret === $user->refresh()->two_factor_secret)->toBeTrue()
        ->and($otherSecret === $other->refresh()->two_factor_secret)->toBeTrue();
    $this->assertDatabaseCount('notice_outbox', 0);
})->with(['plazo', 'cuenta', 'versión', 'sesión']);

it('rechaza identidades del cliente y solicitudes sin una sola prueba del segundo factor', function () {
    $user = $this->owner;
    $foreign = ['id' => 9, 'user_id' => 9, 'person_id' => 9, 'email' => 'otra@example.test'];
    $this->actingAs($user)->postJson('/perfil/2fa/iniciar', $foreign + $this->base)->assertInvalid(array_keys($foreign));
    $this->postJson('/perfil/2fa/confirmar', $foreign)->assertInvalid(array_keys($foreign));
    $this->deleteJson('/perfil/2fa', $foreign)->assertInvalid(array_keys($foreign));
    $this->postJson('/perfil/2fa/iniciar', $this->base)->assertInvalid('code');
    $this->postJson('/perfil/2fa/iniciar', $this->base + ['code' => invalidProfileOtp(decrypt($user->two_factor_secret))])->assertInvalid('code');
    $this->postJson('/perfil/2fa/iniciar', $this->base + [
        'code' => (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret)), 'recovery_code' => $user->recoveryCodes()[0],
    ])->assertInvalid('code');
    $this->postJson('/perfil/2fa/iniciar', ['recovery_code' => $user->recoveryCodes()[0]])->assertInvalid('current_password');
    $this->assertDatabaseMissing('audit_events', ['event' => 'mfa.change_started']);
});

it('exige una sesión vigente con segundo factor para toda la operación', function (string $method, string $path) {
    $this->json($method, $path)->assertUnauthorized();
    $this->actingAs(User::factory()->withoutMfa()->create())->withSession(['identity.deadline' => now()->addMinute()->timestamp]);
    session()->save();
    $this->json($method, $path)->assertRedirect('/mfa');
    $this->actingAs($this->owner)->withSession(['identity.version' => 1]);
    session()->save();
    $this->json($method, $path)->assertRedirect('/login');
})->with([['POST', '/perfil/2fa/iniciar'], ['POST', '/perfil/2fa/confirmar'], ['DELETE', '/perfil/2fa']]);

it('limita los intentos de inicio y confirmación', function (string $step) {
    $this->actingAs($this->owner);
    $payload = ['current_password' => Str::random(32), 'code' => '000000'];
    foreach (range(1, 5) as $attempt) {
        $this->postJson("/perfil/2fa/$step", $payload)->assertUnprocessable();
    }
    $this->postJson("/perfil/2fa/$step", $payload)->assertTooManyRequests();
    expect(DB::table('audit_events')->where(['event' => 'mfa.change.failed', 'result' => 'denied'])->count())->toBe(5);
})->with(['iniciar', 'confirmar']);

it('mantiene cerradas las rutas de administración predeterminadas de Fortify', function () {
    $this->actingAs($this->owner)->postJson('/mfa/activar')->assertForbidden();
    $this->postJson('/mfa/confirmar', ['code' => '000000'])->assertForbidden();
    $this->deleteJson('/user/two-factor-authentication')->assertNotFound();
    $this->postJson('/user/two-factor-authentication')->assertNotFound();
    $this->postJson('/user/confirmed-two-factor-authentication')->assertNotFound();
    $this->getJson('/user/two-factor-qr-code')->assertNotFound();
    $this->getJson('/user/two-factor-secret-key')->assertNotFound();
    $this->getJson('/user/two-factor-recovery-codes')->assertNotFound();
    $this->postJson('/user/two-factor-recovery-codes')->assertNotFound();
});

it('rechaza identidades de actor y evita conservar datos de formularios en la sesión', function () {
    $this->actingAs($this->owner);
    $foreign = ['actor' => 1, 'actor_id' => 1];
    $this->postJson('/perfil/2fa/iniciar', $foreign + $this->base)->assertInvalid(array_keys($foreign));
    $this->postJson('/perfil/2fa/confirmar', $foreign)->assertInvalid(array_keys($foreign));
    $this->deleteJson('/perfil/2fa', $foreign)->assertInvalid(array_keys($foreign));
    $this->post('/perfil/2fa/iniciar', $this->base + ['recovery_code' => 'incorrecto'])
        ->assertStatus(406)->assertSessionMissing('_old_input');
});

it('revierte el cambio, la revocación y el aviso si falla la bitácora', function () {
    $user = $this->owner;
    $before = $user->only('two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'session_version', 'remember_token');
    $start = $this->actingAs($user)->postJson('/perfil/2fa/iniciar', $this->base + [
        'code' => (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret)),
    ])->assertOk();
    DB::table('sessions')->insert(['id' => 'sesion-conservada', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    DB::statement("ALTER TABLE audit_events ADD CONSTRAINT mfa_test_rollback CHECK (event <> 'mfa.changed')");
    $code = (new Google2FA)->getCurrentOtp($start->json('key'));
    expect(fn () => app(ChangeAuthenticator::class)->confirm($user, session()->driver(), $code))
        ->toThrow(QueryException::class, 'mfa_test_rollback');
    expect(DB::table('users')->where('id', $user->id)->where($before)->exists())->toBeTrue();
    $this->assertDatabaseHas('sessions', ['id' => 'sesion-conservada']);
    $this->assertDatabaseCount('notice_outbox', 0);
});

it('admite los códigos nuevos en el siguiente inicio de sesión y descarta los anteriores', function () {
    $user = $this->owner;
    $old = $user->recoveryCodes();
    $start = $this->actingAs($user)->postJson('/perfil/2fa/iniciar', $this->base + ['recovery_code' => $old[0]])->assertOk();
    $new = $this->postJson('/perfil/2fa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($start->json('key'))])
        ->assertOk()->json('codes.0');
    $this->withCookie(config('session.cookie'), session()->getId())->post('/logout')->assertRedirect('/login');
    $this->withCookie(config('session.cookie'), session()->getId())->post('/login', [
        'email' => $user->email, 'password' => $this->base['current_password'],
    ])->assertRedirect('/two-factor-challenge');
    $this->postJson('/two-factor-challenge', ['recovery_code' => $old[1]])->assertUnprocessable();
    $this->assertGuest();
    $this->post('/two-factor-challenge', ['recovery_code' => $new])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});
