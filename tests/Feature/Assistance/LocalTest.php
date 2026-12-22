<?php

use App\Extension\Models\ExtensionProof;
use App\Mcp\Services\Connector;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::set('private', Storage::fake('intake-'.getmypid()));
    $this->holder = User::factory()->create()->assignRole('oficial');
    $this->company = DB::table('companies')->insertGetId(['name' => 'Sucursal de ensayo', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Custodia de prueba']);
});

/** @param list<string> $operations
 * @param  list<string>  $classes
 * @return array{int, string}
 */
function localConsent(User $holder, array $operations = ['read'], string $client = 'code', array $classes = ['restricted']): array
{
    $policy = ['account' => $holder->id, 'client' => $client, 'operations' => $operations, 'classes' => $classes];
    test()->actingAs($holder)->post('/asistencia-local/reglas', $policy)->assertRedirect()->assertSessionHasNoErrors();
    $request = test()->postJson('/api/local/device', ['client' => $client])->assertCreated()->json();
    test()->get('/asistencia-local?code='.$request['code'])->assertOk()->assertSee('restricted');
    test()->post('/asistencia-local/autorizar', ['code' => $request['code'], 'accept' => true, 'operations' => $operations, 'classes' => $classes])->assertRedirect()->assertSessionHasNoErrors();
    $grant = test()->postJson('/api/local/token', ['secret' => $request['secret']])->assertOk()->json();
    test()->postJson('/api/local/token', ['secret' => $request['secret']])->assertUnauthorized();

    return [$grant['id'], $grant['access_token']];
}

it('distingue el canje pendiente del completado en Asistencia local y Mi perfil sin exponer secretos ni otras sesiones', function () {
    $session = [
        'client' => 'code', 'destination' => Connector::issuer(), 'user_id' => $this->holder->id,
        'session_version' => $this->holder->session_version, 'expires_at' => now()->addMinutes(5),
    ];
    $waiting = DB::table('local_sessions')->insertGetId(['code' => 'pendiente', 'verifier' => hash('sha256', 'ensayo')] + $session);
    $active = DB::table('local_sessions')->insertGetId(['code' => 'activa', 'digest' => hash('sha256', 'muestra')] + $session);
    DB::table('local_sessions')->insert(['code' => 'revocada', 'revoked_at' => now()] + $session);
    DB::table('local_sessions')->insert(['code' => 'vencida', 'expires_at' => now()->subMinute()] + $session);
    DB::table('local_sessions')->insert(['code' => 'ajena', 'user_id' => User::factory()->create()->id] + $session);
    DB::table('local_sessions')->insert(['code' => 'invalidada', 'session_version' => $this->holder->session_version + 1] + $session);
    DB::table('local_sessions')->insert(['code' => 'otro-servidor', 'destination' => 'https://otro.example.test'] + $session);

    $connections = $this->actingAs($this->holder)->get('/asistencia-local')->assertOk()->inertiaProps('connections');
    expect($connections)->toHaveCount(2);
    expect(array_column($connections, 'connected', 'id'))->toBe([$active => true, $waiting => false]);
    foreach ($connections as $connection) {
        expect(array_keys($connection))->toEqualCanonicalizing([
            'id', 'client', 'destination', 'operations', 'classes', 'expires_at', 'connected', 'content', 'restricted_content',
        ]);
    }

    $profile = $this->get('/perfil?tab=conexiones')->assertOk();
    expect($profile->inertiaProps('connections'))->toBe([]);
    expect($profile->inertiaProps('localConnections'))->toEqual(array_map(fn ($connection) => [
        'id' => $connection['id'], 'client' => $connection['client'], 'destination' => $connection['destination'],
        'expires_at' => $connection['expires_at'], 'connected' => $connection['connected'],
    ], $connections));
});

