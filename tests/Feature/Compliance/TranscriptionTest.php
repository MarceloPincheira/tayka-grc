<?php

use App\Compliance\Services\DocumentExport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->base = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Sociedad de prueba', 'country' => 'CL']),
        'title' => 'Guía de revisión', 'kind' => 'procedure', 'valid_from' => '2025-01-01', 'valid_until' => '2099-01-01',
    ];
});

function uploadTranscriptionSource(string $format, ?string $bytes = null): object
{
    $bytes ??= DocumentExport::render((object) (test()->base + [
        'current' => false, 'status' => 'draft', 'document_id' => 1, 'number' => 1,
    ]), "## Alcance\n\nVerificar permisos mensuales.\n\n|Rol|Frecuencia|\n|---|---|\n|Auditor|Anual|", $format);
    test()->post('/evidencias/documentos', test()->base + [
        'file' => UploadedFile::fake()->createWithContent("guia.$format", $bytes),
    ])->assertValid()->assertRedirect();

    return DB::table('document_versions')->sole();
}

it('transcribe el original local, conserva sus bytes y separa el historial de correcciones', function (string $format) {
    $v = uploadTranscriptionSource($format);
    $base = "/evidencias/versiones/$v->id";
    $url = "$base/transcripciones";
    $this->getJson($url)->assertOk()->assertJsonPath('current', null);
    $this->postJson($url)->assertCreated()->assertJsonPath('current.revision', 1)
        ->assertJsonPath('current.automatic', true)->assertJsonPath('current.author', $this->officer->name);
    $first = $this->getJson($url)->assertOk()->json('current.markdown');
    expect($first)->toContain('Guía de revisión', 'Alcance', 'Verificar permisos mensuales', 'Auditor', 'Anual');
    if ($format === 'docx') {
        expect(str_replace('**', '', $first))->toMatch('/\|\s*Rol\s*\|\s*Frecuencia\s*\|/')->toMatch('/\|\s*:?-{3,}:?\s*\|/');
    }
    $this->postJson($url)->assertConflict();
    $input = ['base_revision' => 1, 'markdown' => "## Cotejo interno\n\nTexto corregido.", 'author_id' => $this->reader->id];
    $this->postJson("$url/correcciones", $input)->assertCreated()->assertJsonPath('current.revision', 2)
        ->assertJsonPath('current.author', $this->officer->name)->assertJsonPath('current.automatic', false)
        ->assertJsonPath('current.markdown', $input['markdown'])->assertJsonCount(2, 'history');
    $this->postJson("$url/correcciones", $input)->assertConflict();
    $this->getJson("$url/1")->assertOk()->assertJsonPath('current.markdown', $first);
    $this->get("$url/2/descarga")->assertDownload("documento-$v->document_id-v1-r2.md")->assertContent($input['markdown'])
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect(hash('sha256', $this->get($base)->assertOk()->getContent()))->toBe($v->sha256);
    $this->assertDatabaseCount('document_versions', 1);
    $this->assertDatabaseHas('document_versions', ['id' => $v->id, 'status' => 'draft']);
    $this->assertDatabaseCount('document_readings', 0);
    $this->assertDatabaseHas('audit_events', ['event' => 'transcription.correct', 'object_id' => $v->id]);
    expect(DB::table('document_transcriptions')->get()->toJson())->not->toContain('Cotejo interno', 'Verificar permisos');
    expect(DB::table('audit_events')->get()->toJson())->not->toContain('Cotejo interno', 'Verificar permisos');
})->with(['docx', 'pdf']);

it('identifica la copia Markdown de la revisión solicitada sin alterar su fuente ni el original Word', function () {
    $v = uploadTranscriptionSource('docx');
    $base = "/evidencias/versiones/$v->id";
    $url = "$base/transcripciones";
    $first = $this->postJson($url)->assertCreated()->json('current.markdown');
    $this->postJson("$url/correcciones", ['base_revision' => 1, 'markdown' => 'Versión siguiente'])->assertCreated();
    $this->getJson("$url/1/descarga?logo=otro")->assertUnprocessable()->assertJsonValidationErrors('logo');
    $this->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->image('vertical.png', 200, 800),
        'alignment' => 'right', 'width' => 320, 'revision' => 0,
    ])->assertValid()->assertRedirect();
    $copy = $this->get("$url/1/descarga?logo=1")->assertDownload("documento-$v->document_id-v1-r1-con-logo.md")->getContent();
    expect($copy)->toContain('align="right"', 'width="80"', 'height="320"', 'data:image/png;base64,')
        ->toEndWith("\n\n".$first);
    expect($copy)->not->toContain('Versión siguiente');
    $this->get("$url/1/descarga")->assertContent($first);
    $this->getJson("$url/1")->assertJsonPath('current.markdown', $first);
    expect(hash('sha256', $this->get("$base?logo=1")->assertOk()->getContent()))->toBe($v->sha256);
    $this->assertDatabaseCount('document_transcriptions', 2);
    $this->actingAs($this->reader)->get("$url/1/descarga?logo=1")->assertForbidden();
});

