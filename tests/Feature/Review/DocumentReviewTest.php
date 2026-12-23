<?php

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentExport;
use App\Models\User;
use App\Review\Services\ReviewAssistant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

beforeEach(function () {
    Storage::set('private', Storage::fake('review-'.DB::getDatabaseName()));
    $this->travelTo('2026-06-10 10:00:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->second = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->base = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Oficina de prueba', 'country' => 'CL']),
        'title' => 'Guía interna', 'kind' => 'procedure', 'valid_from' => '2026-06-01', 'valid_until' => '2027-12-31',
        'markdown' => "# Plazos\nDiez días\nTexto anterior",
    ];
    $this->actingAs($this->officer)->post('/evidencias/documentos', $this->base)->assertValid();
    $this->reviewVersion = DB::table('document_versions')->sole();
    $this->reviewUrl = '/revision-documental/'.$this->reviewVersion->id;
});

it('abre la configuración desde Biblioteca y limita sus datos a la versión autorizada', function () {
    $id = $this->reviewVersion->id;
    $this->get('/revision-documental')->assertRedirect('/evidencias?view=documentos');
    $this->get("/revision-documental?version_id=$id")
        ->assertRedirect("/evidencias?view=documentos&version_id=$id&panel=aprobaciones");
    $this->getJson("$this->reviewUrl/aprobaciones")->assertOk()
        ->assertJsonPath('rule_company', 'Oficina de prueba')
        ->assertJsonMissingPath('text')->assertJsonMissingPath('draft')
        ->assertJsonMissingPath('files')->assertJsonMissingPath('threads')
        ->assertJsonMissingPath('changes')->assertJsonMissingPath('suggestions');
    $this->actingAs($this->reader)->getJson("$this->reviewUrl/aprobaciones")->assertForbidden();
});

it('preserva los tres formatos, transcribe en local y bloquea originales alterados', function () {
    $url = $this->reviewUrl;
    foreach (['docx', 'pdf'] as $ext) {
        $bytes = DocumentExport::render((object) ($this->base + ['current' => false, 'status' => 'draft', 'document_id' => 1, 'number' => 1]), "## 1. Plazos\n\n|Rol|Plazo|\n|---|---|\n|Auditor|Anual|", $ext);
        $data = ['file' => UploadedFile::fake()->createWithContent("archivo.$ext", $bytes), 'format' => $ext, 'origin' => 'original'];
        if ($ext === 'pdf') {
            $data += ['signer' => 'Firma declarada', 'signed_on' => '2026-06-09'];
        }
        $id = $this->postJson("$url/adjuntar", $data)->assertCreated()->json('id');
        $this->postJson("$url/adjuntar", $data)->assertConflict();
        $this->get("$url/archivos/$id")->assertOk()->assertContent($bytes);
        $this->postJson("$url/transcribir", ['file_id' => $id])->assertCreated()->assertSee('Auditor');
    }
    $this->getJson($url)->assertOk()->assertJsonCount(3, 'files')->assertSee('Firma declarada')->assertDontSee($this->reviewVersion->object_key);
    $this->assertDatabaseCount('document_versions', 1);
    $this->actingAs($this->reader)->get("$url/archivos/$id")->assertForbidden();
    $this->postJson("$url/adjuntar", $data)->assertForbidden();
    DB::table('review_files')->where('id', $id)->update(['sha256' => str_repeat('0', 64)]);
    $this->actingAs($this->officer)->get("$url/archivos/$id")->assertConflict();
    $this->assertDatabaseHas('audit_events', ['event' => 'review.damaged', 'object_id' => $id]);
});

it('conserva comentario y resolución en la versión original y verifica ambos permisos para comparar', function () {
    $url = $this->reviewUrl;
    $id = $this->postJson("$url/comentar", ['line' => 2, 'fragment' => 'Texto anterior', 'text' => '¿Eliminar?'])->assertCreated()->json('id');
    $this->actingAs($this->second)->postJson("$url/responder", ['thread' => $id, 'text' => 'Sí', 'resolve' => true])->assertCreated();
    $this->post('/evidencias/documentos', ['base_version_id' => $this->reviewVersion->id, 'document_id' => $this->reviewVersion->document_id, 'markdown' => "# Plazos\nCinco días"] + $this->base)->assertValid();
    $next = DB::table('document_versions')->max('id');
    $this->getJson($url)->assertJsonPath('threads.0.resolved_by', $this->second->id)->assertJsonPath('threads.0.replies.0.text', 'Sí');
    $this->getJson("/revision-documental/$next")->assertJsonCount(0, 'threads');
    $this->getJson("$url/comparar/$next")->assertOk()->assertJsonPath('left.text', $this->base['markdown'])->assertJsonPath('right.text', "# Plazos\nCinco días");
    $this->actingAs($this->reader)->getJson("$url/comparar/$next")->assertForbidden()->assertDontSee('Plazos');
});