it('refleja el retiro parcial de contenido restringido antes de revisar un fragmento', function () {
    [$connection] = localConsent($this->holder, ['content'], classes: ['internal', 'restricted']);
    $destination = fn () => $this->get('/asistencia-local')->assertOk()->inertiaProps('connections.0');
    expect($destination())->toMatchArray(['content' => true, 'restricted_content' => true]);
    $this->post('/asistencia-local/reglas', [
        'account' => $this->holder->id, 'client' => 'code', 'operations' => ['content'], 'classes' => ['internal'],
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($destination())->toMatchArray(['content' => true, 'restricted_content' => false]);
    $this->get('/asistencia-local?type=training&id=1&connection='.$connection)->assertForbidden();
});

it('exige segundo factor y habilitación, limita herramientas por conexión y revoca sin afectar a otra', function () {
    $this->getJson('/api/local')->assertOk()->assertJsonPath('protocol', 'tayka-local-v1');
    $req = $this->postJson('/api/local/device', ['client' => 'code'])->assertCreated()->json();
    $this->postJson('/api/local/token', ['secret' => $req['secret']])->assertStatus(202);
    $user = User::factory()->create(['two_factor_confirmed_at' => null]);
    $this->actingAs($user)->post('/asistencia-local/autorizar', ['code' => $req['code'], 'accept' => true, 'operations' => ['read'], 'classes' => ['restricted']])->assertRedirect('/login');
    $this->actingAs($this->holder)->post('/asistencia-local/autorizar', ['code' => $req['code'], 'accept' => true, 'operations' => ['read'], 'classes' => ['restricted']])->assertForbidden();
    [$id,$token] = localConsent($this->holder);
    [, $second] = localConsent($this->holder, ['read'], 'desktop');
    $this->withToken($token)->postJson('/api/local/tools')->assertOk()->assertJsonCount(1, 'tools')->assertJsonPath('tools.0.name', 'consultar');
    $this->postJson('/api/local/tools', ['tool' => 'consultar', 'args' => ['module' => 'risks', 'actor_id' => 1, 'text' => 'texto reservado']])->assertForbidden();
    $this->postJson('/api/local/tools', ['tool' => 'proponer', 'args' => []])->assertForbidden();
    $this->actingAs(User::factory()->create())->delete('/asistencia-local/'.$id)->assertNotFound();
    $this->actingAs($this->holder)->delete('/asistencia-local/'.$id)->assertRedirect();
    $this->withToken($token)->postJson('/api/local/tools')->assertUnauthorized();
    $this->withToken($second)->postJson('/api/local/tools')->assertOk();
    expect(DB::table('audit_events')->where('event', 'like', 'local.%')->pluck('changes')->implode(''))->not->toContain('texto reservado', $token);
    $this->assertDatabaseHas('audit_events', ['event' => 'local.call', 'user_id' => $this->holder->id, 'result' => 'denied']);
});

it('consulta módulos sin contenido, pagina tras autorizar y aplica reclasificación y retiro de permisos en cada petición', function () {
    [, $token] = localConsent($this->holder);
    foreach (['Uno', 'Dos'] as $name) {
        DB::table('assets')->insert(['name' => $name, 'company_id' => $this->company, 'sensitivity' => 'reservado']);
    }
    $this->withToken($token);
    foreach (['assets', 'services', 'processes', 'contracts', 'integrations', 'controls', 'maturity', 'risks', 'actions', 'audits', 'incidents', 'documents', 'evidence', 'legal', 'diligence', 'exchange', 'communication', 'audit_events', 'continuity', 'training', 'changes', 'privacy', 'cuts', 'inbox', 'intake', 'access', 'committee', 'dashboard', 'companies', 'supplier_services', 'positions', 'connections'] as $module) {
        $page = $this->postJson('/api/local/tools', ['tool' => 'consultar', 'args' => ['module' => $module, 'limit' => 1]])->assertOk()->assertDontSee('reservado')->json();
        if ($module === 'assets') {
            expect($page['items'][0]['company_id'])->toBe($this->company)->and($page['next_after'])->toBeInt();
        }
    }
    $this->post('/asistencia-local/reglas', ['account' => $this->holder->id, 'client' => 'code', 'operations' => ['read'], 'classes' => ['internal']])->assertRedirect();
    $this->postJson('/api/local/tools', ['tool' => 'consultar', 'args' => ['module' => 'assets', 'after' => 1]])->assertForbidden();
});

it('entrega solo el fragmento aprobado una vez, separa interpretación y confirma una modificación exacta tras revisión', function () {
    [$connection,$token] = localConsent($this->holder, ['read', 'content', 'propose', 'write']);
    $fragment = "Datos de ensayo\nCustodia de prueba";
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [UploadedFile::fake()->createWithContent('acta.txt', "Valor reservado\n".$fragment)]])->assertRedirect();
    $source = DB::table('intake_sources')->value('id');
    $share = ['connection' => $connection, 'type' => 'source', 'id' => $source];
    $preview = $this->get('/asistencia-local?'.http_build_query($share))->assertOk()->inertiaProps('preview');
    $this->post('/asistencia-local/compartir', $share + ['revision' => $preview['revision'], 'fragment' => 'Dato inventado', 'accept' => true])->assertUnprocessable();
    $this->post('/asistencia-local/compartir', $share + ['revision' => $preview['revision'], 'fragment' => $fragment, 'accept' => true])->assertRedirect()->assertSessionHasNoErrors();
    $id = DB::table('local_fragments')->value('id');
    $call = ['tool' => 'recibir', 'args' => ['id' => $id]];
    $this->withToken($token)->postJson('/api/local/tools', $call)->assertOk()->assertJsonPath('fragment', $fragment)->assertDontSee('reservado');
    $this->postJson('/api/local/tools', $call)->assertForbidden();
    $this->postJson('/api/local/tools', ['tool' => 'sugerir', 'args' => ['type' => 'source', 'id' => $source, 'sources' => [$id], 'text' => 'Borrador de cotejo']])->assertOk();
    $this->get('/incorporacion/'.DB::table('intake_batches')->value('id'))->assertSee('Borrador de cotejo');
    $args = ['company' => $this->company, 'name' => 'Datos de ensayo', 'owner_position_id' => $this->position, 'sources' => [$id]];
    $this->postJson('/api/local/tools', ['tool' => 'proponer', 'args' => $args + ['status' => 'approved']])->assertForbidden();
    $proposal = $this->postJson('/api/local/tools', ['tool' => 'proponer', 'args' => $args])->assertOk()->json('id');
    $this->assertDatabaseCount('processes', 0);
    $decision = ['action' => 'confirm', 'revision' => $this->get('/asistencia-local')->inertiaProps('proposals.0.revision')];
    $this->post('/asistencia-local/propuestas/'.$proposal, $decision)->assertRedirect();
    $this->post('/asistencia-local/propuestas/'.$proposal, $decision)->assertStatus(409);
    $this->assertDatabaseCount('processes', 1);
    $pid = DB::table('processes')->value('id');
    $edit = $this->postJson('/api/local/tools', ['tool' => 'proponer', 'args' => array_replace($args, ['name' => 'Cambio', 'target' => $pid])])->assertOk()->json('id');
    $old = $this->get('/asistencia-local')->inertiaProps('proposals.0.revision');
    DB::table('processes')->where('id', $pid)->update(['name' => 'Edición posterior']);
    $this->post('/asistencia-local/propuestas/'.$edit, ['action' => 'confirm', 'revision' => $old])->assertStatus(409);
    $this->assertDatabaseHas('processes', ['name' => 'Edición posterior']);
    $this->assertDatabaseMissing('processes', ['name' => 'Cambio']);
});

