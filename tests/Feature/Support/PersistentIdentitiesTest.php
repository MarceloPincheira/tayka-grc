<?php

use App\Models\User;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->officer = User::factory()->create();
    DB::table('model_has_roles')->insert([
        'role_id' => DB::table('roles')->where(['name' => 'oficial', 'guard_name' => 'web'])->soleValue('id'),
        'model_type' => 'App\\Models\\User',
        'model_id' => $this->officer->id,
    ]);
});

it('reconoce la asociación histórica del rol oficial en el guard web', function () {
    $actor = $this->officer->fresh();
    expect($actor->hasRole('oficial', 'web'))->toBeTrue()
        ->and($actor->allows('manage', 'control'))->toBeTrue()
        ->and(User::role('oficial')->whereKey($actor->id)->exists())->toBeTrue();
});

it('procesa el aviso serializado original una sola vez con los permisos de entrega', function (bool $revoked) {
    $id = DB::table('notice_outbox')->insertGetId([
        'user_id' => $this->officer->id, 'key' => 'security.test.1',
        'message' => 'Aviso de prueba', 'created_at' => now(),
    ]);

    // El formato anterior es un dato del caso. Generarlo con la clase actual ocultaría una ruptura.
    $payload = json_encode([
        'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
        'data' => [
            'commandName' => 'App\\Support\\DeliverNotice',
            'command' => sprintf('O:25:"App\\Support\\DeliverNotice":1:{s:8:"noticeId";i:%d;}', $id),
        ],
    ], JSON_THROW_ON_ERROR);
    if ($revoked) {
        $this->officer->removeRole('oficial');
    }
    (new SyncJob(app(), $payload, 'sync', 'default'))->fire();
    expect(DB::table('notice_outbox')->where('id', $id)->value('delivered_at'))->not->toBeNull();
    if ($revoked) {
        $this->officer->assignRole('oficial');
    }
    (new SyncJob(app(), $payload, 'sync', 'default'))->fire();

    $this->assertDatabaseCount('inbox_messages', $revoked ? 0 : 1);
    if (! $revoked) {
        $this->assertDatabaseHas('inbox_messages', ['user_id' => $this->officer->id, 'key' => 'security.test.1']);
    }
    expect(DB::table('audit_events')->where('event', 'notice.delivery.denied')->where('object_id', $id)->count())
        ->toBe($revoked ? 1 : 0);
})->with(['entrega autorizada' => false, 'rol revocado antes de la entrega' => true]);
