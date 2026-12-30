<?php

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    $this->travelTo('2027-03-10 10:00:00');
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Sociedad de prueba', 'country' => 'CL']);
    $this->base = [
        'company_id' => $this->company, 'kind' => 'procedure', 'title' => 'Guía de revisión',
        'valid_from' => '2027-03-01', 'valid_until' => '2027-09-30',
    ];
    $this->actingAs($this->officer);
});

/** @param array<string, mixed> $fields */
function hashVersion(array $fields): stdClass
{
    test()->post('/evidencias/documentos', $fields + test()->base)->assertValid()->assertRedirect();

    return DB::table('document_versions')->orderByDesc('id')->firstOrFail();
}

function publishHashVersion(int $id): void
{
    foreach (['review', 'approve', 'publish'] as $action) {
        test()->post("/evidencias/versiones/$id/transicion", compact('action'))->assertValid()->assertRedirect();
    }
}

it('expone solo el detalle privado del archivo original aun sin vista previa', function () {
    $file = UploadedFile::fake()->image('registro.png', 20, 20);
    $v = hashVersion(['file' => $file]);
    $url = "/evidencias/versiones/$v->id";
    $bytes = $this->get($url)->assertDownload()->getContent();
    expect($bytes)->toBe($file->get());
    $this->getJson("$url/vista")->assertStatus(415);
    $response = $this->getJson("$url/huellas")->assertOk()->assertExactJson([
        'id' => $v->id, 'number' => 1, 'mime' => 'image/png', 'sha256' => hash('sha256', $bytes),
        'issues' => [], 'history' => [],
    ]);
    expect($response->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $this->get('/evidencias')->assertOk()->assertDontSee($v->sha256)->assertDontSee($v->object_key);
    $this->actingAs($this->reader)->getJson("$url/huellas?user_id={$this->officer->id}")->assertForbidden()->assertDontSee($v->sha256);
});

it('identifica el Markdown original del editor y conserva la misma huella al cambiar el encabezado', function () {
    $template = $this->getJson('/evidencias/plantillas')->assertOk()->collect('templates')->firstWhere('kind', 'procedure');
    $fields = [
        'template_revision_id' => $template['revision_id'],
        'editor_json' => json_encode(['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Contenido de prueba']]],
        ]], JSON_THROW_ON_ERROR),
    ];
    $v = hashVersion($fields);
    $source = $this->get("/evidencias/versiones/$v->id")->assertDownload()->getContent();
    $hash = hash('sha256', $source);
    $this->getJson("/evidencias/versiones/$v->id/huellas")->assertOk()->assertJsonPath('sha256', $hash);
    publishHashVersion($v->id);
    $next = hashVersion($fields + [
        'document_id' => $v->document_id, 'base_version_id' => $v->id,
        'page_sections' => json_encode(['header' => 'Encabezado nuevo'], JSON_THROW_ON_ERROR),
    ]);
    $this->get("/evidencias/versiones/$next->id")->assertContent($source);
    $this->getJson("/evidencias/versiones/$next->id/huellas")->assertOk()->assertExactJson([
        'id' => $next->id, 'number' => 2, 'mime' => 'text/markdown', 'sha256' => $hash, 'issues' => [],
        'history' => [['number' => 1, 'sha256' => $hash]],
    ]);
});

it('distingue las emisiones reales de la fuente y restringe al lector las de otros estados', function () {
    $v = hashVersion(['markdown' => "## Control\n\nRevisar el registro.\n", 'reader_ids' => [$this->reader->id]]);
    $url = "/evidencias/versiones/$v->id";
    $source = $this->get($url)->assertDownload()->getContent();
    $this->get("$url/exportar/pdf?vista=1")->assertOk();
    $this->getJson("$url/huellas")->assertOk()->assertJsonPath('sha256', hash('sha256', $source))->assertJsonPath('issues', []);
    $draft = $this->get("$url/exportar/docx")->assertDownload()->getContent();
    publishHashVersion($v->id);
    $this->travel(1)->minute();
    $current = $this->get("$url/exportar/docx")->assertDownload()->getContent();
    $this->get("$url/exportar/docx?markdown=1")->assertDownload();
    $issues = DB::table('document_issues')->orderByDesc('id')->get();
    $expected = $issues->map(fn ($row, $i) => [
        'id' => $row->id, 'format' => 'docx', 'sha256' => hash('sha256', $i === 0 ? $current : $draft),
        'issued_at' => CarbonImmutable::parse($row->issued_at)->toIso8601String(),
    ])->all();
    expect($expected)->toHaveCount(2);
    $this->getJson("$url/huellas")->assertOk()->assertJsonPath('issues', $expected);
    $this->get('/evidencias')->assertOk()->assertDontSee($v->sha256)->assertDontSee($expected[0]['sha256']);
    $this->actingAs($this->reader)->getJson("$url/huellas")->assertOk()->assertJsonPath('issues', [$expected[0]]);
    DB::table('document_issues')->where('id', $issues[0]->id)->update(['source_sha256' => hash('sha256', 'Otra fuente')]);
    DB::table('document_issues')->where('id', $issues[1]->id)->update(['sha256' => str_repeat('z', 64)]);
    $this->actingAs($this->officer)->getJson("$url/huellas")->assertOk()->assertJsonPath('issues', []);
});