it('revalida la clasificación sobre versiones reales, limita el catálogo y deniega la baja antes del canje', function () {
    $doc = DB::table('documents')->insertGetId(['company_id' => $this->company, 'title' => 'Política', 'kind' => 'policy']);
    $version = DB::table('document_versions')->insertGetId(['company_id' => $this->company, 'document_id' => $doc, 'title' => 'Nombre protegido', 'number' => 1, 'status' => 'published', 'author_id' => $this->holder->id, 'created_at' => now(), 'confirmed_at' => now(), 'published_at' => now(), 'valid_from' => today(), 'valid_until' => today()->addDay(), 'object_key' => 'privado/original', 'mime' => 'text/plain', 'bytes' => 1, 'sha256' => hash('sha256', 'x'), 'classification' => 'internal']);
    $policy = ['account' => $this->holder->id, 'client' => 'code', 'operations' => ['read'], 'classes' => ['internal']];
    $this->actingAs($this->holder)->post('/asistencia-local/reglas', $policy)->assertRedirect();
    $request = $this->postJson('/api/local/device', ['client' => 'code'])->assertCreated()->json();
    $this->post('/asistencia-local/autorizar', ['code' => $request['code'], 'accept' => true, 'operations' => ['read'], 'classes' => ['internal']])->assertRedirect();
    $grant = $this->postJson('/api/local/token', ['secret' => $request['secret']])->assertOk()->json();
    $this->withToken($grant['access_token'])->postJson('/api/local/tools')->assertJsonPath('tools.0.inputSchema.properties.module.enum', ['documents']);
    $call = ['tool' => 'consultar', 'args' => ['module' => 'documents']];
    $this->postJson('/api/local/tools', $call)->assertOk()->assertJsonPath('items.0.id', $version)->assertDontSee('Nombre protegido');
    DB::table('document_versions')->where('id', $version)->update(['classification' => 'confidential']);
    $this->postJson('/api/local/tools', $call)->assertExactJson(['items' => [], 'next_after' => null]);
    $other = $this->postJson('/api/local/device', ['client' => 'code'])->assertCreated()->json();
    $this->post('/asistencia-local/autorizar', ['code' => $other['code'], 'accept' => true, 'operations' => ['read'], 'classes' => ['internal']])->assertRedirect();
    $this->post('/asistencia-local/reglas', array_replace($policy, ['operations' => []]))->assertRedirect();
    $this->postJson('/api/local/token', ['secret' => $other['secret']])->assertUnauthorized();
    $this->postJson('/api/local/tools')->assertJsonPath('tools', []);
    $this->postJson('/api/local/tools', $call)->assertForbidden();
});

