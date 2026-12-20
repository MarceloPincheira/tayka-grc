<?php

use App\Models\User;
use App\Risk\Committee;
use App\Support\DeliverNotice;
use App\Support\Inbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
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
        'title' => 'Datos reservados', 'number' => 1, 'status' => 'approved', 'object_key' => 'compliance/privado',
        'sha256' => hash('sha256', 'abc'), 'bytes' => 3, 'mime' => 'text/plain', 'valid_from' => today(),
        'valid_until' => today()->addMonth(), 'created_at' => now(), 'confirmed_at' => now(),
    ]);
}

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
    $this->assertDatabaseHas('inbox_messages', ['id' => $id, 'read_at' => null]);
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
    $this->travel(10)->minutes();
    $this->get('/bandeja')->assertInertia(fn (Page $p) => $p->has('messages.data', 0)->where('auth.unread', 0));
    $this->post("/bandeja/$notice->id")->assertNotFound();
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
    $check = fn (bool $visible) => $this->get('/')->assertInertia(fn (Page $p) => $p->where('auth.nav', fn ($nav) => $nav->contains('/auditorias') === $visible));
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
