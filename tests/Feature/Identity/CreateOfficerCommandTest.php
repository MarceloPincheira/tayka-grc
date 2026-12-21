<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('crea un oficial con contraseña protegida y segundo factor pendiente', function () {
    $this->artisan('tayka:crear-oficial', ['email' => 'oficial@tayka.test'])
        ->expectsQuestion('Contraseña', 'Contrasena-segura-2026')->assertSuccessful();
    $user = User::whereEmail('oficial@tayka.test')->firstOrFail();
    expect($user->hasRole('oficial'))->toBeTrue()->and($user->two_factor_confirmed_at)->toBeNull()
        ->and(Hash::check('Contrasena-segura-2026', $user->password))->toBeTrue();
    $this->assertDatabaseHas('audit_events', ['event' => 'officer.created', 'object_id' => (string) $user->id]);
});

it('rechaza correos existentes y contraseñas inválidas', function () {
    User::factory()->create(['email' => 'existe@tayka.test']);
    $this->artisan('tayka:crear-oficial', ['email' => 'existe@tayka.test'])->assertFailed();
    $this->artisan('tayka:crear-oficial', ['email' => 'nuevo@tayka.test'])
        ->expectsQuestion('Contraseña', 'corta')->assertFailed();
    $this->assertDatabaseMissing('users', ['email' => 'nuevo@tayka.test']);
});
