<?php

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\DocumentLibraryQuery;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Support\Services\Inbox;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-08-10 10:00:00');
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->company = DB::table('companies')->insertGetId(['name' => 'Sociedad de prueba', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'PE']);
    $this->reader = User::factory()->create(['person_id' => DB::table('people')->insertGetId(['name' => 'Persona de prueba'])]);
    $this->base = [
        'company_id' => $this->company, 'kind' => 'annex', 'title' => 'Normas de acceso',
        'valid_from' => '2026-08-10', 'valid_until' => '2026-12-31', 'reading_days' => 7,
        'markdown' => "## Permisos\n\nRevisar los **permisos** cada mes.",
        'source_note' => 'Referencia exclusiva de revisión',
    ];
    $this->actingAs($this->officer);
});

/**
 * @param  array<string, scalar|list<int>|UploadedFile|null>  $changes
 * @param  list<string>  $actions
 * @return stdClass&object{id: int, document_id: int, organization_wide: bool}
 */
function libraryVersion(array $changes = [], array $actions = ['review', 'approve', 'publish']): object
{
    test()->actingAs(test()->officer)->post('/evidencias/documentos', $changes + test()->base)->assertRedirect()->assertValid();
    $id = DB::table('document_versions')->max('id');
    foreach ($actions as $action) {
        test()->post("/evidencias/versiones/$id/transicion", compact('action'))->assertRedirect()->assertValid();
    }

    return DB::table('document_versions')->where('id', $id)->firstOrFail();
}

function libraryGrant(string $resource, string $action, ?int $id, ?int $company): int
{
    return DB::table('privilege_requests')->insertGetId([
        'user_id' => test()->reader->id, 'requested_by' => test()->officer->id, 'resource' => $resource,
        'action' => $action, 'company_id' => $company, 'resource_id' => $id, 'status' => 'granted',
        'starts_at' => now(), 'granted_at' => now(), 'reason' => 'Revisar el alcance autorizado',
    ]);
}

it('publica sin vencimiento y conserva el plazo, los permisos y la constancia de lectura', function () {
    unset($this->base['valid_until']);
    $version = libraryVersion(['reader_ids' => [$this->reader->id]]);
    $path = "/evidencias/versiones/$version->id";
    $this->assertDatabaseHas('document_versions', ['id' => $version->id, 'status' => 'published', 'valid_until' => null]);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.current', true)->where('versions.0.valid_until', null));

    $this->travelTo('2027-03-01 10:00:00');
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->has('readings', 1)->where('readings.0.valid_until', null)->where('readings.0.due_on', '2026-08-17'));
    $this->get("$path/vista")->assertOk();
    $this->post("$path/lectura")->assertValid()->assertRedirect();
    $external = [
        'person_id' => DB::table('people')->insertGetId(['name' => 'Participante sin cuenta']),
        'proof' => 'Acta de asistencia',
    ];
    $this->actingAs($this->officer)->post("$path/constancia", $external + ['read_on' => '2026-08-09'])->assertInvalid('read_on');
    $this->post("$path/constancia", $external + ['read_on' => '2027-03-01'])->assertValid()->assertRedirect();
    $this->assertDatabaseCount('document_readings', 2);
    $this->post("/evidencias/documentos/$version->document_id/acceso", [
        'user_id' => $this->reader->id, 'enabled' => '0',
    ])->assertValid()->assertRedirect();
    $this->actingAs($this->reader)->get("$path/vista")->assertForbidden();
});

it('respeta el inicio, la sustitución y el retiro de publicaciones sin vencimiento', function () {
    $first = libraryVersion(['valid_until' => '', 'reader_ids' => [$this->reader->id]]);
    $second = libraryVersion([
        'document_id' => $first->document_id, 'base_version_id' => $first->id,
        'valid_from' => '2026-09-01', 'valid_until' => null, 'markdown' => null,
        'file' => UploadedFile::fake()->createWithContent('guia.txt', 'Siguiente edición'),
    ]);
    $firstPath = "/evidencias/versiones/$first->id";
    $secondPath = "/evidencias/versiones/$second->id";
    $this->actingAs($this->reader)->get($firstPath)->assertOk();
    $this->get($secondPath)->assertForbidden();
    $this->travelTo('2026-09-01 10:00:00');
    $this->get($firstPath)->assertForbidden();
    $this->get($secondPath)->assertOk();
    $this->actingAs($this->officer)->post("$secondPath/transicion", ['action' => 'obsolete'])->assertValid()->assertRedirect();
    $this->actingAs($this->reader)->get($secondPath)->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('readings', 0));
});

it('exige el inicio y valida el vencimiento indicado para la versión', function () {
    $path = '/evidencias/documentos';
    $this->post($path, ['valid_from' => '', 'valid_until' => null] + $this->base)->assertInvalid('valid_from');
    $this->post($path, ['valid_until' => '2026-11-31'] + $this->base)->assertInvalid('valid_until');
    $this->post($path, ['valid_from' => '2026-08-11', 'valid_until' => '2026-08-10'] + $this->base)->assertInvalid('valid_until');
    $this->post($path, ['valid_from' => '2026-07-01', 'valid_until' => '2026-08-09'] + $this->base)->assertInvalid('valid_until');
    $this->assertDatabaseCount('document_versions', 0);

    $version = libraryVersion(['valid_until' => '2026-08-10', 'reader_ids' => [$this->reader->id]]);
    $this->actingAs($this->reader)->get("/evidencias/versiones/$version->id")->assertOk();
    $this->travel(1)->day();
    $this->get("/evidencias/versiones/$version->id")->assertForbidden();
});

