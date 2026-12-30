<?php

use App\Models\User;
use App\Risk\Actions\Committee;
use App\Support\DeliverNotice;
use App\Support\Services\Inbox;
use App\Workspace\Queries\InboxQuery;
use App\Workspace\Queries\PersonalWorkQuery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Filial', 'country' => 'CL']);
});

function noticePolicy(int $company, User $reader): int
{
    $doc = DB::table('documents')->insertGetId(['company_id' => $company, 'title' => 'Datos reservados', 'kind' => 'policy']);
    DB::table('document_readers')->insert(['document_id' => $doc, 'user_id' => $reader->id, 'granted_at' => now()]);

    return DB::table('document_versions')->insertGetId([
        'company_id' => $company, 'document_id' => $doc, 'author_id' => User::factory()->create()->id,
        'title' => 'Datos reservados', 'number' => 1, 'status' => 'approved', 'object_key' => "compliance/privado-$doc",
        'sha256' => hash('sha256', 'abc'), 'bytes' => 3, 'mime' => 'text/plain', 'valid_from' => today(),
        'valid_until' => today()->addMonth(), 'created_at' => now(), 'confirmed_at' => now(),
    ]);
}

it('resume los tres últimos avisos visibles, cuenta todos los pendientes y no marca lecturas al consultar', function () {
    foreach (range(1, 5) as $number) {
        Inbox::send($this->member->id, "aviso:$number", "Aviso $number", '/accesos');
    }
    DB::table('inbox_messages')->where('key', 'aviso:4')->update(['read_at' => now()]);
    DB::table('inbox_messages')->insert(['user_id' => $this->member->id, 'key' => 'voto.999', 'message' => 'Fuera de plazo']);
    $other = User::factory()->create();
    Inbox::send($other->id, 'personal', 'Otra cuenta');
    $foreign = DB::table('inbox_messages')->where('user_id', $other->id)->sole();

    $response = $this->getJson('/bandeja/resumen?user_id='.$other->id)->assertOk()
        ->assertJsonPath('unread', 4)->assertJsonCount(3, 'messages')
        ->assertJsonPath('messages.0.message', 'Aviso 5')->assertJsonPath('messages.0.read_at', null)
        ->assertJsonPath('messages.1.message', 'Aviso 4')->assertJsonPath('messages.2.message', 'Aviso 3')
        ->assertJsonMissingPath('messages.0.user_id')->assertJsonMissingPath('messages.0.key')->assertJsonMissingPath('messages.0.url');
    expect($response->json('messages.1.read_at'))->not->toBeNull()
        ->and($response->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $this->post("/bandeja/$foreign->id/abrir", ['user_id' => $other->id])->assertNotFound();
    expect(DB::table('inbox_messages')->whereNotNull('read_at')->count())->toBe(1);
    $this->assertDatabaseMissing('audit_events', ['event' => 'notice.read']);
});

it('abre el destino interno del aviso y comparte la lectura idempotente con el marcado manual', function () {
    $destination = '/evidencias?view=lecturas#pendientes';
    Inbox::send($this->member->id, 'lecturas', 'Aviso de lectura', $destination);
    $id = DB::table('inbox_messages')->sole()->id;
    $this->getJson('/bandeja/resumen')->assertJsonPath('messages.0.action', 'Abrir registro')->assertJsonMissingPath('messages.0.url');
    $this->post("/bandeja/$id/abrir", ['url' => 'https://example.invalid'])->assertRedirect($destination);
    $time = DB::table('inbox_messages')->sole()->read_at;
    expect($time)->not->toBeNull();
    $this->travel(1)->minute();
    $this->post("/bandeja/$id/abrir")->assertRedirect($destination);
    $this->from('/bandeja')->post("/bandeja/$id")->assertRedirect('/bandeja');
    $this->getJson('/bandeja/resumen')->assertJsonPath('unread', 0)->assertJsonPath('messages.0.id', $id);
    expect(DB::table('inbox_messages')->sole()->read_at)->toBe($time);
    $this->assertDatabaseHas('audit_events', ['user_id' => $this->member->id, 'event' => 'notice.read', 'object_id' => (string) $id]);
    expect(DB::table('audit_events')->where('event', 'notice.read')->count())->toBe(1);
});

it('vuelve a la bandeja si el aviso carece de una ruta interna válida', function (?string $url) {
    $id = DB::table('inbox_messages')->insertGetId(['user_id' => $this->member->id, 'key' => 'personal', 'message' => 'Aviso', 'url' => $url]);
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->where('messages.data.0.action', null)->where('messages.data.0.url', null));
    $this->post("/bandeja/$id/abrir", ['url' => '/accesos'])->assertRedirect('/bandeja');
    expect(DB::table('inbox_messages')->sole()->read_at)->not->toBeNull();
})->with([null, 'https://example.invalid', '//example.invalid', '/\\example.invalid', "/\n/example.invalid"]);

