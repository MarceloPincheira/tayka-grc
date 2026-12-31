<?php

use App\Models\User;
use App\Support\DeliverNotice;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\BufferedOutput;

/** @return object{actor:?int,correlation:?string,source:?string} */
function eventContext(): object
{
    return DB::selectOne("select nullif(current_setting('tayka.actor_id', true), '')::bigint as actor, nullif(current_setting('tayka.request_id',true),'') as correlation, nullif(current_setting('tayka.source',true),'') as source");
}

it('propaga la identidad de sesión y una correlación propia antes del cambio y limpia ambos después', function () {
    $actor = User::factory()->create();
    $fake = Str::uuid()->toString();
    Route::post('/prueba/eventos/{registro}', function () {
        $context = eventContext();
        DB::table('companies')->insert(['name' => 'Unidad ficticia', 'country' => 'CL']);

        return response()->json($context);
    })->middleware('web');
    $response = $this->actingAs($actor)->postJson('/prueba/eventos/dato-privado?secret=confidencial', ['actor_id' => 599, 'request_id' => $fake], ['X-Request-ID' => $fake])
        ->assertOk()->assertJsonPath('actor', $actor->id)->assertJsonPath('source', 'web');
    $requestId = $response->json('correlation');
    expect(Str::isUuid($requestId))->toBeTrue()->and($requestId)->not->toBe($fake);
    $events = DB::table('system_events')->where('request_id', $requestId)->get();
    $signal = $events->where('event', 'request.identity_ignored')->sole();
    expect($signal->actor_id)->toBe($actor->id)->and($signal->reason)->toBe('untrusted_actor')
        ->and($signal->details)->not->toContain('599');
    $event = $events->where('event', 'request.completed')->sole();
    expect($event->actor_id)->toBe($actor->id)->and($event->object_id)->toBe('prueba/eventos/{registro}')
        ->and($event->result)->toBe('ok')->and(json_decode($event->details, true))->toMatchArray(['method' => 'POST', 'status' => 200])
        ->and($events->where('event', 'data.insert')->first()->actor_id)->toBe($actor->id)
        ->and($events->toJson())->not->toContain('dato-privado', 'confidencial', $fake);
    expect((array) eventContext())->toBe(['actor' => null, 'correlation' => null, 'source' => null]);
});

it('correlaciona un rechazo con el actor correcto y no hereda su identidad en otra petición', function () {
    $actor = User::factory()->create();
    $this->actingAs($actor)->getJson('/bitacora')->assertForbidden();
    $event = DB::table('system_events')->where('event', 'request.completed')->sole();
    expect($event->actor_id)->toBe($actor->id)->and($event->result)->toBe('denied')->and($event->reason)->toBe('access_denied')
        ->and(json_decode($event->details, true)['status'])->toBe(403);
    app('auth')->forgetGuards();
    $this->getJson('/api/local?password=texto-secreto')->assertOk();
    $other = DB::table('system_events')->where('event', 'request.completed')->latest('id')->first();
    expect($other->actor_id)->toBeNull()->and($other->request_id)->not->toBe($event->request_id)
        ->and($other->details)->not->toContain('texto-secreto');
    expect(eventContext()->actor)->toBeNull();
});

it('distingue validación web con redirección, error JSON y ruta desconocida sin persistir parámetros', function () {
    Route::post('/prueba/entrada', fn () => request()->validate(['value' => 'required']))->middleware('web');
    $this->post('/prueba/entrada')->assertSessionHasErrors('value');
    $this->postJson('/prueba/entrada')->assertUnprocessable();
    $this->getJson('/sin-ruta/secreto-no-publico')->assertNotFound();
    $events = DB::table('system_events')->where('event', 'request.completed')->orderBy('id')->get();
    expect($events->pluck('result')->all())->toBe(['failed', 'failed', 'failed'])
        ->and($events->map(fn ($event) => json_decode($event->details, true)['status'])->all())->toBe([302, 422, 404])
        ->and($events->toJson())->not->toContain('secreto-no-publico');
});

it('registra el acceso fallido, el inicio y el cierre de sesión sin guardar correo o contraseña', function () {
    $user = User::factory()->withoutMfa()->create();
    $this->postJson('/login', ['email' => $user->email, 'password' => 'clave-de-prueba-falsa'])->assertUnprocessable();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/mfa');
    $this->post('/logout')->assertRedirect('/login');
    $events = DB::table('system_events')->whereIn('event', ['session.failed', 'session.login', 'session.logout'])->orderBy('id')->get();
    expect($events->pluck('event')->all())->toBe(['session.failed', 'session.login', 'session.logout'])
        ->and($events->pluck('actor_id')->all())->toBe([null, $user->id, $user->id])
        ->and($events->toJson())->not->toContain('clave-de-prueba-falsa', $user->email);
});