it('identifica a quien elabora y aprueba cada versión sin convertir observaciones en aprobaciones', function () {
    $reviewer = User::factory()->create(['name' => 'Revisión & <Equipo>'])->assignRole('oficial');
    $first = libraryVersion(['reader_ids' => [$this->reader->id]], ['review']);
    $this->actingAs($reviewer)->post("/evidencias/versiones/$first->id/transicion", ['action' => 'approve'])
        ->assertValid()->assertRedirect();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.author_name', $this->officer->name)
        ->where('versions.0.approver_name', $reviewer->name)
        ->missing('versions.0.author_email')->missing('versions.0.approver_email'));

    $this->post("/evidencias/versiones/$first->id/transicion", ['action' => 'publish'])->assertValid();
    $second = libraryVersion(['document_id' => $first->document_id, 'base_version_id' => $first->id], ['review']);
    $this->actingAs($reviewer)->post("/evidencias/versiones/$second->id/transicion", [
        'action' => 'observe', 'comment' => 'Completar la revisión',
    ])->assertValid();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('versions', 2)
        ->where('versions.0.status', 'observed')->has('versions.0.reviewed_at')
        ->where('versions.0.author_name', $this->officer->name)->where('versions.0.approver_name', null)
        ->where('versions.1.status', 'published')->where('versions.1.approver_name', $reviewer->name));

    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->has('versions', 0)->has('readings', 1)->where('readings.0.id', $first->id)
        ->missing('readings.0.author_name')->missing('readings.0.approver_name'));
});

it('limita los nombres del historial a los documentos visibles para quien revisa', function () {
    $version = libraryVersion(['kind' => 'procedure'], ['review']);
    libraryGrant('document', 'approve', $version->document_id, $this->company);
    $author = $this->officer;
    $this->officer = User::factory()->create(['name' => 'Autor del ámbito excluido'])->assignRole('oficial');
    libraryVersion(['kind' => 'procedure', 'company_id' => $this->other], ['review']);

    $this->actingAs($this->reader)->get('/evidencias')->assertDontSee($this->officer->name)
        ->assertDontSee($author->email)->assertInertia(fn (Page $page) => $page->has('versions', 1)
        ->where('auth.nav', fn ($links) => $links->contains('/evidencias?view=documentos') && ! $links->contains('/evidencias?view=plantillas'))
        ->where('versions.0.id', $version->id)->where('versions.0.author_name', $author->name)
        ->where('versions.0.approver_name', null));
});

it('avisa a otra sociedad al aprobar y retira la lectura y el aviso al terminar el vínculo', function (string $kind) {
    DB::table('employments')->insert([
        'person_id' => $this->reader->person_id, 'company_id' => $this->other,
        'starts_at' => now()->subWeek(), 'ends_at' => now()->addDays(3),
    ]);
    $v = libraryVersion(['kind' => $kind, 'organization_wide' => '1', 'target_company_id' => $this->company], ['review', 'approve']);
    $path = "/evidencias/versiones/$v->id";
    $key = "$kind.approved.$v->id";
    expect(Inbox::visible($this->reader)->pluck('key')->all())->toBe([$key]);
    $this->actingAs($this->reader)->get($path)->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('readings', 0)->has('versions', 0));
    $this->actingAs($this->officer)->post("$path/transicion", ['action' => 'publish'])->assertValid();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('versions.0.organization_wide', true));
    $this->actingAs($this->reader)->get('/evidencias')->assertDontSee($v->source_note)
        ->assertInertia(fn (Page $page) => $page->has('versions', 0)->has('readings', 1)
            ->where('readings.0.kind', $kind)->where('readings.0.organization_wide', true)->where('readings.0.due_on', null));
    $this->get($path)->assertContent($this->base['markdown']);
    $this->post("$path/lectura")->assertForbidden();
    $this->travel(3)->days();
    $this->get($path)->assertForbidden();
    $this->get("$path/exportar/docx")->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('readings', 0));
    expect(Inbox::visible($this->reader)->count())->toBe(0);
    $this->assertDatabaseHas('inbox_messages', ['user_id' => $this->reader->id, 'key' => $key]);
    $this->assertDatabaseCount('document_readers', 0);
})->with(['policy', 'annex']);

it('calcula el plazo de los nuevos integrantes desde su afiliación efectiva y registra la lectura del anexo', function () {
    DB::table('employments')->insert([
        'person_id' => $this->reader->person_id, 'company_id' => $this->other, 'starts_at' => now()->addDays(5),
    ]);
    $v = libraryVersion(['organization_wide' => true]);
    $path = "/evidencias/versiones/$v->id";
    $this->actingAs($this->reader)->get($path)->assertForbidden();
    expect(Inbox::visible($this->reader)->count())->toBe(0);
    $this->travel(5)->days();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('readings.0.due_on', '2026-08-22'));
    $this->actingAs($this->officer)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where("pending.$v->id", fn ($rows) => $rows->firstWhere('id', $this->reader->id)['due_on'] === '2026-08-22'));
    $this->actingAs($this->reader)->post("$path/lectura")->assertRedirect()->assertValid();
    $this->assertDatabaseHas('document_readings', [
        'version_id' => $v->id, 'user_id' => $this->reader->id, 'person_id' => $this->reader->person_id, 'read_on' => '2026-08-15',
    ]);
    DB::table('people')->where('id', $this->reader->person_id)->update(['terminated_at' => now()]);
    $this->get($path)->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('readings', 0));
    $external = DB::table('people')->insertGetId(['name' => 'Persona sin cuenta']);
    $this->actingAs($this->officer)->post("$path/constancia", [
        'person_id' => $external, 'read_on' => '2026-08-14', 'proof' => 'Constancia en papel',
    ])->assertRedirect()->assertValid();
});

it('excluye de la difusión a cuentas sin afiliación y a lectores de auditoría externa con contratación registrada', function () {
    $unaffiliated = User::factory()->create();
    DB::table('employments')->insert(['person_id' => $this->reader->person_id, 'company_id' => $this->other, 'starts_at' => now()]);
    $audit = DB::table('audits')->insertGetId([
        'name' => 'Certificación', 'company_id' => $this->company, 'starts_on' => '2026-08-01',
        'ends_on' => '2026-08-31', 'versions' => '[]',
    ]);
    DB::table('audit_readers')->insert(['audit_id' => $audit, 'user_id' => $this->reader->id]);
    $v = libraryVersion(['organization_wide' => true]);
    foreach ([$this->reader, $unaffiliated] as $user) {
        $response = $this->actingAs($user)->get('/evidencias')->assertDontSee($v->title)->assertDontSee($v->source_note);
        if ($user->is($this->reader)) {
            $response->assertForbidden();
        } else {
            $response->assertInertia(fn (Page $page) => $page->has('readings', 0)->has('versions', 0));
        }
        $this->get("/evidencias/versiones/$v->id")->assertForbidden();
        $this->get("/evidencias/versiones/$v->id/exportar/pdf")->assertForbidden();
        $this->assertDatabaseMissing('inbox_messages', ['user_id' => $user->id, 'key' => "annex.approved.$v->id"]);
    }
});