it('impide una autorización de contenido cancelada, oculta propuestas sin fuentes y reserva la escritura a la revisión humana', function () {
    [$connection,$token] = localConsent($this->holder, ['content', 'propose']);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [UploadedFile::fake()->createWithContent('acta.txt', "Texto de ensayo\nOtros datos")]])->assertRedirect();
    $source = DB::table('intake_sources')->value('id');
    $share = ['connection' => $connection, 'type' => 'source', 'id' => $source];
    $preview = $this->get('/asistencia-local?'.http_build_query($share))->assertOk()->inertiaProps('preview');
    $this->post('/asistencia-local/compartir', $share + ['revision' => $preview['revision'], 'fragment' => 'Texto de ensayo', 'accept' => true])->assertRedirect();
    $id = DB::table('local_fragments')->value('id');
    $this->delete('/asistencia-local/fragmentos/'.$id)->assertRedirect();
    $this->withToken($token)->postJson('/api/local/tools', ['tool' => 'recibir', 'args' => ['id' => $id]])->assertForbidden();
    $proposal = $this->postJson('/api/local/tools', ['tool' => 'proponer', 'args' => ['company' => $this->company, 'name' => 'Borrador', 'owner_position_id' => $this->position, 'sources' => []]])->assertOk()->json('id');
    $view = $this->get('/asistencia-local')->inertiaProps('proposals.0');
    expect($view['pending'])->not->toBeEmpty()->and($view['writable'])->toBeFalse();
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'confirm', 'revision' => $view['revision']])->assertForbidden();
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'discard', 'revision' => $view['revision']])->assertRedirect();
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'confirm', 'revision' => $view['revision']])->assertStatus(409);
    $this->assertDatabaseCount('processes', 0);
});

