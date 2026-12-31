<?php

use App\Models\User;
use App\Support\Actions\SecurityAlerts;
use App\Support\DeliverNotice;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-06-01 10:05:00');
    config([
        'security.alerts.enabled' => true,
        'security.alerts.window_minutes' => 15,
        'security.alerts.denials.threshold' => 2,
        'security.alerts.privileges.threshold' => 1,
    ]);
});

it('cuenta las vistas denegadas junto con las descargas denegadas sin identificar el documento', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    Audit::record('version.download.denied', 'document_version', 42);
    Audit::record('version.preview', 'document_version', 43);
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $this->assertDatabaseCount('inbox_messages', 0);

    Audit::record('version.preview.denied', 'document_version', 9876, ['name' => 'Procedimiento reservado']);
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $alert = DB::table('inbox_messages')->sole();
    expect($alert->user_id)->toBe($officer->id)->and($alert->key)->toStartWith('security.denials.')
        ->and($alert->message)->toContain('umbral de 2');
    expect($alert->message)->not->toContain('Procedimiento reservado', '9876');
});

it('agrupa denegaciones sin datos privados y solo avisa a oficiales vigentes al alcanzar el umbral', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    User::factory()->create(['active' => false])->assignRole('oficial');
    User::factory()->create(['expires_at' => now()->subMinute()])->assignRole('oficial');
    $technical = User::factory()->create()->assignRole('tecnico');
    $this->actingAs($technical)->post('/accesos', [
        'user_id' => $technical->id, 'resource' => 'document', 'action' => 'manage', 'reason' => 'Reserva interna',
    ])->assertForbidden();
    $this->assertDatabaseHas('audit_events', ['event' => 'privilege.denied']);
    Audit::record('login.accepted', 'user', $technical->id);
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $this->assertDatabaseCount('notice_outbox', 0);

    Audit::record('version.download.denied', 'document_version', 'Objeto confidencial', [
        'name' => 'Reserva interna', 'email' => $technical->email, 'reason' => 'Motivo reservado',
    ]);
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    Audit::record('login.disabled', 'user', $technical->id);
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();

    foreach (['notice_outbox', 'inbox_messages'] as $table) {
        $item = DB::table($table)->sole();
        expect($item->user_id)->toBe($officer->id)->and($item->url)->toBe('/bitacora')
            ->and($item->key)->toMatch('/^security\.denials\.15\.\d+$/')
            ->and($item->message)->toBe('Accesos denegados e intentos fallidos. Se alcanzó el umbral de 2 en el intervalo de 15 min iniciado el 01/06/2026 10:00 UTC. Revisa la bitácora.');
    }
    $this->get('/bitacora')->assertForbidden();
    $this->post('/bandeja/'.DB::table('inbox_messages')->sole()->id)->assertNotFound();
    $this->actingAs($officer)->get('/bandeja')->assertInertia(fn (Page $page) => $page->has('messages.data', 1));
    $this->get('/bitacora?event=privilege.denied')->assertInertia(fn (Page $page) => $page->where('rows.data.0.event', 'privilege.denied'));
});

it('avisa por concesión y revocación de privilegios en una categoría independiente y configurable', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $target = User::factory()->create();
    config(['security.alerts.privileges.threshold' => 2]);
    $this->actingAs($officer)->post('/accesos', [
        'user_id' => $target->id, 'resource' => 'permission', 'action' => 'grant', 'starts_at' => now()->toDateTimeString(), 'permission_code' => 'document.view', 'scope_kind' => 'G', 'group_confirmed' => true, 'indefinite' => true, 'reason' => 'Revisión del expediente reservado',
    ])->assertRedirect()->assertValid();
    $request = DB::table('privilege_requests')->sole();
    $this->post("/accesos/$request->id/aprobar")->assertRedirect()->assertValid();
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $alerts = DB::table('inbox_messages')->where('key', 'like', 'security.%');
    expect($alerts->count())->toBe(0)->and($target->allows('view', 'document'))->toBeTrue();

    $this->post("/accesos/$request->id/revocar", ['reason' => 'Revisión finalizada'])->assertRedirect()->assertValid();
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $alert = $alerts->sole();
    expect($alert->user_id)->toBe($officer->id)->and($alert->key)->toStartWith('security.privileges.')
        ->and($alert->message)->toContain('Cambios de permisos', 'umbral de 2')
        ->and($target->allows('view', 'document'))->toBeFalse();
    $this->assertDatabaseHas('audit_events', ['event' => 'privilege.granted']);
    $this->assertDatabaseHas('audit_events', ['event' => 'privilege.revoked']);
});