it('respeta el acceso individual previo y aplica la difusión solo durante la vigencia de la versión elegida', function () {
    $individual = User::factory()->create();
    DB::table('assignments')->insert([
        'person_id' => $this->reader->person_id, 'company_id' => $this->other, 'starts_at' => now(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Operación']),
        'position_id' => DB::table('positions')->insertGetId(['name' => 'Coordinación']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Coordinación de accesos']),
    ]);
    $first = libraryVersion(['reader_ids' => [$individual->id]]);
    $next = libraryVersion([
        'document_id' => $first->document_id, 'base_version_id' => $first->id, 'organization_wide' => true,
        'markdown' => 'Edición general', 'valid_from' => '2026-08-12', 'confirmation' => '0',
    ]);
    $this->actingAs($individual)->get("/evidencias/versiones/$first->id")->assertDownload();
    $this->actingAs($this->reader)->get("/evidencias/versiones/$first->id")->assertForbidden();
    $this->get("/evidencias/versiones/$next->id")->assertForbidden();
    $this->travel(2)->days();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('readings', 1)
        ->where('readings.0.id', $next->id)->where('readings.0.due_on', null));
    $this->get("/evidencias/versiones/$next->id")->assertContent('Edición general');
    $last = libraryVersion([
        'document_id' => $next->document_id, 'base_version_id' => $next->id,
        'markdown' => 'Edición restringida', 'valid_from' => '2026-08-12',
    ]);
    expect($last->organization_wide)->toBeFalse();
    $this->actingAs($this->reader)->get("/evidencias/versiones/$next->id")->assertForbidden();
    $this->get("/evidencias/versiones/$last->id")->assertForbidden();
    $this->actingAs($individual)->get("/evidencias/versiones/$last->id")->assertContent('Edición restringida');
});

it('reserva al oficial las políticas y anexos y rechaza la difusión de procedimientos', function () {
    libraryGrant('document', 'manage', null, null);
    $this->actingAs($this->reader);
    foreach (['annex', 'policy'] as $kind) {
        $this->post('/evidencias/documentos', ['kind' => $kind, 'organization_wide' => true] + $this->base)->assertForbidden();
    }
    $procedure = ['kind' => 'procedure', 'organization_wide' => true] + $this->base;
    $this->post('/evidencias/documentos', $procedure)->assertInvalid('organization_wide');
    $this->actingAs($this->officer)->post('/evidencias/documentos', $procedure)->assertInvalid('organization_wide');
    $this->assertDatabaseCount('documents', 0);
    $v = libraryVersion(['organization_wide' => true], ['review']);
    $this->actingAs($this->reader)->post("/evidencias/versiones/$v->id/transicion", ['action' => 'approve'])->assertForbidden();
    $this->assertDatabaseHas('document_versions', ['id' => $v->id, 'status' => 'review']);
});

it('conserva el vínculo de evaluación con la versión exacta y exige permisos sobre el documento, control y empresa', function () {
    $v = libraryVersion();
    $position = DB::table('positions')->insertGetId(['name' => 'Responsable de accesos']);
    $this->post('/controles', [
        'code' => 'A.123', 'name' => 'Revisión autorizada', 'framework' => 'annex', 'edition' => '2026',
    ])->assertRedirect()->assertValid();
    $this->post('/controles/alcances', [
        'company_id' => $this->company, 'service' => 'Archivo interno', 'processes' => 'Alta y baja',
        'stakeholders' => 'Personal', 'needs' => 'Acceso', 'period_from' => '2026-08-01', 'period_until' => '2026-08-31',
    ])->assertRedirect()->assertValid();
    $this->post('/controles/decisiones', [
        'scope_id' => DB::table('control_scopes')->sole()->id, 'edition_id' => DB::table('control_editions')->sole()->id,
        'applicable' => true, 'justification' => 'Ciclo de altas y bajas', 'owner_position_id' => $position,
    ])->assertRedirect()->assertValid();
    $decision = DB::table('control_decisions')->sole();
    foreach (['Inicial', 'Revisión'] as $measure) {
        $this->post("/controles/decisiones/$decision->id/evaluaciones", [
            'owner_position_id' => $position, 'implemented' => true, 'measure' => $measure,
            'justification' => 'Respaldo interno', 'document_version_id' => $v->id,
        ])->assertRedirect()->assertValid();
    }
    $replacement = libraryVersion(['document_id' => $v->document_id, 'base_version_id' => $v->id, 'markdown' => 'Nuevo texto']);
    expect(DB::table('control_assessments')->pluck('document_version_id')->all())->toBe([$v->id, $v->id]);
    $access = libraryGrant('document', 'manage', $v->document_id, $this->company);
    libraryGrant('control', 'view', $decision->control_id, $this->other);
    $this->actingAs($this->reader)->get('/evidencias')->assertDontSee('Archivo interno')
        ->assertInertia(fn (Page $page) => $page->has('versions', 2)->has('documentUses', 0));
    libraryGrant('control', 'view', $decision->control_id, $this->company);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('policies', 0)
        ->where('matrix.0.cells.0.history.0.document_version_id', $v->id)
        ->where('matrix.0.cells.0.history.0.document_previewable', true));
    $this->getJson("/evidencias/versiones/$v->id/vista")->assertOk()->assertJsonPath('content', $this->base['markdown']);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has("documentUses.$v->id", 1)
        ->where("documentUses.$v->id.0.control_id", $decision->control_id)->where("documentUses.$v->id.0.code", 'A.123')
        ->where("documentUses.$v->id.0.service", 'Archivo interno')->where("documentUses.$v->id.0.assessed_on", '2026-08-10')
        ->missing("documentUses.$replacement->id")->missing("documentUses.$v->id.0.justification"));
    DB::table('privilege_requests')->where('id', $access)->update(['ends_at' => now()]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page
        ->where('matrix.0.cells.0.history.0.document_version_id', null)
        ->where('matrix.0.cells.0.history.0.document_previewable', false));
    $this->get('/evidencias')->assertDontSee('Archivo interno')->assertDontSee($v->title)
        ->assertInertia(fn (Page $page) => $page->has('versions', 0)->has('documentUses', 0));
});