it('recorre registros operativos y catálogos corporativos con paginación y sin nombres', function () {
    [, $token] = localConsent($this->holder);
    $this->withToken($token);
    DB::table('suppliers')->insert(['name' => 'Reserva de ensayo']);
    DB::table('clients')->insert(['name' => 'Reserva de ensayo']);
    foreach (['suppliers', 'clients', 'operations', 'campaigns', 'benchmarks', 'controls_catalog', 'training', 'changes', 'privacy', 'continuity'] as $module) {
        $response = $this->postJson('/api/local/tools', ['tool' => 'consultar', 'args' => ['module' => $module]])->assertOk()->assertDontSee('Reserva de ensayo');
        if (in_array($module, ['suppliers', 'clients'], true)) {
            $response->assertJsonCount(1, 'items');
        }
    }
});

it('distribuye paquetes de Claude sin datos personales ni secretos de esta instalación', function () {
    $this->actingAs($this->holder);
    foreach (['code' => 'tayka-grc.zip', 'desktop' => 'tayka-grc.mcpb'] as $client => $name) {
        $response = $this->get('/asistencia-local/instalador/'.$client)->assertOk()->assertDownload($name);
        $path = tempnam(sys_get_temp_dir(), 'extension');
        file_put_contents($path, $response->getContent());
        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue()->and($zip->getFromName('server.mjs'))->toContain('initialize');
        expect($zip->getFromName($client === 'code' ? 'install.mjs' : 'manifest.json'))->not->toContain($this->holder->email, config('app.url'));
        $zip->close();
        unlink($path);
    }
});

it('entrega el instalador local elegido sin incluir credenciales ni destinos de la instalación', function (string $client) {
    $this->get('/asistencia-local/instalador/'.$client)->assertRedirect('/login');
    $response = $this->actingAs($this->holder)->get('/asistencia-local/instalador/'.$client)
        ->assertOk()->assertDownload("tayka-grc-$client.zip");

    $path = tempnam(sys_get_temp_dir(), 'local');
    try {
        file_put_contents($path, $response->getContent());
        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue()
            ->and($zip->numFiles)->toBe(3);
        foreach (["$client.mjs", 'server.mjs', 'client.mjs'] as $file) {
            $contents = $zip->getFromName($file);
            expect($contents)->toBeString();
            expect($contents)->not->toContain($this->holder->email, config('app.url'), config('app.key'));
        }
        $zip->close();
    } finally {
        unlink($path);
    }
    $audit = DB::table('audit_events')->where('event', 'local.download')->value('changes');
    expect($audit)->toContain($client);
})->with(['chatgpt', 'codex']);

it('rechaza un cliente local ajeno al catálogo en el instalador, el dispositivo y las reglas', function () {
    $this->actingAs($this->holder)->get('/asistencia-local/instalador/web')->assertNotFound();
    $this->postJson('/api/local/device', ['client' => 'web'])->assertUnprocessable();
    $this->postJson('/asistencia-local/reglas', [
        'account' => $this->holder->id, 'client' => 'web', 'operations' => ['read'], 'classes' => ['restricted'],
    ])->assertUnprocessable();
    $this->assertDatabaseCount('local_rules', 0);
    $this->assertDatabaseCount('local_sessions', 0);
});

