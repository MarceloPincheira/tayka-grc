<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use Tests\Support\DocumentArchive;

beforeEach(function () {
    $this->travelTo('2026-08-10 12:00');
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->base = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Sociedad de prueba', 'country' => 'CL']),
        'kind' => 'procedure', 'title' => 'Manual interno',
        'valid_from' => '2026-08-10', 'valid_until' => '2026-08-31',
        'markdown' => "# Revisión\n\nComprobar permisos y dejar constancia.\n",
        'reader_ids' => [$this->reader->id],
    ];
    $this->actingAs($this->officer)->post('/evidencias/documentos', $this->base)->assertValid()->assertRedirect();
});

function publishIssuedVersion(int $id): void
{
    foreach (['review', 'approve', 'publish'] as $action) {
        test()->post("/evidencias/versiones/$id/transicion", compact('action'))->assertValid()->assertRedirect();
    }
}

it('conserva una copia cifrada y entrega sus bytes exactos junto al original', function (string $format) {
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id/exportar/$format";
    $prefix = "manual-interno-$v->document_id-v1";
    $bytes = $this->get($url)->assertDownload("$prefix.$format")->getContent();
    $this->travel(10)->minutes();
    $bundle = $this->get($url.'?markdown=1')->assertOk()->assertDownload("$prefix-$format.zip")
        ->assertHeader('Content-Type', 'application/zip')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect(DocumentArchive::entries($bundle->getContent()))->toBe(["$prefix.md" => $this->base['markdown'], "$prefix.$format" => $bytes]);
    $this->get($url)->assertContent($bytes);
    $issued = DB::table('document_issues')->sole();
    expect($issued->source_sha256)->toBe($v->sha256)
        ->and($issued->sha256)->toBe(hash('sha256', $bytes))
        ->and($issued->issued_by)->toBe($this->officer->id)
        ->and($issued->content)->not->toBe($bytes)
        ->and(Crypt::decryptString($issued->content))->toBe($bytes)
        ->and($issued->label)->toBe('Borrador')
        ->and($issued->valid_until)->toBe('2026-08-31');
    $this->assertDatabaseCount('document_versions', 1);
    $this->assertDatabaseCount('document_readings', 0);
    $this->assertDatabaseHas('audit_events', ['event' => 'document.export.bundle', 'object_id' => $v->id]);
})->with(['docx', 'pdf']);

it('incrusta la misma imagen local en Word y Markdown sin cambiar la fuente ni el ZIP', function (string $alignment) {
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $prefix = "manual-interno-$v->document_id-v1";
    $this->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->image('marca.jpg', 480, 240),
        'alignment' => $alignment, 'width' => 160, 'revision' => 0,
    ])->assertValid()->assertRedirect();
    publishIssuedVersion($v->id);
    $this->actingAs($this->reader);
    $source = $this->base['markdown'];
    $this->get($url)->assertDownload("documento-$v->document_id-v1.md")->assertContent($source);
    $copy = $this->get("$url?logo=1")->assertDownload("documento-$v->document_id-v1-con-logo.md")
        ->assertHeader('X-Content-Type-Options', 'nosniff')->getContent();
    expect($copy)->toEndWith("\n\n".$source);
    $html = new DOMDocument;
    $html->loadHTML('<meta charset="UTF-8">'.(new GithubFlavoredMarkdownConverter)->convert($copy)->getContent(), LIBXML_NONET);
    $paragraph = $html->getElementsByTagName('p')->item(0);
    $image = $paragraph->getElementsByTagName('img')->item(0);
    expect($paragraph->getAttribute('align'))->toBe($alignment)
        ->and($image->getAttribute('alt'))->toBe('Logo de la organización')
        ->and($image->getAttribute('width'))->toBe('160')
        ->and($image->getAttribute('height'))->toBe('80')
        ->and($image->getAttribute('src'))->toStartWith('data:image/png;base64,')
        ->and($html->getElementsByTagName('h1')->length)->toBe(1);
    $png = base64_decode(explode(',', $image->getAttribute('src'))[1], true);
    expect(getimagesizefromstring($png)['mime'])->toBe('image/png');
    $word = $this->get("$url/exportar/docx")->assertOk()->getContent();
    $parts = DocumentArchive::entries($word);
    $xml = new DOMDocument;
    expect($xml->loadXML($parts['word/document.xml'], LIBXML_NONET))->toBeTrue();
    $xpath = new DOMXPath($xml);
    $first = '/w:document/w:body/w:p[1]';
    expect($xpath->evaluate("string($first/w:pPr/w:jc/@w:val)"))->toBe($alignment)
        ->and($xpath->evaluate("string($first//v:shape/@style)"))->toContain('width:120pt', 'height:60pt')
        ->and($xpath->evaluate('string(/w:document/w:body/w:p[2])'))->toBe($this->base['title']);
    $rel = $xpath->evaluate("string($first//v:imagedata/@r:id)");
    $xml->loadXML($parts['word/_rels/document.xml.rels'], LIBXML_NONET);
    $target = (new DOMXPath($xml))->evaluate("string(//*[@Id='$rel']/@Target)");
    expect($target)->toStartWith('media/')->and($parts["word/$target"])->toBe($png);
    $bundle = $this->get("$url/exportar/docx?markdown=1")->assertOk()->getContent();
    expect(DocumentArchive::entries($bundle))->toBe(["$prefix.md" => $source, "$prefix.docx" => $word]);
    $this->assertDatabaseCount('document_issues', 1);
    $this->assertDatabaseCount('document_versions', 1);
    $this->assertDatabaseCount('document_readings', 0);
    DB::table('document_readers')->where('document_id', $v->document_id)->update(['revoked_at' => now()]);
    $this->get("$url?logo=1")->assertForbidden();
    $this->get("$url/exportar/docx")->assertForbidden();
})->with(['left', 'center', 'right']);

