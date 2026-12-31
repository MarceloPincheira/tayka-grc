<?php

use App\Models\User;
use App\Workspace\Queries\EvidenceSearchQuery;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\RiskEvidence;
use Tests\Support\SyntheticEvidence;

beforeEach(function () {
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Estación turquesa', 'country' => 'CL']);
    DB::table('positions')->insert(['name' => 'OSI']);
    RiskEvidence::create($this->company, $this->officer, 'A.8.13');
    DB::table('control_editions')->update(['framework' => 'annex']);
});

function searchableAttachment(?string $pdf = null): int
{
    $id = DB::table('evidence_requests')->sole()->id;
    test()->post("/evidencias/solicitudes/$id/presentar", [
        'file' => UploadedFile::fake()->createWithContent($pdf ? 'informe.pdf' : 'informe.txt', $pdf ?? 'Bóveda secundaria con recuperación nocturna'),
        'valid_until' => today()->addDays(10)->toDateString(),
    ])->assertRedirect()->assertValid();

    return (int) DB::table('document_versions')->max('id');
}

it('cita una página escaneada en un PDF mixto y permite cotejarla con el original privado', function () {
    $bytes = SyntheticEvidence::mixedPdf();
    $id = searchableAttachment($bytes);
    $base = "/evidencias/versiones/$id/lectura-archivo";
    $this->postJson('/buscar/sugerencias', ['q' => 'respaldo diario'])->assertOk()
        ->assertJsonPath('results.0.label', 'Evidencia')->assertJsonPath('results.0.url', $base.'?pagina=2')
        ->assertJsonPath('results.0.status', 'En revisión')->assertJsonPath('results.0.page', 2)
        ->assertJsonPath('results.0.control', 'A.8.13')->assertJsonPath('results.0.method', 'ocr')
        ->assertDontSee('object_key')->assertDontSee('Registro digital');
    $page = $this->get('/buscar?q=respaldo+diario&type=evidence_files')->assertOk();
    expect($page->inertiaProps('pagination.total'))->toBe(1)
        ->and($page->inertiaProps('results.0.url'))->toBe($base.'?pagina=2');
    $this->get($base.'?pagina=2')->assertOk()->assertInertia(fn ($p) => $p->component('Compliance/Evidence/ReadFile')
        ->where('page', 2)->where('method', 'ocr')->where('revision', 1));
    $this->get($base.'?pagina=3')->assertNotFound();
    $this->get($base.'/original')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertContent($bytes);
    $this->get('/buscar?q=registro+digital&type=evidence_files')->assertOk()
        ->assertInertia(fn ($p) => $p->where('results.0.page', 1));
});

it('elimina de inmediato citas, comparaciones y acceso directo sin permiso de archivo', function () {
    $id = searchableAttachment();
    $base = "/evidencias/versiones/$id/lectura-archivo";
    $query = app(EvidenceSearchQuery::class);
    expect($query->matches($this->officer, 'boveda', $this->company))->toHaveKey($id);
    $reader = User::factory()->create();
    $this->actingAs($reader);
    config(['semantic.enabled' => true]);
    Http::fake(['http://semantic:8081/score' => fn (Request $request) => Http::response([
        'scores' => array_fill(0, count($request['texts']), 0.9),
    ])]);
    $this->postJson('/buscar/sugerencias', ['q' => 'cómo restaurar datos', 'user_id' => $this->officer->id])
        ->assertOk()->assertJsonCount(0, 'results');
    Http::assertNotSent(fn (Request $request) => str_contains(implode(' ', $request['texts']), 'Bóveda'));
    expect($query->references($reader, [$id]))->toBeEmpty();
    $this->get('/buscar?q=boveda')->assertInertia(fn ($p) => $p->has('results', 0)->has('types', 0)->has('companies', 0));
    $this->get($base)->assertNotFound();
    $this->get($base.'/original')->assertNotFound();
    $this->actingAs($this->officer);
    DB::table('document_versions')->where('id', $id)->update(['damaged_at' => now()]);
    expect($query->references($this->officer, [$id]))->toBeEmpty();
    $this->postJson('/buscar/sugerencias', ['q' => 'boveda'])->assertJsonCount(0, 'results');
});