it('separa reglas, consentimientos y revocaciones de ChatGPT Desktop y Codex CLI', function () {
    [$desktop, $token] = localConsent($this->holder, ['read', 'content'], 'chatgpt');
    $request = $this->postJson('/api/local/device', ['client' => 'codex'])->assertCreated()->json();
    $pending = $this->get('/asistencia-local?code='.$request['code'])->assertOk()->inertiaProps('pending');
    expect($pending['client'])->toBe('codex')->and($pending['operations'])->toBeEmpty();
    $consent = [
        'code' => $request['code'], 'accept' => true, 'operations' => ['read'], 'classes' => ['restricted'],
    ];
    $this->post('/asistencia-local/autorizar', $consent)->assertForbidden();
    $this->post('/asistencia-local/autorizar', $consent + ['client' => 'chatgpt'])->assertUnprocessable();
    [, $cli] = localConsent($this->holder, ['read'], 'codex');
    $this->withToken($token)->postJson('/api/local/tools')->assertOk()->assertSee('recibir');
    $this->withToken($cli)->postJson('/api/local/tools')->assertOk()->assertDontSee('recibir');
    $this->actingAs($this->holder)->delete('/asistencia-local/'.$desktop)->assertRedirect();
    $this->withToken($token)->postJson('/api/local/tools')->assertUnauthorized();
    $this->withToken($cli)->postJson('/api/local/tools')->assertOk()->assertSee('consultar');
    $events = DB::table('audit_events')->whereIn('event', ['local.consent', 'local.revoked'])->pluck('changes')->implode('');
    expect($events)->toContain('chatgpt', 'codex');
    expect($events)->not->toContain($token, $cli);
});

it('señala datos no respaldados por la fuente y permite corregir y confirmar solo la nueva versión', function () {
    [$connection,$token] = localConsent($this->holder, ['content', 'propose', 'write']);
    $fragment = "Archivo de ensayo\nCustodia de prueba";
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [UploadedFile::fake()->createWithContent('acta.txt', $fragment)]])->assertRedirect();
    $share = ['connection' => $connection, 'type' => 'source', 'id' => DB::table('intake_sources')->value('id')];
    $preview = $this->get('/asistencia-local?'.http_build_query($share))->assertOk()->inertiaProps('preview');
    $this->post('/asistencia-local/compartir', $share + ['revision' => $preview['revision'], 'fragment' => $fragment, 'accept' => true])->assertRedirect();
    $id = DB::table('local_fragments')->value('id');
    $this->withToken($token)->postJson('/api/local/tools', ['tool' => 'recibir', 'args' => ['id' => $id]])->assertOk();
    $proposal = $this->postJson('/api/local/tools', ['tool' => 'proponer', 'args' => ['company' => $this->company, 'name' => 'Valor sin respaldo', 'owner_position_id' => $this->position, 'sources' => [$id]]])->assertOk()->json('id');
    $view = $this->get('/asistencia-local')->inertiaProps('proposals.0');
    expect($view['pending'])->not->toBeEmpty();
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'confirm', 'revision' => $view['revision']])->assertForbidden();
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'edit', 'name' => 'Archivo de ensayo', 'owner_position_id' => $this->position, 'revision' => $view['revision']])->assertRedirect();
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'confirm', 'revision' => $view['revision']])->assertStatus(409);
    $revision = $this->get('/asistencia-local')->inertiaProps('proposals.0.revision');
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'confirm', 'revision' => $revision, 'name' => 'Alterado'])->assertForbidden();
    $this->post('/asistencia-local/propuestas/'.$proposal, ['action' => 'confirm', 'revision' => $revision])->assertRedirect();
    $this->assertDatabaseHas('processes', ['name' => 'Archivo de ensayo']);
});

