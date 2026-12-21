<?php

use App\Compliance\Actions\ManageDocument;
use App\Compliance\Data\DocumentVersionData;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-06-10 10:00:00');
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->base = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Organización de prueba', 'country' => 'CL']),
        'title' => 'Guía de accesos', 'kind' => 'procedure',
        'valid_from' => '2026-06-10', 'valid_until' => '2026-07-10',
        'markdown' => "    línea indentada  \r\n\tTexto de prueba  \n\n",
        'source_note' => 'Consolidación de dos borradores',
    ];
    $this->actingAs($this->officer);
});

it('conserva cada byte del Markdown cifrado y restringe los datos privados de la versión', function () {
    $this->post('/evidencias/documentos', $this->base + [
        'author_id' => $this->reader->id, 'mime' => 'text/html', 'status' => 'published',
    ])->assertRedirect()->assertValid();

    $v = DB::table('document_versions')->sole();
    $text = $this->base['markdown'];
    expect($v->status)->toBe('draft')->and($v->author_id)->toBe($this->officer->id)
        ->and($v->mime)->toBe('text/markdown')->and($v->bytes)->toBe(strlen($text))
        ->and($v->sha256)->toBe(hash('sha256', $text))->and($v->confirmed_at)->not->toBeNull()
        ->and($v->organization_wide)->toBeFalse()
        ->and(Storage::disk('private')->get($v->object_key))->not->toContain('Texto de prueba')
        ->and(json_encode($v))->not->toContain('Texto de prueba');
    $this->get('/evidencias')->assertDontSee('Texto de prueba')->assertDontSee($v->object_key)->assertDontSee($v->sha256)
        ->assertInertia(fn (Page $page) => $page->where('versions.0.mime', 'text/markdown')
            ->where('versions.0.source_note', $this->base['source_note'])->missing('versions.0.markdown'));
    $this->get("/evidencias/versiones/$v->id")->assertDownload("documento-$v->document_id-v1.md")
        ->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertContent($text);
    $this->assertDatabaseHas('audit_events', ['event' => 'version.download', 'object_id' => $v->id]);
    expect(DB::table('audit_events')->pluck('changes')->toJson())->not->toContain('Texto de prueba', $v->source_note);
    $this->actingAs($this->reader)->get("/evidencias/versiones/$v->id")->assertForbidden();
    $this->post('/evidencias/documentos', $this->base)->assertForbidden();
    $this->get('/evidencias')->assertDontSee($v->source_note)->assertDontSee('Texto de prueba');
});

it('valida exclusividad, texto UTF-8, límite en bytes y nota sin copiar el contenido a la sesión', function () {
    $url = '/evidencias/documentos';
    $file = UploadedFile::fake()->createWithContent('guia.txt', 'Copia');
    $this->post($url, ['file' => $file] + $this->base)->assertInvalid('file');
    $this->post($url, ['source_note' => str_repeat('x', 501)] + $this->base)->assertInvalid('source_note')
        ->assertSessionMissing('_old_input.markdown')->assertSessionMissing('_old_input.source_note');
    foreach ([null, '', " \r\n\t ", "\u{00a0}\u{200b}", ['texto'], "\xff", "a\0b", "a\x1bb", "a\u{202e}b", str_repeat('á', 131073)] as $value) {
        $this->post($url, ['markdown' => $value] + $this->base)->assertInvalid('markdown')
            ->assertSessionMissing('_old_input.markdown');
    }
    $this->assertDatabaseCount('documents', 0);
    $this->post($url, ['markdown' => str_repeat('á', 131072), 'source_note' => str_repeat('ñ', 500)] + $this->base)
        ->assertRedirect()->assertValid();
    expect(DB::table('document_versions')->sole()->bytes)->toBe(262144);
});

it('distingue empresas y tipos y bloquea las copias de título equivalente en archivo y Markdown', function () {
    $url = '/evidencias/documentos';
    $this->post($url, $this->base)->assertValid();
    $duplicate = ['title' => "  GUI\u{301}A   DE\tACCESOS "] + $this->base;
    $this->post($url, $duplicate)->assertInvalid('title');
    unset($duplicate['markdown']);
    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('guia.txt', 'Otra copia')] + $duplicate)
        ->assertInvalid('title');
    $this->assertDatabaseCount('documents', 1);
    $this->assertDatabaseCount('document_versions', 1);
    $company = DB::table('companies')->insertGetId(['name' => 'Segunda empresa ficticia', 'country' => 'CL']);
    $this->post($url, ['company_id' => $company] + $this->base)->assertValid();
    $this->post($url, ['kind' => 'policy', 'reading_days' => 4] + $this->base)->assertValid();
    $this->assertDatabaseCount('documents', 3);
});