it('distingue las emisiones Word por imagen, alineación y tamaño y conserva las descargas anteriores', function () {
    $id = DB::table('document_versions')->sole()->id;
    $url = "/evidencias/versiones/$id";
    $plain = $this->get("$url/exportar/docx")->assertOk()->getContent();
    $pdf = $this->get("$url/exportar/pdf")->assertOk()->getContent();
    $previous = $plain;
    foreach ([
        ['alignment' => 'left', 'width' => 160, 'logo' => UploadedFile::fake()->image('a.png', 320, 160)],
        ['alignment' => 'center', 'width' => 160],
        ['alignment' => 'center', 'width' => 80],
        ['alignment' => 'center', 'width' => 80, 'logo' => UploadedFile::fake()->image('b.png', 480, 240)],
    ] as $revision => $data) {
        $this->post('/organizacion/grupo/logo', $data + ['revision' => $revision])->assertValid()->assertRedirect();
        $word = $this->get("$url/exportar/docx")->assertOk()->getContent();
        expect($word)->not->toBe($previous);
        $this->get("$url/exportar/docx")->assertContent($word);
        $previous = $word;
    }
    $this->get("$url/exportar/pdf")->assertContent($pdf);
    $this->delete('/organizacion/grupo/logo', ['revision' => 4])->assertValid()->assertRedirect();
    $this->get("$url/exportar/docx")->assertContent($plain);
    $this->get("$url?logo=1")->assertContent($this->base['markdown']);
    $this->assertDatabaseCount('document_issues', 6);
});

it('valida la selección del logo y mantiene la fuente si no hay presentación', function () {
    $id = DB::table('document_versions')->sole()->id;
    $this->get("/evidencias/versiones/$id?logo=1")->assertContent($this->base['markdown']);
    $this->getJson("/evidencias/versiones/$id?logo=otro")->assertUnprocessable()->assertJsonValidationErrors('logo');
});

it('no entrega una presentación reemplazada durante la exportación ni un logo alterado', function () {
    $id = DB::table('document_versions')->sole()->id;
    $url = "/evidencias/versiones/$id";
    $this->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->image('marca.png', 160, 80),
        'alignment' => 'center', 'width' => 160, 'revision' => 0,
    ])->assertValid()->assertRedirect();
    $changed = false;
    DB::listen(function (QueryExecuted $query) use (&$changed) {
        if (! $changed && str_contains($query->sql, 'from "document_issues"')) {
            $changed = true;
            DB::table('group_logos')->update(['alignment' => 'left', 'revision' => 2]);
        }
    });
    $this->get("$url/exportar/docx")->assertConflict();
    expect($changed)->toBeTrue();
    $this->assertDatabaseCount('document_issues', 0);
    $this->get("$url/exportar/docx")->assertOk();
    DB::table('group_logos')->update(['image' => 'dañado']);
    $this->get("$url/exportar/docx")->assertConflict();
    $this->get("$url?logo=1")->assertConflict();
    $this->get($url)->assertContent($this->base['markdown']);
    $this->get("$url/exportar/pdf")->assertOk();
});

it('distingue formato, publicación, vencimiento y acceso revocado', function () {
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id/exportar";
    $draft = $this->get("$url/docx")->assertOk()->getContent();
    publishIssuedVersion($v->id);
    $current = $this->actingAs($this->reader)->get("$url/docx")->assertOk()->getContent();
    expect($current)->not->toBe($draft);
    $this->get("$url/pdf?markdown=1")->assertOk();
    DB::table('document_readers')->where('document_id', $v->document_id)->update(['revoked_at' => now()]);
    $this->get("$url/docx")->assertForbidden();
    $this->get("$url/pdf?markdown=1")->assertForbidden();
    $this->travelTo('2026-09-01 10:00');
    expect($this->actingAs($this->officer)->get("$url/docx")->assertOk()->getContent())->not->toBe($current);
    expect(DB::table('document_issues')->orderBy('id')->pluck('label')->all())
        ->toBe(['Borrador', 'Vigente', 'Vigente', 'Publicada sin vigencia actual']);
});