it('guarda con revisión optimista y acepta o rechaza por fragmento sin sustituir la fuente', function () {
    $url = $this->reviewUrl;
    $this->postJson("$url/guardar", ['revision' => 0, 'markdown' => "Uno\nDos"])->assertCreated()->assertJsonPath('revision', 1);
    $this->postJson("$url/guardar", ['revision' => 0, 'markdown' => 'Perdido'])->assertConflict();
    $this->getJson($url)->assertJsonPath('draft.markdown', "Uno\nDos");
    $ids = [];
    foreach ([[0, 'Uno', "Uno\nMás"], [1, 'Dos', ''], [0, 'Uno', 'Conflicto']] as [$line,$fragment,$replacement]) {
        $ids[] = $this->postJson("$url/proponer", compact('line', 'fragment', 'replacement'))->assertCreated()->json('id');
    }
    $this->actingAs($this->second)->postJson("$url/decidir", ['change' => $ids[0], 'accept' => true])->assertCreated();
    $this->postJson("$url/decidir", ['change' => $ids[1], 'accept' => false])->assertCreated();
    $this->postJson("$url/decidir", ['change' => $ids[2], 'accept' => true])->assertConflict();
    $this->getJson($url)->assertJsonPath('draft.markdown', "Uno\nMás\nDos")->assertJsonPath('changes.1.accepted', false);
    $this->get('/evidencias/versiones/'.$this->reviewVersion->id)->assertContent($this->base['markdown']);
    $this->actingAs($this->reader)->postJson("$url/guardar", ['revision' => 2, 'markdown' => 'Otra'])->assertForbidden();
});

it('aplica la regla de tipo al ciclo real sin publicar ni repetir un voto', function () {
    $this->postJson($this->reviewUrl.'/regla', ['count' => 2, 'independent' => true])->assertCreated();
    $transition = '/evidencias/versiones/'.$this->reviewVersion->id.'/transicion';
    $this->post($transition, ['action' => 'review'])->assertValid();
    $this->post($transition, ['action' => 'approve'])->assertForbidden();
    $this->actingAs($this->second)->post($transition, ['action' => 'approve'])->assertValid();
    $this->assertDatabaseHas('document_versions', ['status' => 'review']);
    $this->post($transition, ['action' => 'approve'])->assertConflict();
    $this->post($transition, ['action' => 'publish'])->assertInvalid('action');
    $this->actingAs(User::factory()->create()->assignRole('oficial'))->post($transition, ['action' => 'approve'])->assertValid();
    $this->assertDatabaseHas('document_versions', ['status' => 'approved', 'published_at' => null]);
    $this->assertDatabaseCount('review_votes', 2);
});

it('identifica la empresa de la regla aunque cambie la administradora del grupo', function () {
    $company = $this->reviewVersion->company_id;
    $other = DB::table('companies')->insertGetId(['name' => 'Otra oficina', 'country' => 'CL']);
    $group = ['name' => 'Grupo de prueba', 'shared_sgsi' => true];
    $this->put('/organizacion/grupo', $group + ['revision' => 0, 'registration_company_id' => $company])->assertValid();
    $this->post('/evidencias/documentos', ['title' => 'Protocolo de grupo', 'reader_ids' => [$this->reader->id]] + $this->base)->assertValid();
    $id = DB::table('document_versions')->max('id');
    $this->put('/organizacion/grupo', $group + ['revision' => 1, 'registration_company_id' => $other])->assertValid();

    $this->getJson("/revision-documental/$id")->assertOk()
        ->assertJsonPath('rule_company', 'Oficina de prueba')->assertJsonMissingPath('version.rule_company');
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$id/transicion", compact('action'))->assertValid();
    }
    $this->postJson("/revision-documental/$id/regla", ['count' => 2, 'independent' => true])->assertCreated();
    $this->assertDatabaseHas('review_rules', ['company_id' => $company, 'kind' => 'procedure', 'count' => 2]);
    $this->assertDatabaseMissing('review_rules', ['company_id' => $other]);
    $this->actingAs($this->reader)->getJson("/revision-documental/$id")->assertForbidden();
    $this->getJson("/evidencias/versiones/$id/vista")->assertOk()->assertDontSee('Oficina de prueba')
        ->assertJsonMissingPath('rule_company')->assertJsonPath('sgsi_group_name', $group['name']);
});

