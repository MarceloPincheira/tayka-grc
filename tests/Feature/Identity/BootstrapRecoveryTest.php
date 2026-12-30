<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

it('recupera una instalación inconclusa temporalmente e invalida la contraseña, las sesiones y los factores previos', function () {
    $this->freezeTime();
    $email = 'instalacion@tayka.test';
    $initial = 'Inicial-privada-201';
    $replacement = 'Nueva-privada-202';
    $this->artisan('tayka:bootstrap', compact('email'))->expectsQuestion('Contraseña', $initial)->assertSuccessful();
    $user = User::whereEmail($email)->firstOrFail();
    $this->post('/login', ['email' => $email, 'password' => $initial])->assertRedirect('/mfa');
    $key = $this->postJson('/mfa/activar')->assertOk()->json('key');
    $oldCode = $this->postJson('/mfa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($key)])
        ->assertOk()->json('codes.0');
    $version = $user->refresh()->session_version;
    DB::table('sessions')->insert(['id' => 'activa', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $options = ['email' => $email, '--recover' => true, '--restart-setup' => true, '--minutes' => 12, '--reason' => 'Pérdida de acceso inicial'];
    $this->artisan('tayka:bootstrap', $options)->expectsQuestion('Contraseña', $replacement)->assertSuccessful();
    expect($user->refresh()->session_version)->toBe($version + 1)
        ->and($user->expires_at?->timestamp)->toBe(now()->addMinutes(12)->timestamp)
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->remember_token)->toBeNull()
        ->and(User::count())->toBe(1);
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $event = DB::table('audit_events')->where('event', 'bootstrap.recovered')->firstOrFail();
    $fields = json_decode($event->changes, true);
    expect($event->object_id)->toBe((string) $user->id)
        ->and($fields['restart_setup'])->toBeTrue()
        ->and($fields['reason'])->toBe($options['--reason'])
        ->and($fields['expires_at'])->not->toBeNull()
        ->and(DB::table('audit_events')->get()->toJson())->not->toContain($initial, $replacement, $oldCode, $key);
    $this->get('/organizacion')->assertRedirect('/login');
    $this->postJson('/login', ['email' => $email, 'password' => $initial])->assertUnprocessable();
    $this->post('/login', ['email' => $email, 'password' => $replacement])->assertRedirect('/mfa');
    $newKey = $this->postJson('/mfa/activar')->assertOk()->json('key');
    expect($newKey)->not->toBe($key);
    $this->postJson('/mfa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($newKey)])->assertOk();
    $this->get('/organizacion')->assertOk();
    $this->travel(12)->minutes();
    $this->get('/organizacion')->assertRedirect('/login');
    $this->assertGuest();
    $this->artisan('tayka:bootstrap', $options)->assertFailed();
    unset($options['--restart-setup']);
    $this->artisan('tayka:bootstrap', $options)->expectsQuestion('Contraseña', 'Emergencia-303-OK')->assertSuccessful();
});

it('rechaza una recuperación de instalación sin las dos opciones, con parámetros inválidos o con la contraseña anterior', function () {
    $email = 'instalacion@tayka.test';
    $password = 'Inicial-privada-201';
    $options = ['email' => $email, '--recover' => true, '--restart-setup' => true, '--reason' => 'Teléfono perdido'];
    $this->artisan('tayka:bootstrap', $options)->assertFailed();
    $this->artisan('tayka:bootstrap', ['email' => $email, '--restart-setup' => true])->assertFailed();
    expect(User::count())->toBe(0);
    $this->artisan('tayka:bootstrap', compact('email'))->expectsQuestion('Contraseña', $password)->assertSuccessful();
    $user = User::whereEmail($email)->firstOrFail();
    $this->artisan('tayka:bootstrap', ['email' => $email, '--recover' => true, '--reason' => 'Teléfono perdido'])->assertFailed();
    $this->artisan('tayka:bootstrap', ['email' => $email, '--restart-setup' => true, '--reason' => 'Teléfono perdido'])->assertFailed();
    foreach ([['email' => 'otro@tayka.test'], ['--reason' => '   a  '], ['--reason' => null], ['--minutes' => 0], ['--minutes' => 61]] as $invalid) {
        $this->artisan('tayka:bootstrap', $invalid + $options)->assertFailed();
    }
    foreach ([$password, 'corta', str_repeat('x', 73)] as $invalidPassword) {
        $this->artisan('tayka:bootstrap', $options)->expectsQuestion('Contraseña', $invalidPassword)->assertFailed();
    }
    expect($user->refresh()->expires_at)->toBeNull()
        ->and($user->session_version)->toBe(0)
        ->and(Hash::check($password, $user->password))->toBeTrue();
    $this->assertDatabaseHas('audit_events', ['event' => 'bootstrap.denied', 'result' => 'denied']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'bootstrap.recovered']);
});

it('impide renovar una recuperación vigente y descarta el reinicio tras finalizar la instalación', function () {
    $email = 'instalacion@tayka.test';
    $this->artisan('tayka:bootstrap', compact('email'))->expectsQuestion('Contraseña', 'Inicial-privada-201')->assertSuccessful();
    $options = ['email' => $email, '--recover' => true, '--reason' => 'Pérdida de acceso inicial'];
    $restart = $options + ['--restart-setup' => true];
    $user = User::whereEmail($email)->firstOrFail();
    $this->artisan('tayka:bootstrap', $restart)->expectsQuestion('Contraseña', 'Emergencia-303-OK')->assertSuccessful();
    $expires = $user->refresh()->expires_at;
    $this->travel(1)->minute();
    $this->artisan('tayka:bootstrap', $restart)->assertFailed();
    $this->artisan('tayka:bootstrap', $options)->assertFailed();
    expect($user->refresh()->expires_at)->toEqual($expires)->and($user->session_version)->toBe(1);
    $this->post('/login', ['email' => $email, 'password' => 'Emergencia-303-OK'])->assertRedirect('/mfa');
    $key = $this->postJson('/mfa/activar')->json('key');
    $this->postJson('/mfa/confirmar', ['code' => (new Google2FA)->getCurrentOtp($key)])->assertOk();
    $officer = User::factory()->create()->assignRole('oficial');
    $this->post('/organizacion/finalizar')->assertRedirect('/login');
    $this->artisan('tayka:bootstrap', $restart)->assertFailed();
    $this->artisan('tayka:bootstrap', $options)->assertFailed();
    $this->travel(30)->minutes();
    $this->artisan('tayka:bootstrap', $restart)->assertFailed();
    $this->artisan('tayka:bootstrap', $options)->assertFailed();
    $officer->update(['active' => false]);
    $this->artisan('tayka:bootstrap', $options)->expectsQuestion('Contraseña', 'Emergencia-404-OK')->assertSuccessful();
});