it('no sustituye un ejemplar alterado y exige también la integridad del Markdown', function () {
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id/exportar";
    $this->get("$url/docx")->assertOk();
    $this->get("$url/pdf")->assertOk();
    DB::table('document_issues')->where('format', 'pdf')->update(['content' => Crypt::encryptString('Texto manipulado')]);
    $this->get("$url/pdf")->assertConflict()->assertDontSee('Texto manipulado');
    $this->get("$url/pdf?markdown=1")->assertConflict();
    $this->get("/evidencias/versiones/$v->id")->assertContent($this->base['markdown']);
    Storage::disk('private')->put($v->object_key, 'dañado');
    $this->get("$url/docx?markdown=1")->assertConflict();
    $this->assertDatabaseCount('document_issues', 2);
});

it('mantiene la respuesta de recurso ausente y rechaza una petición conjunta inválida', function () {
    $id = DB::table('document_versions')->sole()->id;
    $this->get('/evidencias/versiones/'.($id + 1).'/exportar/pdf?markdown=1')->assertNotFound();
    $this->getJson("/evidencias/versiones/$id/exportar/pdf?markdown=otro")->assertUnprocessable();
    $this->assertDatabaseCount('document_issues', 0);
});

it('revalida la autorización si se retira después de consultar la copia archivada', function () {
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id/exportar/pdf";
    publishIssuedVersion($v->id);
    $this->get($url)->assertOk();
    $revoked = false;
    DB::listen(function (QueryExecuted $query) use ($v, &$revoked) {
        if (! $revoked && str_starts_with($query->sql, 'select * from "document_issues"')) {
            $revoked = true;
            DB::table('document_readers')->where('document_id', $v->document_id)->update(['revoked_at' => now()]);
        }
    });
    $this->actingAs($this->reader)->get($url.'?markdown=1')->assertForbidden();
    expect($revoked)->toBeTrue();
    $this->assertDatabaseMissing('audit_events', ['event' => 'document.export.bundle']);
});

it('identifica el ejemplar entregado incluso si el sobre incluye el Markdown', function (string $format) {
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id/exportar/$format";
    $download = $this->get($url)->assertOk();
    $issue = DB::table('document_issues')->sole();
    $download->assertHeader('X-Document-Issue-Id', (string) $issue->id);
    $this->get($url.'?markdown=1')->assertOk()->assertHeader('X-Document-Issue-Id', (string) $issue->id);
    $this->get("/evidencias/versiones/$v->id/exportar/pdf?vista=1")->assertOk()->assertHeaderMissing('X-Document-Issue-Id');
    $this->assertDatabaseCount('document_issues', 1);
})->with(['pdf', 'docx']);

it('identifica los bytes de Markdown con logo y mantiene la huella de la fuente', function () {
    $v = DB::table('document_versions')->sole();
    $this->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->image('figura.png', 160, 80),
        'alignment' => 'center', 'width' => 160, 'revision' => 0,
    ])->assertValid();
    $url = "/evidencias/versiones/$v->id";
    $result = $this->get($url.'?logo=1')->assertOk();
    $expected = hash('sha256', $result->getContent());
    expect($expected)->not->toBe($v->sha256);
    $result->assertHeader('X-Document-SHA256', $expected);
    $this->get($url)->assertContent($this->base['markdown']);
    $this->actingAs($this->reader)->get($url.'?logo=1')->assertForbidden()->assertHeaderMissing('X-Document-SHA256');
    $this->assertDatabaseCount('document_issues', 0);
});

it('impide descargar un ejemplar alterado desde revisión y registra el fallo sin cambiar la referencia', function () {
    $v = DB::table('document_versions')->sole();
    $this->get("/evidencias/versiones/$v->id/exportar/pdf")->assertOk();
    $issue = DB::table('document_issues')->sole();
    DB::table('document_issues')->where('id', $issue->id)->update(['content' => Crypt::encryptString('Alterado')]);
    $this->get("/revision-documental/$v->id/emisiones/$issue->id")->assertConflict();
    $this->assertDatabaseHas('audit_events', ['event' => 'review.damaged', 'object_type' => 'document_issue', 'object_id' => $issue->id]);
    $this->assertDatabaseHas('document_issues', ['id' => $issue->id, 'sha256' => $issue->sha256]);
});