it('recupera el intervalo anterior y separa por fecha los avisos de la política configurada', function () {
    User::factory()->create()->assignRole('oficial');
    config([
        'security.alerts.enabled' => false,
        'security.alerts.window_minutes' => 10,
        'security.alerts.denials.threshold' => 1,
        'security.alerts.denials.events' => ['login.disabled'],
    ]);
    Audit::record('login.disabled', 'user', 'unknown');
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $this->assertDatabaseCount('notice_outbox', 0);
    $this->travelTo('2026-06-01 10:10:00');
    config(['security.alerts.enabled' => true]);
    Audit::record('login.failed', 'user', 'unknown');
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    expect(DB::table('inbox_messages')->sole()->message)->toContain('01/06/2026 10:00 UTC');
    Audit::record('login.disabled', 'user', 'unknown');
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $this->assertDatabaseCount('inbox_messages', 2);
    expect(DB::table('inbox_messages')->latest('id')->value('message'))->toContain('01/06/2026 10:10 UTC');
    $this->travel(21)->minutes();
    User::factory()->create()->assignRole('oficial');
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $this->assertDatabaseCount('inbox_messages', 2);
});

it('mantiene la denegación y su bitácora si falla una bandeja y recupera el aviso sin duplicar otros destinatarios', function () {
    $first = User::factory()->create()->assignRole('oficial');
    $second = User::factory()->create()->assignRole('oficial');
    $tech = User::factory()->create()->assignRole('tecnico');
    config(['security.alerts.denials.threshold' => 1]);
    DB::statement("ALTER TABLE notice_outbox ADD CONSTRAINT no_notice_for_test CHECK (user_id <> $first->id)");
    $this->actingAs($tech)->post('/accesos', [
        'user_id' => $tech->id, 'resource' => 'document', 'action' => 'manage', 'reason' => 'Revisión de seguridad',
    ])->assertForbidden();
    $this->artisan('tayka:alertas-seguridad')->expectsOutputToContain('Quedan alertas de seguridad sin registrar')->assertFailed();
    expect(DB::table('inbox_messages')->sole()->user_id)->toBe($second->id)
        ->and($tech->allows('manage', 'document'))->toBeFalse();
    DB::statement('ALTER TABLE notice_outbox DROP CONSTRAINT no_notice_for_test');
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    expect(DB::table('inbox_messages')->orderBy('user_id')->pluck('user_id')->all())->toBe([$first->id, $second->id])
        ->and(DB::table('audit_events')->where('event', 'privilege.denied')->count())->toBe(1);
    $this->assertDatabaseCount('notice_outbox', 2);
    $this->assertDatabaseCount('privilege_requests', 0);
});

it('omite eventos revertidos y señala una política inválida o la falta de destinatario', function () {
    DB::beginTransaction();
    Audit::record('privilege.granted', 'privilege_request', 5);
    DB::rollBack();
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    Audit::record('privilege.revoked', 'privilege_request', 2);
    $this->artisan('tayka:alertas-seguridad')->assertFailed();
    $this->assertDatabaseCount('notice_outbox', 0);
    config(['security.alerts.window_minutes' => 0]);
    expect(fn () => SecurityAlerts::run())->toThrow(InvalidArgumentException::class);
    config(['security.alerts.window_minutes' => 10, 'security.alerts.denials.threshold' => 0]);
    expect(fn () => SecurityAlerts::run())->toThrow(InvalidArgumentException::class);
});

it('oculta una alerta ya entregada al perder el rol de oficial', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    Audit::record('privilege.revoked', 'privilege_request', 5);
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    $message = DB::table('inbox_messages')->sole();
    $officer->removeRole('oficial');
    $this->actingAs($officer->refresh())->get('/bandeja')->assertInertia(fn (Page $page) => $page->has('messages.data', 0));
    $this->get('/')->assertInertia(fn (Page $page) => $page->has('inbox', 0));
    $this->post("/bandeja/$message->id")->assertNotFound();
    $this->get('/bitacora')->assertForbidden();
});

it('revalida al oficial al consumir la cola y descarta la entrega después de una revocación', function () {
    Queue::fake();
    $officer = User::factory()->create()->assignRole('oficial');
    Audit::record('privilege.granted', 'privilege_request', 5);
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    Queue::assertPushed(DeliverNotice::class, 1);
    $outbox = DB::table('notice_outbox')->sole();
    $officer->removeRole('oficial');
    $job = new DeliverNotice($outbox->id);
    $job->handle();
    $officer->assignRole('oficial');
    $job->handle();
    $this->artisan('tayka:alertas-seguridad')->assertSuccessful();
    Queue::assertPushed(DeliverNotice::class, 1);
    $this->assertDatabaseCount('inbox_messages', 0);
    $this->assertDatabaseHas('audit_events', ['event' => 'notice.delivery.denied', 'object_id' => (string) $outbox->id]);
});