it('permite al autor reintentar una primera carga interrumpida sin duplicar ni confirmar la anterior', function () {
    $doc = array_intersect_key($this->base, array_flip(['company_id', 'kind', 'title']));
    $dates = array_intersect_key($this->base, array_flip(['valid_from', 'valid_until']));
    expect(fn () => VersionVault::store($this->officer, 'Sin confirmar', $doc, $dates, function () {
        throw new RuntimeException('Interrupción');
    }))->toThrow(RuntimeException::class);
    $interrupted = DB::table('document_versions')->sole();
    $another = User::factory()->create()->assignRole('oficial');
    $this->actingAs($another)->post('/evidencias/documentos', $this->base)->assertInvalid('title');
    $this->actingAs($this->officer)->post('/evidencias/documentos', $this->base)->assertRedirect()->assertValid();
    $this->assertDatabaseCount('documents', 1);
    $this->assertDatabaseHas('document_versions', ['id' => $interrupted->id, 'confirmed_at' => null]);
    $retry = DB::table('document_versions')->whereNotNull('confirmed_at')->sole();
    expect($retry->document_id)->toBe($interrupted->document_id)->and($retry->number)->toBe(2);
    $this->get("/evidencias/versiones/$interrupted->id")->assertForbidden();
});

it('exige la última versión confirmada del mismo documento y permite continuar desde un archivo', function () {
    $url = '/evidencias/documentos';
    $file = $this->base;
    unset($file['markdown']);
    $file['file'] = UploadedFile::fake()->createWithContent('guia.txt', 'Texto original');
    $this->post($url, $file)->assertValid();
    $old = DB::table('document_versions')->sole();
    $next = ['document_id' => $old->document_id] + $this->base;
    $this->post($url, $next)->assertInvalid('base_version_id');
    $this->post($url, ['title' => 'Otro documento'] + $this->base)->assertValid();
    $other = DB::table('document_versions')->max('id');
    $this->post($url, ['base_version_id' => $other] + $next)->assertInvalid('base_version_id');
    $this->post($url, ['base_version_id' => (string) $old->id] + $next)->assertValid();
    $this->post($url, ['base_version_id' => $old->id, 'markdown' => 'Cambio tardío'] + $next)->assertInvalid('base_version_id');
    $this->get("/evidencias/versiones/$old->id")->assertContent('Texto original');
    $history = DB::table('document_versions')->where('document_id', $old->document_id)->orderBy('number')->get();
    expect($history->pluck('number')->all())->toBe([1, 2])
        ->and(VersionVault::verifiedBytes($history->last()))->toBe($this->base['markdown']);
});

it('acepta un adjunto solo si parte de la última versión confirmada', function () {
    $url = '/evidencias/documentos';
    $this->post($url, $this->base)->assertValid();
    $first = DB::table('document_versions')->sole();
    $upload = fn () => [
        'document_id' => $first->document_id, 'markdown' => null,
        'file' => UploadedFile::fake()->createWithContent('original.txt', 'Versión revisada'),
    ] + $this->base;
    $this->post($url, $upload())->assertInvalid('base_version_id');
    $base = ['base_version_id' => $first->id];
    $this->post($url, $base + $upload())->assertValid();
    $this->post($url, $base + $upload())->assertInvalid('base_version_id');
    $latest = DB::table('document_versions')->where('number', 2)->sole();
    expect(VersionVault::verifiedBytes($latest))->toBe('Versión revisada');
    $this->assertDatabaseCount('document_versions', 2);
});

