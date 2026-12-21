<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

it('inicia en sistema y recupera el tema propio sin compartirlo con otra cuenta', function () {
    [$user, $other] = User::factory()->count(2)->create();
    $this->actingAs($user)->get('/perfil')->assertInertia(fn (Page $page) => $page->where('auth.theme', 'system'));
    $this->patchJson('/perfil/tema', ['theme' => 'dark'])->assertOk()->assertExactJson(['theme' => 'dark']);
    $this->post('/logout')->assertRedirect();
    $this->assertGuest();

    $this->actingAs($other)->get('/')->assertInertia(fn (Page $page) => $page->where('auth.theme', 'system'));
    $this->patchJson('/perfil/tema', ['theme' => 'light'])->assertOk()->assertExactJson(['theme' => 'light']);
    $this->actingAs($user->fresh())->get('/bandeja')->assertInertia(fn (Page $page) => $page->where('auth.theme', 'dark'));
    $this->assertDatabaseHas('users', ['id' => $other->id, 'theme' => 'light', 'session_version' => 0]);
});

it('rechaza el cambio desde una pestaña que muestra una sesión anterior', function () {
    [$first, $second] = User::factory()->count(2)->create();
    $context = $this->actingAs($first)->get('/perfil')->inertiaProps('auth.themeContext');
    $this->assertIsString($context);
    $this->assertNotEmpty($context);
    $this->post('/logout')->assertRedirect();
    $next = $this->actingAs($second)->get('/perfil')->inertiaProps('auth.themeContext');
    $this->assertIsString($next);
    $this->assertNotSame($context, $next);
    $this->withHeader('X-Theme-Context', $context)->patchJson('/perfil/tema', ['theme' => 'dark'])->assertConflict();
    expect(User::where('theme', 'dark')->count())->toBe(0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.theme_changed']);
});

it('mantiene el acceso y la guía independientes de la preferencia personal', function () {
    $this->get('/login')->assertInertia(fn (Page $page) => $page->missing('auth'));
    $user = User::factory()->create(['theme' => 'dark']);
    $this->actingAs($user)->get('/diseno')->assertInertia(fn (Page $page) => $page->missing('auth'));
    $this->assertDatabaseHas('users', ['id' => $user->id, 'theme' => 'dark']);
});

it('permite al lector cambiar su apariencia y registra solo las transiciones efectivas', function () {
    $reader = User::factory()->create();
    $company = DB::table('companies')->insertGetId(['name' => 'Empresa de prueba', 'country' => 'Chile']);
    $audit = DB::table('audits')->insertGetId(['company_id' => $company, 'name' => 'Revisión', 'starts_on' => today(), 'ends_on' => today()->addDay(), 'versions' => '[]']);
    DB::table('audit_readers')->insert(['audit_id' => $audit, 'user_id' => $reader->id]);

    $this->actingAs($reader);
    foreach (['dark', 'dark', 'system'] as $theme) {
        $this->patchJson('/perfil/tema', compact('theme'))->assertOk()->assertExactJson(compact('theme'));
        $this->assertDatabaseHas('users', ['id' => $reader->id, 'theme' => $theme, 'session_version' => 0]);
    }

    $events = DB::table('audit_events')->where([
        'event' => 'account.theme_changed', 'user_id' => $reader->id,
        'object_type' => 'user', 'object_id' => (string) $reader->id, 'result' => 'ok',
    ])->orderBy('id')->pluck('changes');
    expect($events)->toHaveCount(2)
        ->and(json_decode($events[0], true))->toEqual(['before' => 'system', 'after' => 'dark'])
        ->and(json_decode($events[1], true))->toEqual(['before' => 'dark', 'after' => 'system']);
});

it('rechaza identidades enviadas para elegir el tema incluso si actúa el oficial', function () {
    $user = User::factory()->create()->assignRole('oficial');
    $other = User::factory()->create();
    $foreign = ['id' => $other->id, 'user_id' => $other->id, 'person_id' => 42, 'email' => $other->email, 'actor' => $other->id, 'actor_id' => $other->id];
    $this->actingAs($user)->patchJson('/perfil/tema', $foreign + ['theme' => 'dark'])->assertInvalid(array_keys($foreign));
    foreach ([$user, $other] as $account) {
        $this->assertDatabaseHas('users', ['id' => $account->id, 'theme' => 'system']);
    }
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.theme_changed']);
});

it('rechaza temas inválidos sin modificar la preferencia', function (array $input) {
    $user = User::factory()->create();
    $this->actingAs($user)->patchJson('/perfil/tema', $input)->assertUnprocessable()->assertInvalid('theme');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'theme' => 'system']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.theme_changed']);
})->with([
    'ausente' => [[]],
    'nulo' => [['theme' => null]],
    'desconocido' => [['theme' => 'auto']],
    'lista' => [['theme' => ['dark']]],
    'booleano' => [['theme' => true]],
]);

it('exige una sesión autenticada con segundo factor para guardar el tema', function () {
    $this->patchJson('/perfil/tema', ['theme' => 'dark'])->assertUnauthorized();
    $user = User::factory()->withoutMfa()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/mfa');
    $this->get('/mfa')->assertInertia(fn (Page $page) => $page->missing('auth'));
    $this->patchJson('/perfil/tema', ['theme' => 'dark'])->assertRedirect('/mfa');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'theme' => 'system']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.theme_changed']);
});

it('impide guardar el tema si la cuenta o la sesión pierden vigencia', function (array $attributes) {
    $user = User::factory()->create($attributes);
    $this->actingAs($user)->withSession(['identity.version' => 0])
        ->patchJson('/perfil/tema', ['theme' => 'dark'])->assertRedirect('/login');
    $this->assertGuest();
    $this->assertDatabaseHas('users', ['id' => $user->id, 'theme' => 'system']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'account.theme_changed']);
})->with([
    'cuenta inactiva' => [['active' => false]],
    'cuenta vencida' => [['expires_at' => '2000-01-01']],
    'sesión revocada' => [['session_version' => 1]],
]);