it('oculta los avisos del documento revocado en lista, resumen, contador y marcado sin perder el histórico', function () {
    $version = noticePolicy($this->company, $this->member);
    Inbox::send($this->member->id, "policy.approved.$version", 'Datos reservados', '/evidencias?view=lecturas');
    $id = DB::table('inbox_messages')->sole()->id;
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->where('auth.unread', 1)->where('messages.data.0.message', 'Datos reservados'));
    DB::table('document_readers')->update(['revoked_at' => now()]);
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('auth.unread', 0)->has('inbox', 0));
    foreach (['/bandeja', '/bandeja?unread=1'] as $url) {
        $this->get($url)->assertInertia(fn (Page $p) => $p->has('messages.data', 0)->where('auth.unread', 0));
    }
    $this->post("/bandeja/$id")->assertNotFound();
    $this->post("/bandeja/$id/abrir")->assertNotFound();
    $this->getJson('/bandeja/resumen')->assertExactJson(['messages' => [], 'unread' => 0]);
    $this->assertDatabaseHas('inbox_messages', ['id' => $id, 'read_at' => null]);
});

it('abre una aprobación histórica en gestión y al publicar cambia al lector sin confirmar la lectura', function () {
    $version = noticePolicy($this->company, $this->member);
    $this->member->assignRole('oficial');
    Inbox::send($this->member->id, "policy.approved.$version", 'Aprobación de versión 1', '/evidencias?view=lecturas');
    $id = DB::table('inbox_messages')->sole()->id;
    $target = "/evidencias?view=documentos&version_id=$version";
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->where('messages.data.0.url', $target)
        ->where('messages.data.0.action', 'Publicar versión')->missing('messages.data.0.key'));
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('inbox.0.url', $target)
        ->where('inbox.0.action', 'Publicar versión')->missing('inbox.0.key'));
    $this->getJson('/bandeja/resumen')->assertJsonPath('messages.0.action', 'Publicar versión')
        ->assertJsonMissingPath('messages.0.key')->assertJsonMissingPath('messages.0.url');
    $this->post("/bandeja/$id/abrir", ['url' => '/otra'])->assertRedirect($target);
    $this->assertDatabaseHas('document_versions', ['id' => $version, 'status' => 'approved']);
    DB::table('document_versions')->where('id', $version)->update(['status' => 'published', 'published_at' => now(), 'reading_days' => 10]);
    $this->post("/bandeja/$id/abrir")->assertRedirect("/evidencias?view=lecturas&reading_id=$version");
    $this->getJson('/bandeja/resumen')->assertJsonPath('messages.0.action', 'Leer documento');
    $this->assertDatabaseCount('document_readings', 0);
    expect(DB::table('audit_events')->where('event', 'notice.read')->count())->toBe(1);
});