it('audita canje y denegación con sus referencias, sin admitir identidades en la petición de credenciales', function () {
    $this->actingAs($this->holder)->post('/asistencia-local/reglas', [
        'account' => $this->holder->id, 'client' => 'desktop', 'operations' => ['read'], 'classes' => ['restricted'],
    ])->assertRedirect();
    $request = $this->postJson('/api/local/device', ['client' => 'desktop'])->assertCreated()->json();
    $this->post('/asistencia-local/autorizar', [
        'code' => $request['code'], 'accept' => true, 'operations' => ['read'], 'classes' => ['restricted'],
    ])->assertRedirect();
    $this->postJson('/api/local/token', ['secret' => $request['secret'], 'user_id' => 1])->assertForbidden();
    app('auth')->forgetGuards();
    $grant = $this->postJson('/api/local/token', ['secret' => $request['secret']])->assertOk()->json();
    $this->assertDatabaseHas('audit_events', [
        'event' => 'local.exchange', 'result' => 'ok', 'user_id' => $this->holder->id, 'object_id' => (string) $grant['id'],
    ]);
    $this->withToken($grant['access_token'])->postJson('/api/local/tools', [
        'tool' => 'proponer', 'args' => ['name' => 'Texto privado'],
    ])->assertForbidden();
    $details = DB::table('audit_events')->where(['event' => 'local.call', 'result' => 'denied'])->value('changes');
    expect($details)->toContain('proponer', 'desktop');
    expect($details)->not->toContain('Texto privado', $grant['access_token'], $request['secret']);
});

it('impide mezclar fragmentos de otros originales en la interpretación de una fuente', function () {
    [$connection, $token] = localConsent($this->holder, ['content', 'propose']);
    $ids = [];
    foreach (['Uno', 'Dos'] as $name) {
        $file = UploadedFile::fake()->createWithContent('registro.txt', $name);
        $this->post('/incorporacion', ['company' => $this->company, 'files' => [$file]])->assertRedirect();
        $source = DB::table('intake_sources')->latest('id')->value('id');
        $share = ['connection' => $connection, 'type' => 'source', 'id' => $source];
        $preview = $this->get('/asistencia-local?'.http_build_query($share))->assertOk()->inertiaProps('preview');
        $this->post('/asistencia-local/compartir', $share + [
            'revision' => $preview['revision'], 'fragment' => $name, 'accept' => true,
        ])->assertRedirect();
        $id = DB::table('local_fragments')->latest('id')->value('id');
        $this->withToken($token)->postJson('/api/local/tools', ['tool' => 'recibir', 'args' => ['id' => $id]])->assertOk();
        $ids[] = $id;
    }
    $this->postJson('/api/local/tools', ['tool' => 'sugerir', 'args' => [
        'type' => 'source', 'id' => $source, 'sources' => $ids, 'text' => 'Información de otro lote',
    ]])->assertForbidden();
    $this->assertDatabaseCount('local_proposals', 0);
});

it('deja pendiente un cargo sin respaldo y exige repetir la revisión si cambia el catálogo de cargos', function () {
    [$connection, $token] = localConsent($this->holder, ['content', 'propose', 'write']);
    $other = DB::table('positions')->insertGetId(['name' => 'Otro responsable']);
    $fragment = "Cierre de ensayo\nCustodia de prueba";
    $file = UploadedFile::fake()->createWithContent('registro.txt', $fragment);
    $this->post('/incorporacion', ['company' => $this->company, 'files' => [$file]])->assertRedirect();
    $source = DB::table('intake_sources')->value('id');
    $share = ['connection' => $connection, 'type' => 'source', 'id' => $source];
    $preview = $this->get('/asistencia-local?'.http_build_query($share))->assertOk()->inertiaProps('preview');
    $this->post('/asistencia-local/compartir', $share + [
        'revision' => $preview['revision'], 'fragment' => $fragment, 'accept' => true,
    ])->assertRedirect();
    $id = DB::table('local_fragments')->value('id');
    $this->withToken($token)->postJson('/api/local/tools', ['tool' => 'recibir', 'args' => ['id' => $id]])->assertOk();
    $proposal = $this->postJson('/api/local/tools', ['tool' => 'proponer', 'args' => [
        'company' => $this->company, 'name' => 'Cierre de ensayo', 'owner_position_id' => $other, 'sources' => [$id],
    ]])->assertOk()->json('id');
    $view = $this->get('/asistencia-local')->inertiaProps('proposals.0');
    expect($view['pending'])->not->toBeEmpty();
    $route = '/asistencia-local/propuestas/'.$proposal;
    $this->post($route, ['action' => 'confirm', 'revision' => $view['revision']])->assertForbidden();
    $this->post($route, [
        'action' => 'edit', 'revision' => $view['revision'], 'name' => 'Cierre de ensayo', 'owner_position_id' => $this->position,
    ])->assertRedirect();
    $updated = $this->get('/asistencia-local')->inertiaProps('proposals.0');
    expect($updated['pending'])->toBe([]);
    DB::table('positions')->where('id', $this->position)->update(['name' => 'Cargo modificado']);
    $this->post($route, ['action' => 'confirm', 'revision' => $updated['revision']])->assertStatus(409);
    $this->assertDatabaseCount('processes', 0);
});