it('reserva la empresa de la regla a quien puede editarla', function () {
    $rule = ['count' => 2, 'independent' => true];
    $this->postJson($this->reviewUrl.'/regla', $rule)->assertCreated();
    $this->actingAs($this->reader)->getJson($this->reviewUrl)->assertForbidden();
    DB::table('privilege_requests')->insert([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'document', 'action' => 'manage',
        'resource_id' => $this->reviewVersion->document_id, 'company_id' => $this->reviewVersion->company_id,
        'status' => 'granted', 'starts_at' => now(), 'granted_at' => now(), 'reason' => 'Revisión temporal',
    ]);
    $this->getJson($this->reviewUrl)->assertOk()->assertJsonPath('rule.count', 2)
        ->assertJsonMissingPath('rule_company')->assertJsonMissingPath('rule.company_id')->assertDontSee('Oficina de prueba');
    $this->postJson($this->reviewUrl.'/regla', $rule)->assertForbidden();
});

it('avisa del atraso una vez y solo el responsable puede ratificar', function () {
    $this->postJson($this->reviewUrl.'/programar', ['owner_id' => $this->second->id, 'due_on' => '2026-06-08', 'days' => 30])->assertCreated();
    $this->artisan('revision:avisar')->assertSuccessful();
    $this->artisan('revision:avisar')->assertSuccessful();
    expect(DB::table('notice_outbox')->where('key', 'like', 'revision.%')->count())->toBe(1);
    $this->assertDatabaseHas('notice_outbox', ['url' => '/evidencias?view=documentos&version_id='.$this->reviewVersion->id.'&panel=aprobaciones']);
    $this->postJson($this->reviewUrl.'/ratificar', ['text' => 'Sigue adecuado'])->assertForbidden();
    $this->actingAs($this->second)->postJson($this->reviewUrl.'/ratificar', ['text' => 'Sigue adecuado'])->assertCreated();
    $this->getJson($this->reviewUrl)->assertJsonPath('schedule.due_on', '2026-07-10')->assertSee('Sigue adecuado');
});

it('coteja las fuentes enviadas y registra la decisión sin editar los originales', function () {
    $this->post('/evidencias/documentos', ['base_version_id' => $this->reviewVersion->id, 'document_id' => $this->reviewVersion->document_id, 'markdown' => 'Cinco días'] + $this->base)->assertValid();
    $next = DB::table('document_versions')->max('id');
    $service = app(ReviewAssistant::class);
    $sources = [];
    foreach ([$this->reviewVersion->id, $next] as $id) {
        $type = 'revision';
        $source = $service->share($this->officer, $type, $id);
        $sources[] = compact('type', 'id') + ['fragment' => $source['text']] + $source;
    }
    $proposal = $service->propose($this->officer, 'revision', $this->reviewVersion->id, $sources, 'Plazos diferentes');
    $this->getJson($this->reviewUrl)->assertSee('Plazos diferentes');
    $this->postJson($this->reviewUrl.'/dictamen', $proposal + ['accept' => true, 'text' => 'Confirmado'])->assertCreated();
    $this->assertDatabaseHas('review_suggestions', ['accepted' => true]);
    $this->assertDatabaseCount('document_versions', 2);
});

it('confirma destinatarios por sociedad, área y cargo y separa aviso general de lectura vigente', function () {
    $company = $this->base['company_id'];
    $area = DB::table('areas')->insertGetId(['name' => 'Grupo de revisión']);
    $position = DB::table('positions')->insertGetId(['name' => 'Analista']);
    $function = DB::table('functions')->insertGetId(['name' => 'Documentar']);
    $this->reader->update(['person_id' => DB::table('people')->insertGetId(['name' => 'Persona sintética'])]);
    DB::table('assignments')->insert(['company_id' => $company, 'person_id' => $this->reader->person_id, 'area_id' => $area, 'position_id' => $position, 'function_id' => $function, 'starts_at' => now()]);
    $this->post('/evidencias/documentos', ['title' => 'Política dirigida', 'kind' => 'policy', 'reader_ids' => [$this->reader->id, $this->second->id], 'reading_days' => 3,
        'target_company_id' => $company, 'area_id' => $area, 'position_id' => $position, 'valid_from' => '2026-06-15'] + $this->base)->assertValid();
    $id = DB::table('document_versions')->max('id');
    $url = "/revision-documental/$id";
    $this->getJson($url)->assertJsonCount(1, 'recipients')->assertJsonPath('recipients.0.id', $this->reader->id)->assertJsonPath('recipients.0.due', null);
    $this->postJson("$url/distribuir", ['recipients' => [$this->second->id]])->assertConflict();
    $this->postJson("$url/distribuir", ['recipients' => [$this->reader->id]])->assertCreated();
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$id/transicion", compact('action'))->assertValid();
    }
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $this->second->id, 'key' => "policy.approved.$id", 'url' => null]);
    $this->artisan('revision:avisar')->assertSuccessful();
    $this->assertDatabaseMissing('notice_outbox', ['key' => "lectura.$id"]);
    $this->travelTo('2026-06-15 10:00:00');
    $this->artisan('revision:avisar')->assertSuccessful();
    $this->getJson($url)->assertJsonPath('recipients.0.due', '2026-06-18');
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $this->reader->id, 'key' => "lectura.$id", 'url' => "/evidencias?view=lecturas&reading_id=$id"]);
    $this->assertDatabaseMissing('notice_outbox', ['user_id' => $this->second->id, 'key' => "lectura.$id"]);
    $this->actingAs($this->reader)->getJson($url)->assertForbidden();
});