it('abre la vista de la versión exacta sin descarga, constancia ni contenido privado en el listado', function (string $mime) {
    $plain = $mime === 'text/plain';
    $text = $plain ? str_repeat('á', 131072) : "## Accesos\r\n\n**Revisión** <script>texto()</script>\n";
    $data = $plain ? ['markdown' => null, 'file' => UploadedFile::fake()->createWithContent('guia.txt', $text)] : ['markdown' => $text];
    $v = libraryVersion($data + ['reader_ids' => [$this->reader->id]]);
    $draft = libraryVersion(['document_id' => $v->document_id, 'base_version_id' => $v->id], []);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('versions.0.id', $draft->id)
        ->where('versions.0.previewable', true)->where('versions.1.previewable', true)->missing('versions.1.content'));
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('readings.0.id', $v->id)->where('readings.0.previewable', true)->missing('readings.0.content'));
    $this->getJson("/evidencias/versiones/$draft->id/vista")->assertForbidden();
    $response = $this->getJson("/evidencias/versiones/$v->id/vista")->assertOk()->assertExactJson([
        'id' => $v->id, 'title' => $v->title, 'number' => 1, 'mime' => $mime, 'content' => $text,
    ])->assertHeaderMissing('Content-Disposition')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->assertDatabaseCount('document_readings', 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.download']);
    $event = DB::table('audit_events')->where('event', 'version.preview')->sole();
    expect($event->object_id)->toBe((string) $v->id)->and($event->user_id)->toBe($this->reader->id)
        ->and($event->changes)->not->toContain($text, $v->source_note, $v->object_key, $v->sha256);
    $this->get("/evidencias/versiones/$v->id")->assertDownload()->assertContent($text);
})->with(['text/markdown', 'text/plain']);

it('vuelve a autorizar la vista después de consultar el almacén privado', function () {
    $v = libraryVersion(['reader_ids' => [$this->reader->id]]);
    $revoked = false;
    DB::listen(function (QueryExecuted $query) use ($v, &$revoked) {
        if (! $revoked && str_starts_with($query->sql, 'select "granted_at" from "document_readers"')) {
            $revoked = true;
            DB::table('document_readers')->where('document_id', $v->document_id)->update(['revoked_at' => now()]);
        }
    });
    $this->actingAs($this->reader)->getJson("/evidencias/versiones/$v->id/vista")->assertForbidden()->assertDontSee('Permisos');
    expect($revoked)->toBeTrue();
    $this->assertDatabaseHas('audit_events', ['event' => 'version.preview.denied', 'object_id' => $v->id]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.preview']);
});

it('comprueba el permiso antes de leer y bloquea la vista de un objeto adulterado', function () {
    $v = libraryVersion();
    $url = "/evidencias/versiones/$v->id/vista";
    Storage::disk('private')->put($v->object_key, Crypt::encryptString(base64_encode('Otro contenido')));
    $this->actingAs($this->reader)->getJson($url)->assertForbidden();
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.damaged']);
    $this->actingAs($this->officer)->getJson($url)->assertStatus(409)->assertDontSee('Otro contenido')->assertDontSee($v->object_key);
    $this->assertDatabaseHas('audit_events', ['event' => 'version.preview.failed', 'object_id' => $v->id]);
    $this->assertDatabaseHas('audit_events', ['event' => 'version.damaged', 'object_id' => $v->id]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.preview']);
    $this->getJson($url)->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('versions.0.previewable', false));
});

it('conserva la descarga sin ofrecer la vista de adjuntos binarios o demasiado grandes', function (string $format) {
    $text = $format === 'pdf' ? "%PDF-1.4\n%%EOF\n" : str_repeat('a', 262145);
    $v = libraryVersion(['markdown' => null, 'file' => UploadedFile::fake()->createWithContent("original.$format", $text)]);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.previewable', false)->where('readings.0.previewable', false));
    $this->getJson("/evidencias/versiones/$v->id/vista")->assertStatus(415);
    $this->get("/evidencias/versiones/$v->id")->assertDownload()->assertContent($text);
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.preview']);
})->with(['pdf', 'txt']);

it('no sirve texto de biblioteca con codificación incompatible en la vista', function () {
    $v = libraryVersion(['markdown' => null, 'file' => UploadedFile::fake()->createWithContent('original.txt', "Revisi\xf3n")]);
    $this->getJson("/evidencias/versiones/$v->id/vista")->assertStatus(415);
    $this->assertDatabaseHas('audit_events', ['event' => 'version.preview.failed', 'object_id' => $v->id]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'version.damaged']);
    $this->get("/evidencias/versiones/$v->id")->assertDownload()->assertContent("Revisi\xf3n");
});

it('indica en el inventario qué versiones admiten vista desde contratos', function () {
    $v = libraryVersion();
    $this->get('/inventario')->assertInertia(fn (Page $page) => $page->where('versions.0.id', $v->id)
        ->where('versions.0.previewable', true)->missing('versions.0.content'));
});