it('autoriza cada publicación previa de la misma ficha y retira el acceso al vencer o revocarse', function () {
    $v = hashVersion(['markdown' => 'Publicada', 'reader_ids' => [$this->reader->id]]);
    publishHashVersion($v->id);
    $grant = DB::table('privilege_requests')->insertGetId([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'document',
        'action' => 'approve', 'company_id' => $v->company_id, 'resource_id' => $v->document_id, 'status' => 'granted',
        'starts_at' => now(), 'granted_at' => now(), 'reason' => 'Revisar el procedimiento de prueba',
    ]);
    $next = hashVersion(['markdown' => 'Revisión', 'document_id' => $v->document_id, 'base_version_id' => $v->id]);
    $url = "/evidencias/versiones/$next->id";
    $this->post("$url/transicion", ['action' => 'review'])->assertValid();
    $this->actingAs($this->reader)->getJson("$url/huellas")->assertOk()->assertJsonPath('history', [['number' => 1, 'sha256' => $v->sha256]]);
    DB::table('document_readers')->where('document_id', $v->document_id)->update(['revoked_at' => now()]);
    $this->getJson("$url/huellas")->assertOk()->assertJsonPath('history', [])->assertDontSee($v->sha256);
    DB::table('privilege_requests')->where('id', $grant)->update(['ends_at' => now()]);
    $this->getJson("$url/huellas")->assertForbidden()->assertDontSee($next->sha256);
});

it('vuelve a autorizar la fuente después de consultar los ejemplares', function () {
    $v = hashVersion(['markdown' => 'Publicada', 'reader_ids' => [$this->reader->id]]);
    publishHashVersion($v->id);
    $this->get("/evidencias/versiones/$v->id/exportar/pdf")->assertDownload();
    $hash = DB::table('document_issues')->sole()->sha256;
    DB::listen(function (QueryExecuted $query) use ($v) {
        if (str_contains($query->sql, 'from "document_issues"')) {
            DB::table('document_readers')->where('document_id', $v->document_id)->update(['revoked_at' => now()]);
        }
    });
    $this->actingAs($this->reader)->getJson("/evidencias/versiones/$v->id/huellas")
        ->assertForbidden()->assertDontSee($v->sha256)->assertDontSee($hash);
});

it('omite publicaciones dañadas, sin confirmar, inválidas, futuras o ajenas sin consultas por fila', function () {
    $v = hashVersion(['markdown' => 'Fuente']);
    DB::table('document_versions')->where('id', $v->id)->update(['number' => 30]);
    DB::table('privilege_requests')->insert([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'document',
        'action' => 'manage', 'company_id' => $v->company_id, 'resource_id' => $v->document_id, 'status' => 'granted',
        'starts_at' => now(), 'granted_at' => now(), 'reason' => 'Gestionar el procedimiento de prueba',
    ]);
    $this->actingAs($this->reader);
    $url = "/evidencias/versiones/$v->id/huellas";
    $queries = 0;
    DB::listen(function (QueryExecuted $query) use (&$queries) {
        if (str_starts_with($query->sql, 'select')) {
            $queries++;
        }
    });
    $this->getJson($url)->assertOk()->assertJsonPath('history', []);
    $baseline = $queries;
    $other = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL']);
    $prior = (array) $v;
    unset($prior['id']);
    foreach (range(1, 31) as $number) {
        if ($number === 30) {
            continue;
        }
        $overrides = match ($number) {
            1 => ['damaged_at' => now()], 2 => ['confirmed_at' => null], 3 => ['sha256' => 'inválido'],
            4 => ['company_id' => $other], 5 => ['status' => 'draft'], default => [],
        };
        DB::table('document_versions')->insert($overrides + [
            'number' => $number, 'object_key' => "archivo-$number", 'status' => 'obsolete',
            'published_at' => now(), 'sha256' => hash('sha256', (string) $number),
        ] + $prior);
    }
    $queries = 0;
    $this->getJson($url)->assertOk()->assertJsonPath('history', array_map(
        fn ($number) => ['number' => $number, 'sha256' => hash('sha256', (string) $number)], range(29, 6),
    ));
    expect($queries)->toBeLessThanOrEqual($baseline);
});

it('excluye evidencias y deniega fuentes dañadas, pendientes o con una referencia inválida', function () {
    $v = hashVersion(['markdown' => 'Prueba']);
    $url = "/evidencias/versiones/$v->id/huellas";
    $version = DB::table('document_versions')->where('id', $v->id);
    $version->update(['damaged_at' => now()]);
    $this->getJson($url)->assertForbidden()->assertDontSee($v->sha256);
    $version->update(['damaged_at' => null, 'confirmed_at' => null]);
    $this->getJson($url)->assertForbidden()->assertDontSee($v->sha256);
    $version->update(['confirmed_at' => now(), 'sha256' => str_repeat('G', 64)]);
    $this->getJson($url)->assertConflict()->assertJsonMissingPath('sha256');
    DB::table('positions')->insert(['name' => 'OSI']);
    [, $evidence] = RiskEvidence::create($this->company, $this->officer);
    $this->getJson("/evidencias/versiones/$evidence/huellas")->assertNotFound()->assertJsonMissingPath('sha256');
});