it('exige permiso e integridad en todas las operaciones', function () {
    $v = uploadTranscriptionSource('docx');
    $url = "/evidencias/versiones/$v->id/transcripciones";
    $this->postJson($url)->assertCreated();
    $this->actingAs($this->reader)->getJson($url)->assertForbidden();
    $this->postJson($url)->assertForbidden();
    $this->get("$url/1/descarga")->assertForbidden();
    $this->postJson("$url/correcciones", ['base_revision' => 1, 'markdown' => 'Nuevo'])->assertForbidden();
    $this->actingAs($this->officer)->postJson("$url/correcciones", ['base_revision' => 1, 'markdown' => str_repeat('a', 262145)])->assertUnprocessable();
    Storage::disk('private')->put($v->object_key, 'alterado');
    $this->getJson($url)->assertConflict()->assertDontSee('Verificar permisos');
    $this->get("$url/1/descarga")->assertForbidden();
    $this->assertDatabaseCount('document_transcriptions', 1);
});

it('no ofrece una copia inexistente de un PDF ilegible', function () {
    $v = uploadTranscriptionSource('pdf', "%PDF-1.4\n%%EOF");
    $this->postJson("/evidencias/versiones/$v->id/transcripciones")->assertUnprocessable()->assertJsonValidationErrors('file');
    $this->assertDatabaseCount('document_transcriptions', 0);
    $this->get("/evidencias/versiones/$v->id")->assertOk();
});

it('mantiene el flujo Markdown nativo', function () {
    $this->post('/evidencias/documentos', $this->base + ['markdown' => '# Manual'])->assertValid();
    $v = DB::table('document_versions')->sole();
    $this->postJson("/evidencias/versiones/$v->id/transcripciones")->assertUnprocessable();
    $this->get("/evidencias/versiones/$v->id/vista")->assertOk();
});

it('permite consultar la representación de la versión vigente y deja de servirla al retirar acceso', function () {
    $version = uploadTranscriptionSource('pdf');
    $url = "/evidencias/versiones/$version->id";
    $this->postJson("$url/transcripciones")->assertCreated();
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("$url/transicion", compact('action'))->assertValid();
    }
    $access = "/evidencias/documentos/$version->document_id/acceso";
    $this->post($access, ['user_id' => $this->reader->id, 'enabled' => true])->assertValid();
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn ($page) => $page->where('readings.0.transcribed', true));
    $this->getJson("$url/transcripciones")->assertOk()->assertJsonPath('can_manage', false);
    $this->postJson("$url/transcripciones/correcciones", ['base_revision' => 1, 'markdown' => 'Intento'])->assertForbidden();
    $this->actingAs($this->officer)->post($access, ['user_id' => $this->reader->id, 'enabled' => false])->assertValid();
    $this->actingAs($this->reader)->getJson("$url/transcripciones")->assertForbidden();
    $this->get("$url/transcripciones/1/descarga")->assertForbidden();
});

it('distingue páginas vacías de un documento sin texto y conserva la numeración del PDF', function () {
    $pdf = new Dompdf\Dompdf;
    $pdf->loadHtml('<p>Permisos</p><div style="page-break-before:always">&nbsp;</div><p style="page-break-before:always">Anexo</p>');
    $pdf->render();
    $v = uploadTranscriptionSource('pdf', $pdf->output());
    $response = $this->postJson("/evidencias/versiones/$v->id/transcripciones")->assertCreated();
    expect($response->json('current.notice'))->toContain('parcial')
        ->and($response->json('current.markdown'))->toContain('Página 1', 'Página 2', 'Sin texto extraíble', 'Página 3', 'Anexo');
});

it('indica que hace falta OCR para una página sin texto sin guardar la copia', function () {
    $pdf = new Dompdf\Dompdf;
    $pdf->loadHtml('<div style="height:100px;background:#ccc">&nbsp;</div>');
    $pdf->render();
    $v = uploadTranscriptionSource('pdf', $pdf->output());
    $response = $this->postJson("/evidencias/versiones/$v->id/transcripciones")->assertUnprocessable();
    expect($response->json('errors.file.0'))->toContain('OCR');
    $this->assertDatabaseCount('document_transcriptions', 0);
});

it('indica la disponibilidad del logo también en la vista de las transcripciones', function () {
    $v = uploadTranscriptionSource('docx');
    $url = "/evidencias/versiones/$v->id/transcripciones";
    $source = $this->postJson($url)->assertCreated()->assertJsonMissingPath('logo_available')->json('current.markdown');
    $this->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->image('insignia.png', 160, 60),
        'width' => 120, 'alignment' => 'right', 'revision' => 0,
    ])->assertRedirect()->assertValid();
    $this->getJson("$url/1")->assertOk()->assertJsonPath('logo_available', true)
        ->assertJsonPath('current.markdown', $source)->assertDontSee('base64');
    $this->actingAs($this->reader)->getJson($url)->assertForbidden()->assertDontSee('logo_available');
});