it('vuelve a comprobar la base si otra edición se confirma durante la carga', function (bool $attach) {
    $this->post('/evidencias/documentos', $this->base)->assertValid();
    $first = DB::table('document_versions')->sole();
    $edit = ['document_id' => $first->document_id, 'base_version_id' => $first->id] + $this->base;
    $waiting = true;
    DB::listen(function (QueryExecuted $query) use (&$waiting, $edit) {
        if ($waiting && str_starts_with($query->sql, 'insert into "document_versions"')) {
            $waiting = false;
            app(ManageDocument::class)->create($this->officer, DocumentVersionData::validateAndCreate(['markdown' => 'Otra edición'] + $edit));
        }
    });
    $changes = $attach
        ? ['markdown' => null, 'file' => UploadedFile::fake()->createWithContent('original.txt', 'Archivo tardío')]
        : ['markdown' => 'Edición tardía'];
    $this->post('/evidencias/documentos', $changes + ['reader_ids' => [$this->reader->id]] + $edit)
        ->assertInvalid('base_version_id');
    $confirmed = DB::table('document_versions')->whereNotNull('confirmed_at')->orderBy('number')->get();
    expect($confirmed)->toHaveCount(2)->and(VersionVault::verifiedBytes($confirmed->last()))->toBe('Otra edición');
    $pending = DB::table('document_versions')->whereNull('confirmed_at')->sole();
    $this->get("/evidencias/versiones/$pending->id")->assertForbidden();
    $this->assertDatabaseCount('document_readers', 0);
})->with(['editor visual' => [false], 'adjunto' => [true]]);

it('limita al aprobador de procedimientos a la versión en revisión y detecta daños antes de aprobar', function () {
    $this->post('/evidencias/documentos', $this->base)->assertValid();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    DB::table('privilege_requests')->insert([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'document', 'action' => 'approve',
        'resource_id' => $v->document_id, 'company_id' => $v->company_id, 'status' => 'granted', 'starts_at' => now(),
        'ends_at' => now()->addHour(), 'reason' => 'Revisión temporal', 'granted_at' => now(),
    ]);
    $this->actingAs($this->reader)->get($url)->assertForbidden();
    $this->actingAs($this->officer)->post("$url/transicion", ['action' => 'review'])->assertValid();
    $this->actingAs($this->reader)->get($url)->assertContent($this->base['markdown']);
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('versions.0.source_note', $v->source_note));
    $this->travel(61)->minutes();
    $this->get($url)->assertForbidden();
    $this->get('/evidencias')->assertDontSee($v->source_note);
    Storage::disk('private')->put($v->object_key, Crypt::encryptString(base64_encode('Texto distinto')));
    $this->actingAs($this->officer)->post("$url/transicion", ['action' => 'approve'])->assertStatus(409);
    $this->get($url)->assertForbidden();
    expect(DB::table('document_versions')->sole()->damaged_at)->not->toBeNull();
});

it('muestra solo la versión vigente a lectores individuales y conserva la confirmación por versión', function (string $kind) {
    $data = ['kind' => $kind, 'reading_days' => 5, 'reader_ids' => [$this->reader->id]] + $this->base;
    $this->post('/evidencias/documentos', $data)->assertValid();
    $first = DB::table('document_versions')->sole();
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$first->id/transicion", compact('action'))->assertRedirect()->assertValid();
    }
    $this->post('/evidencias/documentos', [
        'document_id' => $first->document_id, 'base_version_id' => $first->id, 'valid_from' => '2026-06-12', 'markdown' => 'Nueva edición',
    ] + $data)->assertValid();
    $next = DB::table('document_versions')->orderByDesc('number')->first();
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$next->id/transicion", compact('action'))->assertValid();
    }
    $this->actingAs($this->reader)->get('/evidencias')->assertDontSee($first->source_note)
        ->assertInertia(fn (Page $page) => $page->has('versions', 0)->has('readings', 1)
            ->where('readings.0.id', $first->id)->where('readings.0.mime', 'text/markdown')
            ->where('readings.0.organization_wide', false)->where('readings.0.due_on', '2026-06-15')
            ->missing('readings.0.source_note'));
    $this->get("/evidencias/versiones/$next->id")->assertForbidden();
    $this->get("/evidencias/versiones/$first->id")->assertContent($this->base['markdown']);
    $this->post("/evidencias/versiones/$first->id/lectura")->assertRedirect()->assertValid();
    $this->travel(2)->days();
    $this->get("/evidencias/versiones/$first->id")->assertForbidden();
    $this->get("/evidencias/versiones/$next->id")->assertContent('Nueva edición');
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('readings.0.id', $next->id)->where('readings.0.read_on', null));
    $this->travel(30)->days();
    $this->get("/evidencias/versiones/$next->id")->assertForbidden();
})->with(['policy', 'annex']);