it('distingue una aprobación informativa de una lectura vigente y vuelve a comprobar el plazo', function () {
    $version = noticePolicy($this->company, $this->member);
    Inbox::send($this->member->id, "policy.approved.$version", 'Versión aprobada', '/evidencias?view=lecturas');
    $id = DB::table('inbox_messages')->sole()->id;
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->where('messages.data.0.action', null)
        ->where('messages.data.0.url', null)->where('messages.data.0.hint', fn ($hint) => str_contains($hint, 'publicación')));
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('inbox.0.action', null)->where('inbox.0.url', null)->has('inbox.0.hint'));
    $this->getJson('/bandeja/resumen')->assertJsonPath('messages.0.action', null)->assertJsonMissingPath('messages.0.url')
        ->assertJsonStructure(['messages' => [['hint']]]);
    $this->from('/bandeja')->post("/bandeja/$id")->assertRedirect('/bandeja');
    $this->assertDatabaseMissing('inbox_messages', ['id' => $id, 'read_at' => null]);
    DB::table('document_versions')->update(['status' => 'published', 'published_at' => now(), 'reading_days' => 10]);
    Inbox::send($this->member->id, "lectura.$version", 'Lectura pendiente', '/evidencias?view=lecturas');
    $reading = DB::table('inbox_messages')->where('key', "lectura.$version")->value('id');
    $target = "/evidencias?view=lecturas&reading_id=$version";
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->where('messages.data.0.url', $target)->where('messages.data.1.url', $target));
    $this->post("/bandeja/$reading/abrir")->assertRedirect($target);
    $this->travel(2)->months();
    $this->post("/bandeja/$reading/abrir")->assertNotFound();
    $this->post("/bandeja/$id/abrir")->assertRedirect('/bandeja');
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->has('messages.data', 1)->where('messages.data.0.action', null)->has('messages.data.0.hint'));
});

it('retira la publicación cuando se sustituye la versión y limita la revisión a su responsable', function () {
    $version = noticePolicy($this->company, $this->member);
    $doc = DB::table('document_versions')->sole();
    DB::table('privilege_requests')->insert(['user_id' => $this->member->id, 'requested_by' => $this->member->id,
        'resource' => 'document', 'resource_id' => $doc->document_id, 'company_id' => $this->company, 'action' => 'manage',
        'status' => 'granted', 'reason' => 'Gestión documental', 'starts_at' => now(), 'ends_at' => now()->addDay()]);
    Inbox::send($this->member->id, "policy.approved.$version", 'Versión aprobada');
    $id = DB::table('inbox_messages')->sole()->id;
    $this->getJson('/bandeja/resumen')->assertJsonPath('messages.0.action', 'Publicar versión');
    unset($doc->id);
    DB::table('document_versions')->insert(['number' => 2, 'status' => 'draft', 'object_key' => 'compliance/'.Str::uuid()] + (array) $doc);
    $this->post("/bandeja/$id/abrir")->assertRedirect('/bandeja');
    $due = today()->toDateString();
    DB::table('review_schedules')->insert(['version_id' => $version, 'owner_id' => $this->member->id, 'due_on' => $due, 'days' => 30]);
    Inbox::send($this->member->id, "revision.$version.$due.próxima", 'Revisión próxima', '/revision-documental');
    $notice = DB::table('inbox_messages')->latest('id')->first();
    $this->getJson('/bandeja/resumen')->assertJsonPath('messages.0.action', 'Revisar versión');
    $this->post("/bandeja/$notice->id/abrir")->assertRedirect("/evidencias?view=documentos&version_id=$version&panel=aprobaciones");
    DB::table('review_schedules')->update(['owner_id' => User::factory()->create()->id]);
    $this->post("/bandeja/$notice->id/abrir")->assertNotFound();
});

it('resuelve varias aprobaciones en un lote de consultas', function () {
    $count = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        (new InboxQuery)->page($this->member, false);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $first = 0;
    foreach (range(1, 8) as $i) {
        $version = noticePolicy($this->company, $this->member);
        DB::table('inbox_messages')->insert(['user_id' => $this->member->id, 'key' => "policy.approved.$version", 'message' => 'Versión aprobada']);
        if ($i === 1) {
            $first = $count();
        }
    }
    expect($count())->toBeLessThanOrEqual($first);
});

it('distingue los cambios de autenticador de otros avisos personales de perfil', function () {
    Inbox::send($this->member->id, 'mfa-changed-2', 'Cambio de autenticador', '/perfil');
    $id = DB::table('inbox_messages')->sole()->id;
    $this->post("/bandeja/$id/abrir")->assertRedirect('/perfil?tab=seguridad');
    Inbox::send($this->member->id, 'personal', 'Actualizar datos', '/perfil');
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->where('messages.data.0.url', '/perfil')
        ->where('messages.data.1.url', '/perfil?tab=seguridad'));
});