it('autoriza solo el fragmento elegido de una presentación de capacitación y revalida la versión', function () {
    [$connection,$token] = localConsent($this->holder, ['read', 'content'], 'chatgpt');
    $id = DB::table('training_campaigns')->insertGetId(['company_id' => $this->company, 'owner_position_id' => $this->position,
        'name' => 'Curso de prueba', 'author_id' => $this->holder->id, 'version' => 1, 'areas' => '[]', 'positions' => '[]', 'objective' => 'Practicar',
        'starts_on' => today(), 'due_on' => today()->addDays(7), 'attendance_required' => true]);
    $pdf = new Dompdf\Dompdf;
    $pdf->loadHtml('<p>Diapositiva de ensayo</p>');
    $pdf->render();
    $proof = ExtensionProof::store($this->holder, UploadedFile::fake()->createWithContent('curso.pdf', $pdf->output()));
    $version = ['record_id' => $id, 'author_id' => $this->holder->id, 'details' => json_encode(['material' => 'Lectura de ejemplo', 'presentation_id' => $proof, 'quiz' => [['correct' => 'Secreto de prueba']]])];
    DB::table('training_materials')->insert(['version' => 1] + $version);
    $entry = $this->get("/asistencia-local?type=training&id=$id")->assertOk();
    expect($entry->inertiaProps('campaign'))->toBe(['id' => $id, 'name' => 'Curso de prueba'])
        ->and($entry->inertiaProps('preview'))->toBeNull();
    $this->assertDatabaseCount('local_fragments', 0);
    $share = ['connection' => $connection, 'type' => 'training', 'id' => $id];
    $preview = $this->get('/asistencia-local?'.http_build_query($share))->assertOk()->inertiaProps('preview');
    expect($preview['text'])->toContain('Diapositiva de ensayo')->and(str_contains($preview['text'], 'Secreto de prueba'))->toBeFalse();
    foreach (['Diapositiva de ensayo', 'Lectura de ejemplo'] as $fragment) {
        $this->post('/asistencia-local/compartir', $share + ['revision' => $preview['revision'], 'fragment' => $fragment, 'accept' => true])->assertValid()->assertRedirect();
    }
    $ids = DB::table('local_fragments')->orderBy('id')->pluck('id');
    $this->withToken($token)->postJson('/api/local/tools', ['tool' => 'recibir', 'args' => ['id' => $ids[0]]])->assertOk()->assertJsonPath('fragment', 'Diapositiva de ensayo')->assertDontSee('Lectura de ejemplo');
    DB::table('training_materials')->insert(['version' => 2] + $version);
    DB::table('training_campaigns')->where('id', $id)->update(['version' => 2]);
    $this->postJson('/api/local/tools', ['tool' => 'recibir', 'args' => ['id' => $ids[1]]])->assertForbidden();
});