it('permite la vista de respaldos históricos por respuesta aunque no se pueda editar el cuestionario', function () {
    $v = libraryVersion();
    $this->post('/terceros', [
        'company_id' => $this->company, 'recipient' => 'Entidad de prueba', 'title' => 'Revisión', 'direction' => 'recibido',
        'scope' => 'Servicio', 'period_from' => '2026-08-01', 'period_until' => '2026-08-31',
        'questions' => "A01 | ¿Se revisan los permisos?\nA02 | ¿Se registran los cambios?",
    ])->assertRedirect()->assertValid();
    $id = DB::table('diligence_questionnaires')->sole()->id;
    $answer = DB::table('diligence_answers')->min('id');
    $this->post("/terceros/preguntas/$answer/responder", ['answer' => 'Sí', 'versions' => [$v->id]])->assertRedirect()->assertValid();
    libraryVersion(['document_id' => $v->document_id, 'base_version_id' => $v->id, 'markdown' => 'Nueva versión']);
    libraryGrant('diligence', 'view', $id, $this->company);
    $access = libraryGrant('document', 'manage', $v->document_id, $this->company);
    $this->actingAs($this->reader)->get("/terceros?id=$id")->assertInertia(fn (Page $page) => $page
        ->has('versions', 0)->where('answers.0.previewable_versions', [$v->id])->where('answers.1.previewable_versions', []));
    DB::table('privilege_requests')->where('id', $access)->update(['ends_at' => now()]);
    $this->get("/terceros?id=$id")->assertInertia(fn (Page $page) => $page
        ->where('answers.0.versions', [])->where('answers.0.previewable_versions', []));
});

it('entrega copias privadas de la versión autorizada y registra el formato sin el contenido ni la nota', function (string $format, string $mime, string $prefix) {
    $v = libraryVersion(['reader_ids' => [$this->reader->id]]);
    $url = "/evidencias/versiones/$v->id/exportar/$format";
    $response = $this->actingAs($this->reader)->get($url)->assertOk()
        ->assertDownload("normas-de-acceso-$v->document_id-v1.$format")
        ->assertHeader('Content-Type', $mime)->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->getContent())->toStartWith($prefix)
        ->and($response->headers->get('Cache-Control'))->toContain('no-store', 'private');
    $event = DB::table('audit_events')->where('event', 'document.export')->sole();
    expect($event->user_id)->toBe($this->reader->id)->and($event->object_id)->toBe((string) $v->id)
        ->and(json_decode($event->changes, true))->toEqual(['format' => $format, 'number' => 1]);
})->with([
    ['pdf', 'application/pdf', '%PDF-'],
    ['docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', "PK\x03\x04"],
]);

it('deniega la exportación si se retira el permiso durante la generación', function () {
    $v = libraryVersion(['reader_ids' => [$this->reader->id]]);
    $revoked = false;
    DB::listen(function (QueryExecuted $query) use ($v, &$revoked) {
        if (! $revoked && str_starts_with($query->sql, 'select "granted_at" from "document_readers"')) {
            $revoked = true;
            DB::table('document_readers')->where('document_id', $v->document_id)->update(['revoked_at' => now()]);
        }
    });
    $this->actingAs($this->reader)->get("/evidencias/versiones/$v->id/exportar/docx")->assertForbidden();
    expect($revoked)->toBeTrue();
    $this->assertDatabaseHas('audit_events', ['event' => 'document.export.denied', 'object_id' => $v->id]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'document.export']);
});

it('descarta la copia si cambió el estado que identifica la exportación', function () {
    $v = libraryVersion([], []);
    $changed = false;
    DB::listen(function (QueryExecuted $query) use ($v, &$changed) {
        if (! $changed && str_starts_with($query->sql, 'select "v".*') && str_contains($query->sql, '"document_versions"')) {
            $changed = true;
            DB::table('document_versions')->where('id', $v->id)->update(['status' => 'review']);
        }
    });
    $this->get("/evidencias/versiones/$v->id/exportar/docx")->assertStatus(409);
    expect($changed)->toBeTrue();
    $this->assertDatabaseMissing('audit_events', ['event' => 'document.export']);
});

it('excluye adjuntos y formatos no admitidos y rechaza un objeto alterado', function () {
    $file = libraryVersion(['markdown' => null, 'file' => UploadedFile::fake()->createWithContent('original.txt', 'Original')], []);
    $this->get("/evidencias/versiones/$file->id/exportar/pdf")->assertNotFound();
    $this->get("/evidencias/versiones/$file->id")->assertContent('Original');
    $v = libraryVersion(['title' => 'Segundo documento'], []);
    $this->get("/evidencias/versiones/$v->id/exportar/html")->assertNotFound();
    $this->actingAs($this->reader)->get("/evidencias/versiones/$v->id/exportar/pdf")->assertForbidden();
    Storage::disk('private')->put($v->object_key, Crypt::encryptString(base64_encode('Contenido distinto')));
    $this->actingAs($this->officer)->get("/evidencias/versiones/$v->id/exportar/pdf")->assertStatus(409)
        ->assertDontSee('Contenido distinto')->assertDontSee($v->object_key);
    $this->assertDatabaseHas('audit_events', ['event' => 'document.export.failed', 'object_id' => $v->id]);
    $this->assertDatabaseHas('audit_events', ['event' => 'version.damaged', 'object_id' => $v->id]);
    $this->assertDatabaseMissing('audit_events', ['event' => 'document.export']);
});

it('limita la complejidad de la exportación sin afectar el original', function () {
    $source = str_repeat("Texto\n", 5001);
    $v = libraryVersion(['markdown' => $source], []);
    $this->get("/evidencias/versiones/$v->id/exportar/pdf")->assertStatus(422);
    $this->get("/evidencias/versiones/$v->id")->assertContent($source);
    $this->assertDatabaseMissing('audit_events', ['event' => 'document.export']);
});

