<?php

use App\Models\User;
use App\Support\DeliverNotice;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;

it('revierte la operación si falla la bitácora obligatoria', function () {
    $user = User::factory()->create();
    expect(fn () => DB::transaction(function () use ($user) {
        DB::table('users')->where('id', $user->id)->update(['name' => 'Nombre nuevo']);
        Audit::record(str_repeat('x', 300), 'user', $user->id);
    }))->toThrow(QueryException::class);
    expect($user->fresh()->name)->toBe($user->name);
});

it('conserva un solo aviso por evento y destinatario y lo aísla del resto', function () {
    [$a,$b] = User::factory()->count(2)->create();
    Inbox::send($a->id, 'test:1', 'Aviso reservado');
    Inbox::send($a->id, 'test:1', 'Otro envío');
    Inbox::send($b->id, 'test:1', 'Segundo');
    expect(DB::table('inbox_messages')->count())->toBe(2);
    $id = DB::table('inbox_messages')->where('user_id', $a->id)->value('id');
    $this->actingAs($b)->post("/bandeja/$id")->assertNotFound();
    $this->actingAs($a)->post("/bandeja/$id")->assertRedirect();
    expect(DB::table('inbox_messages')->where('id', $id)->value('read_at'))->not->toBeNull();
});

it('deniega Horizon y los datos corporativos a un usuario sin privilegios', function () {
    $this->actingAs(User::factory()->create());
    foreach (['/horizon', '/inventario', '/intercambio', '/terceros', '/bitacora'] as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('despacha solo tras el commit y recupera una entrega fallida sin repetir la aprobación', function () {
    Queue::fake();
    $user = User::factory()->create();
    $approve = function () use ($user) {
        Audit::record('request.approved', 'request', 123);
        Inbox::send($user->id, 'request:123', 'Aprobada', '/accesos');
        Queue::assertNothingPushed();
    };
    DB::beginTransaction();
    $approve();
    DB::rollBack();
    Queue::assertNothingPushed();
    $this->assertDatabaseCount('notice_outbox', 0);
    DB::transaction($approve);
    Queue::assertPushed(DeliverNotice::class, 1);
    $notice = DB::table('notice_outbox')->sole();
    $job = new DeliverNotice($notice->id);
    DB::statement("ALTER TABLE inbox_messages ADD CONSTRAINT simulate_notice_failure CHECK (message <> 'Aprobada')");
    expect(fn () => $job->handle())->toThrow(QueryException::class);
    DB::statement('ALTER TABLE inbox_messages DROP CONSTRAINT simulate_notice_failure');
    $this->assertDatabaseHas('notice_outbox', ['id' => $notice->id, 'delivered_at' => null]);
    $this->travel(6)->minutes();
    $this->artisan('tayka:avisos')->assertSuccessful();
    Queue::assertPushed(DeliverNotice::class, 2);
    $job->handle();
    $job->handle();
    $this->artisan('tayka:avisos')->assertSuccessful();
    Queue::assertPushed(DeliverNotice::class, 2);
    $this->assertDatabaseCount('inbox_messages', 1);
    expect(DB::table('audit_events')->where('event', 'request.approved')->count())->toBe(1);
});

it('mantiene exclusión entre servidores y bloquea ejecuciones solapadas del programador', function () {
    $jobs = collect(Schedule::events());
    expect($jobs->count())->toBeGreaterThanOrEqual(5);
    foreach ($jobs as $job) {
        expect($job->onOneServer)->toBeTrue()->and($job->withoutOverlapping)->toBeTrue();
    }
});

it('omite credenciales en la bitácora y rechaza enlaces fuera del sitio en la bandeja', function () {
    $user = User::factory()->create();
    Audit::record('account.reset', 'users', $user->id, ['detail' => ['recovery_codes' => 'temporal', 'token' => 'sensible']]);
    $changes = DB::table('audit_events')->where('event', 'account.reset')->sole()->changes;
    $this->assertStringNotContainsString('temporal', $changes);
    $this->assertStringNotContainsString('sensible', $changes);
    $this->assertStringContainsString('[reservado]', $changes);
    foreach (['//example.org', 'https://example.org', '/\\example.org', "/\n/example.org"] as $url) {
        expect(fn () => Inbox::send($user->id, 'external', 'Mensaje', $url))->toThrow(InvalidArgumentException::class);
    }
});

it('rechaza HTTP y cabeceras reenviadas sin confianza y evita guardar respuestas privadas en caché', function () {
    $this->actingAs(User::factory()->create());
    app()->instance('env', 'production');
    $this->withHeader('X-Forwarded-Proto', 'https')->get('http://localhost/bandeja')->assertForbidden();
    $response = $this->get('https://localhost/bandeja');
    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
        ->assertHeader('Referrer-Policy', 'same-origin')->assertHeader('X-Frame-Options', 'DENY');
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
});
