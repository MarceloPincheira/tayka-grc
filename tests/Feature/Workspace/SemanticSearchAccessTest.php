<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

const SEMANTIC_ACCESS_QUERY = ['q' => 'Cómo volver a trabajar tras un apagón'];

final class SemanticAccessProbe
{
    /** @var list<string> */
    public array $texts = [];

    public ?Closure $during = null;
}

beforeEach(function () {
    $this->travelTo('2026-06-10 10:00:00');
    Storage::fake('private');
    config(['semantic.enabled' => true]);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad austral', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Unidad boreal', 'country' => 'CL']);
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $engine = new SemanticAccessProbe;
    app()->instance(SemanticAccessProbe::class, $engine);
    Http::preventStrayRequests();
    Http::fake(['http://semantic:8081/score' => function (Request $request) use ($engine) {
        $texts = $request['texts'];
        array_push($engine->texts, ...$texts);
        if ($engine->during) {
            ($engine->during)();
            $engine->during = null;
        }

        return Http::response(['scores' => array_map(
            fn (string $text) => preg_match('/generador|cobalto|rubidio|diamante/i', $text) ? 0.85 : 0.01,
            $texts,
        )]);
    }]);
});

/** @param array<string, mixed> $fields */
function semanticAccessVersion(array $fields = []): object
{
    test()->actingAs(test()->officer)->post('/evidencias/documentos', $fields + [
        'company_id' => test()->company, 'kind' => 'procedure', 'title' => 'Manual de operaciones',
        'valid_from' => today()->toDateString(), 'markdown' => 'Arranque del generador de emergencia.',
    ])->assertRedirect()->assertValid();

    return DB::table('document_versions')->orderByDesc('id')->firstOrFail();
}

it('limita el motor y las dos vistas a la publicación del lector y revalida al revocar la lectura', function () {
    $public = semanticAccessVersion(['reader_ids' => [$this->reader->id]]);
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$public->id/transicion", compact('action'))->assertRedirect()->assertValid();
    }
    semanticAccessVersion([
        'document_id' => $public->document_id, 'base_version_id' => $public->id,
        'markdown' => 'Circuito de cobalto reservado.',
    ]);
    semanticAccessVersion(['company_id' => $this->other, 'title' => 'Manual de rubidio', 'markdown' => 'Protocolo de diamante.']);
    $url = "/evidencias?view=lecturas&reading_id=$public->id";
    $search = '/buscar?'.http_build_query(SEMANTIC_ACCESS_QUERY);
    $this->actingAs($this->reader)->postJson('/buscar/sugerencias', SEMANTIC_ACCESS_QUERY)->assertOk()
        ->assertJsonCount(1, 'results')->assertJsonPath('results.0.semantic', true)->assertJsonPath('results.0.url', $url)
        ->assertDontSee('cobalto')->assertDontSee('rubidio')->assertDontSee('diamante');
    $this->get($search)->assertInertia(fn (Page $p) => $p
        ->where('pagination.total', 1)->has('companies', 1)->where('companies.0.id', $this->company)
        ->where('results.0.semantic', true)->where('results.0.url', $url))
        ->assertDontSee('cobalto')->assertDontSee('rubidio')->assertDontSee('diamante');
    expect(implode(' ', app(SemanticAccessProbe::class)->texts))->toContain('generador');
    expect(implode(' ', app(SemanticAccessProbe::class)->texts))->not->toContain('cobalto', 'rubidio', 'diamante');

    $this->actingAs($this->officer)->post("/evidencias/documentos/$public->document_id/acceso", [
        'user_id' => $this->reader->id, 'enabled' => '0',
    ])->assertRedirect()->assertValid();
    app(SemanticAccessProbe::class)->texts = [];
    $this->actingAs($this->reader)->postJson('/buscar/sugerencias', SEMANTIC_ACCESS_QUERY + ['user_id' => $this->officer->id])
        ->assertExactJson(['results' => []]);
    $this->get($search)->assertInertia(fn (Page $p) => $p->has('results', 0)
        ->has('companies', 0)->has('types', 0)->where('pagination.total', 0))->assertDontSee('Manual de operaciones');
    expect(implode(' ', app(SemanticAccessProbe::class)->texts))->not->toContain('Manual de operaciones', 'generador', 'cobalto', 'rubidio', 'diamante');
});

it('omite del motor los activos ajenos y retira las coincidencias al vencer el permiso de empresa', function () {
    rbacGrant($this->reader, 'assets.view', $this->company);
    DB::table('assets')->insert([
        ['company_id' => $this->company, 'name' => 'Reserva de cobalto'],
        ['company_id' => $this->other, 'name' => 'Reserva de rubidio'],
    ]);
    $search = '/buscar?'.http_build_query(SEMANTIC_ACCESS_QUERY);
    $this->actingAs($this->reader)->postJson('/buscar/sugerencias', SEMANTIC_ACCESS_QUERY)->assertOk()
        ->assertJsonCount(1, 'results')->assertJsonPath('results.0.semantic', true)->assertJsonPath('results.0.name', 'Reserva de cobalto');
    $this->get($search)->assertInertia(fn (Page $p) => $p->where('pagination.total', 1)
        ->where('results.0.semantic', true)->where('results.0.name', 'Reserva de cobalto')
        ->has('companies', 1)->where('companies.0.id', $this->company))->assertDontSee('rubidio');
    expect(implode(' ', app(SemanticAccessProbe::class)->texts))->toContain('cobalto');
    expect(implode(' ', app(SemanticAccessProbe::class)->texts))->not->toContain('rubidio');
    $this->travel(2)->days();
    app(SemanticAccessProbe::class)->texts = [];
    $this->postJson('/buscar/sugerencias', SEMANTIC_ACCESS_QUERY)->assertExactJson(['results' => []]);
    $this->get($search)->assertInertia(fn (Page $p) => $p->has('results', 0)->where('pagination.total', 0)->has('companies', 0)->has('types', 0));
    expect(implode(' ', app(SemanticAccessProbe::class)->texts))->not->toContain('cobalto', 'rubidio');
});

it('descarta un activo si pierde el permiso durante el cálculo de similitud', function (bool $suggestions) {
    rbacGrant($this->reader, 'assets.view', $this->company);
    DB::table('assets')->insert(['company_id' => $this->company, 'name' => 'Reserva de cobalto']);
    app(SemanticAccessProbe::class)->during = fn () => $this->travel(2)->days();
    $this->actingAs($this->reader);
    if ($suggestions) {
        $this->postJson('/buscar/sugerencias', SEMANTIC_ACCESS_QUERY)->assertExactJson(['results' => []]);
    } else {
        $this->get('/buscar?'.http_build_query(SEMANTIC_ACCESS_QUERY))->assertInertia(fn (Page $p) => $p
            ->has('results', 0)->has('companies', 0)->has('types', 0)->where('pagination.total', 0))->assertDontSee('cobalto');
    }
    expect(implode(' ', app(SemanticAccessProbe::class)->texts))->toContain('cobalto');
})->with([true, false]);