it('permite semántica, revisar y reprocesar sin modificar la decisión de cumplimiento', function () {
    $id = searchableAttachment();
    $base = "/evidencias/versiones/$id/lectura-archivo";
    config(['semantic.enabled' => true]);
    Http::fake(['http://semantic:8081/score' => fn (Request $request) => Http::response([
        'scores' => array_map(fn ($text) => str_contains($text, 'Bóveda') ? 0.9 : 0, $request['texts']),
    ])]);
    $this->postJson('/buscar/sugerencias', ['q' => 'dónde restaurar datos'])->assertOk()
        ->assertJsonPath('results.0.semantic', true)->assertJsonPath('results.0.page', 1);
    $this->post($base.'/revisar', ['revision' => 1])->assertRedirect()->assertValid();
    $this->get($base)->assertInertia(fn ($p) => $p->where('reviewed', true));
    $this->post($base.'/reprocesar')->assertRedirect()->assertValid();
    $this->get($base)->assertInertia(fn ($p) => $p->where('revision', 2)->where('reviewed', false));
    expect(DB::table('document_versions')->where('id', $id)->value('status'))->toBe('review');
});

it('no atribuye al contenido de la evidencia el título heredado de la solicitud', function () {
    DB::table('documents')->update(['title' => 'Solicitud cetáceo']);
    $id = searchableAttachment();
    expect(app(EvidenceSearchQuery::class)->matches($this->officer, 'cetáceo'))->toBeEmpty();
    expect(app(EvidenceSearchQuery::class)->matches($this->officer, 'nocturna'))->toHaveKey($id);
});

it('oculta la existencia de archivos ajenos también al intentar revisar o reprocesar', function (string $action) {
    $id = searchableAttachment();
    $this->actingAs(User::factory()->create());
    foreach ([$id, $id + 100] as $version) {
        $this->postJson("/evidencias/versiones/$version/lectura-archivo/$action", ['revision' => 1])->assertNotFound();
    }
})->with(['revisar', 'reprocesar']);

it('impide que una caída de inferencia parezca una pérdida de coincidencias y mantiene la búsqueda textual', function () {
    searchableAttachment();
    config(['semantic.enabled' => true]);
    Http::fake(['http://semantic:8081/score' => Http::sequence()
        ->push(['scores' => [0.9]])->whenEmpty(Http::response(null, 503))]);
    $base = '/espacio/consultas-evidencias';
    $criteria = ['q' => 'restaurar datos'];
    $saved = $this->postJson($base, $criteria)->assertCreated()->json('id');
    $this->postJson("$base/$saved/revalidar")->assertStatus(503)->assertJsonMissingPath('removed');
    $this->postJson($base, $criteria)->assertStatus(503);
    $this->assertDatabaseCount('saved_evidence_searches', 1);
    $this->postJson('/buscar/sugerencias', ['q' => 'recuperación nocturna'])
        ->assertOk()->assertJsonPath('results.0.label', 'Evidencia');
    config(['semantic.enabled' => false]);
    $this->postJson("$base/$saved/revalidar")->assertStatus(503);
});

it('recupera textos por lotes acotados y valida referencias sin volver a leer las páginas', function () {
    config(['semantic.enabled' => false]);
    $ids = [];
    foreach (range(1, 35) as $index) {
        [$control, $id] = RiskEvidence::create($this->company, $this->officer, "PR-LOTE-$index", "Servicio $index");
        DB::table('control_editions')->where('control_id', $control)->update(['framework' => 'annex']);
        DB::table('evidence_texts')->insert([
            'version_id' => $id, 'source_sha256' => hash('sha256', 'x'), 'actor_id' => $this->officer->id,
            'attempt' => 1, 'revision' => 1, 'status' => 'ready',
            'pages' => Crypt::encryptString(json_encode([['page' => 2, 'method' => 'text', 'text' => "Respaldo sintético $index"]], JSON_THROW_ON_ERROR)),
        ]);
        $ids[] = $id;
    }
    $search = app(EvidenceSearchQuery::class);
    $pageQueries = fn () => collect(DB::getQueryLog())->filter(fn ($item) => preg_match('/select (?:\*|[^;]*"pages"[^;]*) from "evidence_texts"/i', $item['query']));
    DB::enableQueryLog();
    try {
        $hits = $search->matches($this->officer, 'sintético');
        expect($hits)->toHaveCount(35)->and(array_unique(array_column($hits, 'page')))->toBe([2]);
        expect($pageQueries()->count())->toBeGreaterThan(1)->toBeLessThan(6);
        foreach ($pageQueries() as $query) {
            expect($query['query'])->not->toContain(implode(', ', $ids));
        }
        DB::flushQueryLog();
        expect($search->references($this->officer, $ids))->toHaveCount(35);
        expect($pageQueries())->toBeEmpty();
    } finally {
        DB::disableQueryLog();
    }
});