it('rechaza desde una pestaña anterior cada transición de una edición sustituida', function (array $steps, string $action) {
    $v1 = libraryVersion([], $steps);
    $v2 = libraryVersion(['document_id' => $v1->document_id, 'base_version_id' => $v1->id, 'markdown' => 'Nueva redacción'], []);
    $before = DB::table('notice_outbox')->count();
    $response = $this->post("/evidencias/versiones/$v1->id/transicion", [
        'action' => $action, 'comment' => 'Dictamen de la edición anterior',
    ]);
    $this->assertDatabaseHas('document_versions', ['id' => $v1->id, 'status' => $v1->status]);
    $response->assertInvalid('action');
    expect(DB::table('document_versions')->find($v1->id))->toEqual($v1)
        ->and(DB::table('document_versions')->find($v2->id))->toEqual($v2)
        ->and(DB::table('notice_outbox')->count())->toBe($before);
    $this->assertDatabaseMissing('audit_events', ['event' => "document.$action", 'object_id' => $v1->id]);
    $this->get("/evidencias/versiones/$v1->id")->assertContent($this->base['markdown']);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('versions', 2)
        ->where('versions.0.id', $v2->id)->where('versions.0.superseded', false)
        ->where('versions.1.id', $v1->id)->where('versions.1.superseded', true));
    $this->post("/evidencias/versiones/$v2->id/transicion", ['action' => 'review'])->assertRedirect()->assertValid();
})->with([
    'enviar borrador a revisión' => [[], 'review'],
    'aprobar la revisión' => [['review'], 'approve'],
    'observar la revisión' => [['review'], 'observe'],
    'publicar la edición aprobada' => [['review', 'approve'], 'publish'],
]);

it('informa al aprobador de una revisión sustituida sin revelar el borrador posterior ni su origen', function () {
    $v1 = libraryVersion(['kind' => 'procedure'], ['review']);
    libraryGrant('document', 'approve', $v1->document_id, $this->company);
    $v2 = libraryVersion([
        'kind' => 'procedure', 'document_id' => $v1->document_id, 'base_version_id' => $v1->id, 'markdown' => null,
        'file' => UploadedFile::fake()->createWithContent('revision.txt', 'Contenido reservado'),
        'source_note' => 'Nota del borrador privado',
    ], []);
    $this->actingAs($this->reader)->get('/evidencias')->assertDontSee($v2->source_note)->assertDontSee($v2->object_key)
        ->assertDontSee('Contenido reservado')->assertInertia(fn (Page $page) => $page->has('versions', 1)
        ->where('versions.0.id', $v1->id)->where('versions.0.superseded', true));
    $this->get("/evidencias/versiones/$v2->id")->assertForbidden();
    $this->post("/evidencias/versiones/$v1->id/transicion", ['action' => 'approve'])->assertInvalid('action');
});

it('mantiene las publicaciones vigentes y programadas al guardar un borrador y permite retirarlas', function () {
    $v1 = libraryVersion(['reader_ids' => [$this->reader->id]]);
    $v2 = libraryVersion([
        'document_id' => $v1->document_id, 'base_version_id' => $v1->id,
        'valid_from' => '2026-09-01', 'markdown' => 'Publicación futura',
    ]);
    $before = DB::table('document_versions')->whereNotNull('published_at')->orderBy('id')->get();
    $v3 = libraryVersion(['document_id' => $v1->document_id, 'base_version_id' => $v2->id, 'markdown' => 'En preparación'], []);
    expect(DB::table('document_versions')->whereNotNull('published_at')->orderBy('id')->get())->toEqual($before);
    $this->actingAs($this->reader)->get("/evidencias/versiones/$v1->id")->assertContent($this->base['markdown']);
    $this->get("/evidencias/versiones/$v2->id")->assertForbidden();
    $this->get("/evidencias/versiones/$v3->id")->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('readings', 1)
        ->where('readings.0.id', $v1->id)->missing('readings.0.superseded'));
    $this->actingAs($this->officer)->post("/evidencias/versiones/$v2->id/transicion", ['action' => 'obsolete'])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('document_versions', ['id' => $v1->id, 'status' => 'published', 'obsolete_at' => null]);
    $this->post("/evidencias/versiones/$v1->id/transicion", ['action' => 'obsolete'])->assertRedirect()->assertValid();
    $this->actingAs($this->reader)->get("/evidencias/versiones/$v1->id")->assertForbidden();
});

it('no marca como sustituidas las publicaciones ni un borrador con otra carga todavía pendiente', function () {
    $v1 = libraryVersion();
    $v2 = libraryVersion(['document_id' => $v1->document_id, 'base_version_id' => $v1->id, 'valid_from' => '2026-09-01']);
    $v3 = libraryVersion(['document_id' => $v1->document_id, 'base_version_id' => $v2->id], []);
    $doc = ['id' => $v1->document_id, 'company_id' => $this->company, 'kind' => 'annex', 'title' => $v1->title];
    $dates = ['valid_from' => $v1->valid_from, 'valid_until' => $v1->valid_until];
    expect(fn () => VersionVault::store($this->officer, 'Carga interrumpida', $doc, $dates, function () {
        throw new RuntimeException('Sin confirmar');
    }, $v3->id))->toThrow(RuntimeException::class, 'Sin confirmar');
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->has('versions', 3)
        ->where('versions.0.id', $v3->id)->where('versions.0.superseded', false)
        ->where('versions.1.id', $v2->id)->where('versions.1.superseded', false)
        ->where('versions.2.id', $v1->id)->where('versions.2.superseded', false));
    $this->post("/evidencias/versiones/$v3->id/transicion", ['action' => 'review'])->assertRedirect()->assertValid();
});

it('identifica como sustituida la copia de un borrador anterior al descargar Word', function () {
    $v1 = libraryVersion([], []);
    libraryVersion(['document_id' => $v1->document_id, 'base_version_id' => $v1->id, 'markdown' => 'Redacción corregida'], []);
    $response = $this->get("/evidencias/versiones/$v1->id/exportar/docx")->assertOk();
    $path = tempnam(sys_get_temp_dir(), 'version-');
    try {
        file_put_contents($path, $response->getContent());
        $file = new ZipArchive;
        expect($file->open($path))->toBeTrue();
        $header = $file->getFromName('word/header1.xml');
        $file->close();
        expect($header)->toContain('Versión 1', 'Sustituida');
    } finally {
        unlink($path);
    }
});