it('preserva la posición de una imagen incrustada de Word y detecta la conversión incompleta', function () {
    $word = new PhpWord;
    $section = $word->addSection();
    $section->addText('1. Antes de la imagen');
    $section->addImage(UploadedFile::fake()->image('ejemplo.png', 90, 50)->get());
    $section->addText('Texto posterior');
    $tmp = tmpfile();
    $path = stream_get_meta_data($tmp)['uri'];
    IOFactory::createWriter($word, 'Word2007')->save($path);
    $id = $this->postJson($this->reviewUrl.'/adjuntar', ['file' => UploadedFile::fake()->createWithContent('archivo.docx', file_get_contents($path)), 'format' => 'docx', 'origin' => 'original'])->assertCreated()->json('id');
    fclose($tmp);
    $output = $this->postJson($this->reviewUrl.'/transcribir', ['file_id' => $id])->assertCreated()->assertJsonCount(1, 'images')->json();
    expect($output['text'])->toMatch('/Antes.*\[Imagen 1\].*posterior/s')->and($output['images'][0])->toStartWith('data:image/png;base64,');
    $pdf = $this->postJson($this->reviewUrl.'/adjuntar', ['file' => UploadedFile::fake()->createWithContent('archivo.pdf', "%PDF-1.5\n%%EOF"), 'format' => 'pdf', 'origin' => 'original'])->assertCreated()->json('id');
    $partial = $this->postJson($this->reviewUrl.'/transcribir', ['file_id' => $pdf])->assertCreated()->json();
    expect($partial['notice'])->toContain('parcial')->and($partial['text'])->toContain('Página 1');
});

it('rechaza datos ajenos al contrato e impide confundir una copia con un original', function () {
    $this->postJson($this->reviewUrl.'/guardar', ['revision' => 0, 'markdown' => 'Prueba', 'author_id' => $this->second->id])->assertUnprocessable();
    $this->postJson($this->reviewUrl.'/adjuntar', ['format' => 'md', 'origin' => 'original', 'file' => UploadedFile::fake()->createWithContent('otro.md', 'Otro texto')])->assertConflict();
    $this->assertDatabaseCount('review_files', 0);
});

it('no reutiliza el voto de una versión sustituida para otra posterior', function () {
    $first = $this->reviewVersion->id;
    $this->postJson($this->reviewUrl.'/regla', ['count' => 2, 'independent' => false])->assertCreated();
    foreach (['review', 'approve'] as $action) {
        $this->post("/evidencias/versiones/$first/transicion", compact('action'))->assertValid();
    }
    $this->post('/evidencias/documentos', ['base_version_id' => $first, 'document_id' => $this->reviewVersion->document_id, 'markdown' => 'Cambios'] + $this->base)->assertValid();
    $next = DB::table('document_versions')->max('id');
    $this->actingAs($this->second)->post("/evidencias/versiones/$first/transicion", ['action' => 'approve'])->assertInvalid('action');
    foreach (['review', 'approve'] as $action) {
        $this->post("/evidencias/versiones/$next/transicion", compact('action'))->assertValid();
    }
    $this->assertDatabaseHas('document_versions', ['id' => $next, 'status' => 'review']);
    $this->assertDatabaseCount('review_votes', 2);
});

it('retira el pendiente individual tras votar y mantiene el pendiente de los demás', function () {
    $this->postJson($this->reviewUrl.'/regla', ['count' => 2, 'independent' => false])->assertCreated();
    foreach (['review', 'approve'] as $action) {
        $this->post("/evidencias/versiones/{$this->reviewVersion->id}/transicion", compact('action'))->assertValid();
    }
    expect(DocumentPolicy::approvalsFor($this->officer)->count())->toBe(0)
        ->and(DocumentPolicy::approvalsFor($this->second)->count())->toBe(1);
});
