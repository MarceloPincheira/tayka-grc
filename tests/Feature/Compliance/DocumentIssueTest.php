<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
    $path = tempnam(sys_get_temp_dir(), 'issued-');
    try {
        file_put_contents($path, $bundle->getContent());
        $zip = new ZipArchive;
        expect($zip->open($path))->toBeTrue();
        expect($zip->numFiles)->toBe(2)->and($zip->getFromName("$prefix.md"))->toBe($this->base['markdown'])
            ->and($zip->getFromName("$prefix.$format"))->toBe($bytes);
        $zip->close();
    } finally {
        unlink($path);
    }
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