it('mantiene permisos y plazos individuales al calcular por lotes las lecturas pendientes', function () {
    $area = DB::table('areas')->insertGetId(['name' => 'Revisión']);
    $position = DB::table('positions')->insertGetId(['name' => 'Analista']);
    $v1 = libraryVersion(['organization_wide' => true, 'title' => 'General']);
    $v2 = libraryVersion(['organization_wide' => true, 'title' => 'Por empleo', 'target_company_id' => $this->other]);
    $v3 = libraryVersion(['organization_wide' => true, 'title' => 'Por cargo', 'position_id' => $position, 'area_id' => $area]);
    $v4 = libraryVersion(['title' => 'Individual', 'reader_ids' => [$this->reader->id]]);
    $v5 = libraryVersion(['title' => 'Permiso por empresa', 'company_id' => $this->other]);
    $v6 = libraryVersion(['title' => 'Ficha restringida']);
    User::factory()->count(10)->create();
    $this->travel(2)->days();
    DB::table('employments')->insert(['person_id' => $this->reader->person_id, 'company_id' => $this->other, 'starts_at' => now()]);
    $this->travel(1)->day();
    DB::table('assignments')->insert([
        'company_id' => $this->company, 'area_id' => $area, 'position_id' => $position,
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisar el registro']),
        'person_id' => $this->reader->person_id, 'starts_at' => now(),
    ]);
    $grant = libraryGrant('document', 'manage', null, $this->other);
    libraryGrant('document', 'view', $v6->document_id, $this->other);
    $this->actingAs($this->reader)->post("/evidencias/versiones/$v1->id/lectura")->assertValid();
    $pending = function () {
        $actual = (new DocumentLibraryQuery)->forUser($this->officer)['pending'];

        return collect($actual)->map(fn ($rows) => collect($rows)->firstWhere('id', $this->reader->id)['due_on'] ?? null)
            ->filter()->sortKeys()->all();
    };
    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $result = $pending();
        $count = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }
    expect($result)->toBe([
        $v2->id => '2026-08-19', $v3->id => '2026-08-20',
        $v4->id => '2026-08-17', $v5->id => '2026-08-20',
    ]);
    $individual = [];
    foreach (DocumentPolicy::current()->orderBy('v.id')->get() as $version) {
        if ($version->id !== $v1->id && ($access = DocumentPolicy::granted($this->reader, $version))) {
            $individual[$version->id] = DocumentPolicy::deadline($this->reader, $version, $access);
        }
    }
    expect($result)->toBe($individual);
    $library = (new DocumentLibraryQuery)->forUser($this->reader);
    $readings = collect($library['readings'])
        ->whereNull('read_on')
        ->pluck('due_on', 'id')
        ->sortKeys()
        ->all();
    expect($readings)->toBe($individual);
    DB::table('privilege_requests')->where('id', $grant)->update(['ends_at' => now()]);
    DB::table('document_readers')->where('document_id', $v4->document_id)->update(['revoked_at' => now()]);
    DB::table('assignments')->where('position_id', $position)->update(['ends_at' => now()->addDay()]);
    $this->travel(1)->day();
    expect($pending())->toBe([$v2->id => '2026-08-19']);
    expect($count)->toBeLessThan(40);
});

it('indica la disponibilidad del logo sin añadir la imagen ni cambiar la fuente', function () {
    $this->post('/evidencias/documentos', $this->base)->assertValid();
    $version = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$version->id/vista";
    $this->getJson($url)->assertOk()->assertJsonMissingPath('logo_available');
    $this->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->image('grupo.png', 160, 60),
        'width' => 120, 'alignment' => 'center', 'revision' => 0,
    ])->assertRedirect()->assertValid();
    $this->getJson($url)->assertOk()->assertJsonPath('logo_available', true)
        ->assertJsonPath('content', $this->base['markdown'])->assertDontSee('base64');
    $this->actingAs($this->reader)->getJson($url)->assertForbidden()->assertDontSee('logo_available');
});

it('ofrece revisión documental a quien gestiona una versión concreta sin darle acceso a plantillas', function () {
    $version = libraryVersion(['kind' => 'procedure'], []);
    libraryGrant('document', 'manage', $version->document_id, $this->company);
    $links = $this->actingAs($this->reader)->get('/evidencias')->assertOk()->inertiaProps('auth.nav');
    expect($links)->toContain('/evidencias?view=documentos');
    $this->assertNotContains('/revision-documental', $links);
    $this->assertNotContains('/evidencias?view=plantillas', $links);
    $this->get("/revision-documental?version_id=$version->id")
        ->assertRedirect("/evidencias?view=documentos&version_id=$version->id&panel=aprobaciones");
    $this->getJson("/revision-documental/$version->id/aprobaciones")->assertOk()->assertJsonStructure(['votes', 'references']);
});

it('RBAC separa crear por empresa de editar y enviar un único procedimiento a revisión', function () {
    $draft = libraryVersion(['kind' => 'procedure'], []);
    libraryVersion(['kind' => 'procedure', 'title' => 'Otro procedimiento'], []);
    libraryVersion(['kind' => 'procedure', 'company_id' => $this->other], []);
    foreach (['view', 'create'] as $action) {
        rbacGrant($this->reader, 'document.'.$action, $this->company);
    }
    foreach (['update', 'submit'] as $action) {
        rbacGrant($this->reader, 'document.'.$action, $this->company, $draft->document_id);
    }
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('manage', false)->where('can_create', true)->has('creationCompanies', 1)
        ->where('creationCompanies.0.id', $this->company)->where('creationCompanies.0.can_upload', false)
        ->has('users', 0)->has('people', 0)->has('history', 0)
        ->has('versions', 1)->where('versions.0.id', $draft->id)
        ->where('versions.0.can_update', true)->where('versions.0.can_submit', true)
        ->where('versions.0.can_manage', false)->where('versions.0.can_file', false));
    $this->post('/evidencias/documentos', ['kind' => 'procedure', 'company_id' => $this->other] + $this->base)->assertForbidden();
    $this->post('/evidencias/documentos', ['kind' => 'procedure', 'title' => 'Nuevo procedimiento'] + $this->base)->assertValid()->assertRedirect();
    $this->post("/evidencias/versiones/$draft->id/transicion", ['action' => 'review'])->assertValid()->assertRedirect();
});