it('informa del daño de un documento sin solicitud sin dirigir al listado de evidencias', function () {
    $this->member->assignRole('oficial');
    $version = noticePolicy($this->company, $this->member);
    DB::table('document_versions')->update(['damaged_at' => now()]);
    Inbox::send($this->member->id, "version.damaged.$version", 'Error de integridad', '/evidencias');
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->where('messages.data.0.action', null)
        ->where('messages.data.0.url', null)->has('messages.data.0.hint'));
    $id = DB::table('inbox_messages')->sole()->id;
    $this->post("/bandeja/$id/abrir")->assertRedirect('/bandeja');
});

it('rechaza una entrega aplazada tras perder el acceso y no la vuelve a enviar', function () {
    Queue::fake();
    $version = noticePolicy($this->company, $this->member);
    Inbox::send($this->member->id, "policy.approved.$version", 'Datos reservados', '/evidencias?view=lecturas');
    $id = DB::table('notice_outbox')->sole()->id;
    DB::table('document_readers')->update(['revoked_at' => now()]);
    $job = new DeliverNotice($id);
    $job->handle();
    DB::table('document_readers')->update(['revoked_at' => null]);
    $job->handle();
    $this->assertDatabaseCount('inbox_messages', 0);
    expect(DB::table('audit_events')->where('event', 'notice.delivery.denied')->where('object_id', $id)->count())->toBe(1);
});

it('retira la invitación al vencer el plazo aunque el programador todavía no haya cerrado el asunto', function () {
    $this->member->assignRole('comite');
    $topic = Committee::propose('risk', 1, 'Revisión urgente');
    Committee::open($topic, ['deadline' => now()->addMinutes(10), 'quorum' => 1, 'majority' => 51]);
    $notice = DB::table('inbox_messages')->sole();
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('inbox.0.url', "/comite#asunto-$topic->id")->where('auth.unread', 1));
    $this->getJson('/bandeja/resumen')->assertJsonPath('messages.0.id', $notice->id);
    $this->travel(10)->minutes();
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->has('messages.data', 0)->where('auth.unread', 0));
    $this->post("/bandeja/$notice->id")->assertNotFound();
    $this->post("/bandeja/$notice->id/abrir")->assertNotFound();
    $this->getJson('/bandeja/resumen')->assertExactJson(['messages' => [], 'unread' => 0]);
    $this->assertDatabaseHas('inbox_messages', ['id' => $notice->id, 'read_at' => null]);
    $this->assertDatabaseHas('committee_topics', ['id' => $topic->id, 'status' => 'votacion']);
});

it('filtra antes de paginar y elimina el voto pendiente de quien ya participó', function () {
    $this->member->assignRole('comite');
    $other = User::factory()->create()->assignRole('comite');
    $topic = Committee::propose('risk', 1, 'Decisión');
    Committee::open($topic, ['deadline' => now()->addHour(), 'quorum' => 2, 'majority' => 51]);
    DB::table('inbox_messages')->insert(array_map(fn ($i) => [
        'key' => "voto.$i", 'user_id' => $this->member->id, 'message' => 'Fuera del electorado',
    ], range(500, 535)));
    $this->get('/bandeja?unread=1')->assertInertia(fn (Page $p) => $p->has('messages.data', 1)
        ->where('messages.data.0.url', "/comite#asunto-$topic->id")->where('messages.next_page_url', null));
    Committee::vote($topic, $this->member, 'si');
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->has('messages.data', 0));
    $this->actingAs($other)->get('/bandeja')->assertInertia(fn (Page $p) => $p->has('messages.data', 1));
});