it('aísla trabajos incluso cuando se ejecutan dentro de una solicitud web', function () {
    $actor = User::factory()->create();
    Route::get('/prueba/trabajo', function () {
        $before = eventContext();
        DeliverNotice::dispatchSync(987654);

        return response()->json(['before' => $before, 'after' => eventContext()]);
    })->middleware('web');
    $response = $this->actingAs($actor)->getJson('/prueba/trabajo')->assertOk();
    expect($response->json('before'))->toBe($response->json('after'));
    $job = DB::table('system_events')->where('event', 'job.completed')->sole();
    expect($job->source)->toBe('queue')->and($job->actor_id)->toBeNull()->and($job->result)->toBe('ok')
        ->and($job->request_id)->not->toBe($response->json('before.correlation'))
        ->and($job->object_id)->toBe(DeliverNotice::class)
        ->and(Str::isUuid(json_decode($job->details, true)['job_id'] ?? ''))->toBeTrue();
    expect(eventContext()->correlation)->toBeNull();
});

it('reconoce tareas programadas por el nombre permitido y evita registrar argumentos o salidas', function () {
    $input = new StringInput('--token=dato-no-publico');
    $output = new BufferedOutput;
    $output->writeln('secreto-de-consola');
    event(new CommandStarting('tayka:avisos', $input, $output));
    expect((array) eventContext())->toMatchArray(['actor' => null, 'source' => 'scheduler']);
    DB::table('companies')->insert(['name' => 'Tarea de prueba', 'country' => 'CL']);
    event(new CommandFinished('tayka:avisos', $input, $output, 1));
    $event = DB::table('system_events')->where('event', 'job.completed')->sole();
    expect($event->result)->toBe('failed')->and($event->reason)->toBe('job_failed')
        ->and($event->source)->toBe('scheduler')->and($event->object_id)->toBe('tayka:avisos');
    expect(DB::table('system_events')->get()->toJson())->not->toContain('dato-no-publico', 'secreto-de-consola');
    expect((array) eventContext())->toMatchArray(['actor' => null, 'source' => null]);
});

it('conserva el fallo de segundo factor pese a la reversión sin aceptar al aspirante como autor', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
    $this->postJson('/two-factor-challenge', ['recovery_code' => 'falso-y-secreto'])->assertUnprocessable();
    $event = DB::table('system_events')->where('event', 'session.failed')->sole();
    expect($event->actor_id)->toBeNull()->and($event->reason)->toBe('authentication_failed');
    expect(DB::table('system_events')->get()->toJson())->not->toContain('falso-y-secreto');
});

it('no confunde una tarea fallida con la petición ni conserva su mensaje o sus datos', function () {
    $job = new SyncJob(app(), json_encode([
        'uuid' => (string) Str::uuid(),
        'job' => 'Illuminate\Queue\CallQueuedHandler@call',
        'data' => ['commandName' => DeliverNotice::class, 'command' => 'contenido-reservado'],
    ], JSON_THROW_ON_ERROR), 'sync', 'default');
    $this->actingAs(User::factory()->create());
    event(new JobProcessing('sync', $job));
    event(new JobAttempted('sync', $job, new RuntimeException('mensaje-privado')));
    $event = DB::table('system_events')->where('event', 'job.completed')->sole();
    expect($event->actor_id)->toBeNull()->and($event->result)->toBe('failed')
        ->and($event->details)->not->toContain('mensaje-privado', 'contenido-reservado')
        ->and(json_decode($event->details, true)['job_id'] ?? null)->toBe($job->uuid());
    expect((array) eventContext())->toMatchArray(['actor' => null, 'source' => null]);
});

it('conserva el rechazo original aunque se descarte una identidad de entrada', function () {
    Route::post('/prueba/rechazo', fn () => abort(403))->middleware('web');
    $actor = User::factory()->create();
    $this->actingAs($actor)->post('/prueba/rechazo', ['actor_id' => 'dato-no-publico'])->assertForbidden();
    $rows = DB::table('system_events')->where('object_id', 'prueba/rechazo')->orderBy('id')->get();
    expect($rows->pluck('reason')->all())->toBe(['untrusted_actor', 'access_denied'])
        ->and($rows->pluck('request_id')->unique())->toHaveCount(1)
        ->and($rows->pluck('actor_id')->unique()->all())->toBe([$actor->id])
        ->and($rows->toJson())->not->toContain('dato-no-publico');
});