it('RBAC distingue revisar, aprobar y publicar de descargar y retirar un procedimiento', function () {
    $v = libraryVersion(['kind' => 'procedure'], ['review']);
    $approver = User::factory()->create();
    foreach ([$this->reader, $approver] as $actor) {
        foreach (['view', 'file', $actor === $approver ? 'approve' : 'review'] as $action) {
            rbacGrant($actor, 'document.'.$action, $this->company, $v->document_id);
        }
    }
    $path = "/evidencias/versiones/$v->id";
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.can_review', true)->where('versions.0.can_approve', false)
        ->where('versions.0.can_file', true)->where('versions.0.can_download', false));
    $this->get("$path/vista")->assertOk();
    $this->get($path)->assertForbidden();
    $this->getJson("/revision-documental/$v->id/aprobaciones")->assertOk();
    $this->post("$path/transicion", ['action' => 'approve'])->assertForbidden();
    $this->actingAs($approver)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.can_review', false)->where('versions.0.can_approve', true));
    $this->post("$path/transicion", ['action' => 'observe', 'comment' => 'Ajustar la redacción.'])->assertForbidden();
    $this->post("$path/transicion", ['action' => 'approve'])->assertValid()->assertRedirect();
    rbacGrant($approver, 'document.publish', $this->company, $v->document_id);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.can_publish', true)->where('versions.0.can_obsolete', false));
    $this->get("$path/vista")->assertOk();
    $this->post("$path/transicion", ['action' => 'publish'])->assertValid()->assertRedirect();
    $this->post("$path/transicion", ['action' => 'obsolete'])->assertForbidden();
    rbacGrant($approver, 'document.obsolete', $this->company, $v->document_id);
    $this->post("$path/transicion", ['action' => 'obsolete'])->assertValid()->assertRedirect();
});

it('RBAC separa la programación documental, la nómina y las constancias externas', function () {
    $v = libraryVersion(['reader_ids' => [$this->officer->id]]);
    DB::table('people')->insert(['name' => 'Participante sin cuenta']);
    foreach (['view', 'schedule'] as $action) {
        rbacGrant($this->reader, 'document.'.$action, $this->company, $v->document_id);
    }
    $url = "/revision-documental/$v->id";
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.can_schedule', true)->where('versions.0.can_readers', false)
        ->where('readings.0.can_file', false)->has('users', 0)->has('readers', 0)->has('people', 0));
    $this->getJson($url)->assertForbidden();
    $this->getJson("$url/aprobaciones")->assertOk()->assertJsonPath('can_schedule', true);
    $this->postJson("$url/programar", ['owner_id' => $this->reader->id, 'due_on' => '2026-09-10', 'days' => 30])->assertCreated();
    rbacGrant($this->reader, 'document.readers', $this->company, $v->document_id);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.can_readers', true)->where('versions.0.can_external', false)
        ->has('readers', 1)->has('people', 0));
    rbacGrant($this->reader, 'document.external_reading', $this->company, $v->document_id);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('versions.0.can_external', true)->where('versions.0.can_update', false)->has('people', 1));
});

it('RBAC exige el permiso específico para comparar, transcribir y descargar en revisión documental', function () {
    $v = libraryVersion(['kind' => 'procedure'], ['review']);
    $url = "/revision-documental/$v->id";
    $file = $this->postJson("$url/adjuntar", [
        'file' => UploadedFile::fake()->createWithContent('acta.pdf', "%PDF-1.5\n%%EOF"),
        'format' => 'pdf', 'origin' => 'original',
    ])->assertCreated()->json('id');
    foreach (['view', 'file', 'approve'] as $operation) {
        rbacGrant($this->reader, 'document.'.$operation, $this->company, $v->document_id);
    }
    $this->actingAs($this->reader)->getJson("$url/comparar/$v->id")->assertForbidden();
    $this->postJson("$url/transcribir", ['file_id' => $file])->assertForbidden();
    $this->get("$url/archivos/$file")->assertForbidden();
    foreach (['compare', 'transcribe', 'download'] as $operation) {
        rbacGrant($this->reader, 'document.'.$operation, $this->company, $v->document_id);
    }
    $this->getJson("$url/comparar/$v->id")->assertOk();
    $this->postJson("$url/transcribir", ['file_id' => $file])->assertCreated();
    $this->get("$url/archivos/$file")->assertOk();
});

it('RBAC preserva el original de lectura sin exponer los archivos internos de revisión', function () {
    $v = libraryVersion(['reader_ids' => [$this->reader->id]]);
    $url = "/revision-documental/$v->id";
    $file = $this->postJson("$url/adjuntar", [
        'file' => UploadedFile::fake()->createWithContent('acta.pdf', "%PDF-1.5\n%%EOF"),
        'format' => 'pdf', 'origin' => 'original',
    ])->assertCreated()->json('id');
    $this->actingAs($this->reader)->get("/evidencias/versiones/$v->id")->assertOk();
    $this->get("$url/archivos/$file")->assertForbidden();
});

it('RBAC no amplía la creación entre empresas al combinar gestión local antigua y permisos nuevos', function () {
    libraryGrant('document', 'manage', null, $this->other);
    $draft = libraryVersion(['kind' => 'procedure', 'company_id' => $this->other], []);
    foreach (['view', 'create', 'update'] as $operation) {
        rbacGrant($this->reader, 'document.'.$operation, $this->company);
    }
    $fields = ['title' => 'Procedimiento local', 'kind' => 'procedure', 'company_id' => $this->other] + $this->base;
    $this->actingAs($this->reader)->post('/evidencias/documentos', $fields)->assertForbidden();
    $this->post('/evidencias/documentos', [
        'document_id' => $draft->document_id, 'base_version_id' => $draft->id,
    ] + $fields)->assertForbidden();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->has('creationCompanies', 1)->where('creationCompanies.0.id', $this->company)
        ->where('versions.0.can_manage', true)->where('versions.0.can_update', false));
});