it('retira la invitación al reasignar una pregunta aunque permanezca el acceso a la empresa', function () {
    $actor = $this->member;
    $actor->assignRole('oficial');
    $actor->update(['person_id' => DB::table('people')->insertGetId(['name' => 'Revisora'])]);
    $area = DB::table('areas')->insertGetId(['name' => 'Operaciones']);
    DB::table('assignments')->insert(['area_id' => $area, 'person_id' => $actor->person_id,
        'position_id' => DB::table('positions')->insertGetId(['name' => 'Analista']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisión']), 'company_id' => $this->company,
        'starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
    $questionnaire = DB::table('diligence_questionnaires')->insertGetId([
        'company_id' => $this->company, 'recipient' => 'Banco', 'title' => 'Revisión', 'direction' => 'recibido',
        'scope' => 'Servicio', 'period_from' => today(), 'period_until' => today(), 'author_id' => $actor->id,
    ]);
    $due = today()->addDay()->toDateString();
    $question = DB::table('diligence_answers')->insertGetId(['questionnaire_id' => $questionnaire, 'code' => 'A1', 'area_id' => $area,
        'question' => '¿Existe un control?', 'comparison' => 'nueva', 'owner_position_id' => DB::table('positions')->sole()->id, 'due_on' => $due]);
    Inbox::send($actor->id, "pregunta.$question.$actor->id.$due", 'Pregunta A1 asignada', "/terceros?id=$questionnaire");
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->has('messages.data', 1));
    $this->travel(2)->hours();
    $this->get('/')->assertInertia(fn (Page $p) => $p->has('inbox', 0)->where('auth.unread', 0));
    $this->travelBack();
    DB::table('diligence_answers')->update(['owner_position_id' => DB::table('positions')->insertGetId(['name' => 'Otro cargo'])]);
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->has('messages.data', 0));
});

it('muestra auditorías solo durante el período autorizado o con permiso interno válido', function () {
    $id = DB::table('audits')->insertGetId(['name' => 'Certificación', 'company_id' => $this->company,
        'versions' => '[]', 'starts_on' => today()->addDay(), 'ends_on' => today()->addDays(2)]);
    DB::table('audit_readers')->insert(['audit_id' => $id, 'user_id' => $this->member->id]);
    $check = fn (bool $visible) => $this->followingRedirects()->get('/')->assertInertia(fn (Page $p) => $p->where('auth.nav', fn ($nav) => $nav->contains('/auditorias') === $visible));
    $check(false);
    $this->travel(1)->day();
    $check(true);
    DB::table('audit_readers')->update(['revoked_at' => now()]);
    $check(false);
    DB::table('audit_readers')->update(['revoked_at' => null]);
    $this->travel(1)->day();
    $check(true);
    $this->travel(1)->day();
    $check(false);
    DB::table('privilege_requests')->insert(['user_id' => $this->member->id, 'requested_by' => $this->member->id, 'resource' => 'audits',
        'action' => 'view', 'company_id' => $this->company, 'status' => 'granted', 'reason' => 'Revisión interna',
        'starts_at' => now(), 'ends_at' => now()->addHour()]);
    $check(true);
    DB::table('privilege_requests')->update(['resource_id' => $id + 1]);
    $check(false);
    DB::table('privilege_requests')->update(['resource_id' => $id]);
    $check(true);
    $this->travel(1)->hour();
    $check(false);
});

it('abre campañas de accesos desde avisos anteriores de revisiones', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $id = DB::table('access_campaigns')->insertGetId([
        'name' => 'Revisión trimestral', 'created_by' => $officer->id, 'next_on' => today(),
    ]);
    Inbox::send($officer->id, "operacion.accesos.$id", 'Corresponde iniciar una revisión.', '/operaciones?tab=revisiones');
    $notice = DB::table('inbox_messages')->where('user_id', $officer->id)->soleValue('id');
    $this->actingAs($officer)->post("/bandeja/$notice/abrir")->assertRedirect("/accesos?campana=$id");
    $this->get('/operaciones?tab=revisiones')->assertRedirect('/accesos?panel=campanas');
    $pending = app(PersonalWorkQuery::class)->pending($officer);
    expect(collect($pending)->firstWhere('kind', 'operational_review'))->toMatchArray([
        'title' => 'Revisión de accesos · Revisión trimestral', 'url' => "/accesos?campana=$id",
    ]);
});
