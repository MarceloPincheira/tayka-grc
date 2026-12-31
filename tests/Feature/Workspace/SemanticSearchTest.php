<?php

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

const SEMANTIC_INTENT = 'Cómo retomar las operaciones tras una caída';

beforeEach(function () {
    config(['semantic.enabled' => true]);
    Http::preventStrayRequests();
    Storage::fake('private');
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->company = DB::table('companies')->insertGetId(['name' => 'Estación del este', 'country' => 'CL']);
});

it('ordena los hallazgos semánticos tras los directos y cita el pasaje correspondiente una sola vez', function () {
    $title = 'Procedimiento de contingencia';
    $this->post('/evidencias/documentos', [
        'title' => $title, 'kind' => 'procedure', 'company_id' => $this->company,
        'markdown' => str_repeat('Registro histórico sin relación. ', 70).'Restablecer el servicio interrumpido mediante las réplicas.',
        'valid_from' => today()->toDateString(),
    ])->assertValid()->assertRedirect();
    $id = DB::table('document_versions')->where('title', $title)->sole()->id;
    $asset = 'Infraestructura para la continuidad';
    foreach ([SEMANTIC_INTENT, $asset, 'Plano del estacionamiento'] as $name) {
        DB::table('assets')->insert(['company_id' => $this->company, 'name' => $name]);
    }
    Http::fake(['http://semantic:8081/score' => function (Request $request) use ($title, $asset) {
        expect($request['query'])->toBe(SEMANTIC_INTENT);

        return Http::response(['scores' => array_map(fn (string $text) => match (true) {
            str_contains($text, 'Restablecer el servicio') => 0.91,
            $text === $title => 0.74,
            $text === $asset => 0.82,
            $text === SEMANTIC_INTENT => 0.99,
            default => 0.12,
        }, $request['texts'])]);
    }]);
    /** @var list<array{name:string,snippet:list<array{text:string,match:bool}>}> $hits */
    $hits = $this->postJson('/buscar/sugerencias', ['q' => SEMANTIC_INTENT])->assertOk()
        ->assertJsonCount(3, 'results')->assertJsonMissingPath('results.0.semantic')
        ->assertJsonPath('results.1.semantic', true)->assertJsonPath('results.2.semantic', true)
        ->assertJsonPath('results.1.url', "/evidencias?view=documentos&version_id=$id")
        ->assertJsonPath('results.1.status', 'Borrador')->json('results');
    expect(array_column($hits, 'name'))->toBe([SEMANTIC_INTENT, $title, $asset]);
    $snippet = collect($hits[1]['snippet']);
    expect($snippet->implode('text', ''))->toContain('Restablecer el servicio')
        ->and($snippet->where('match', true))->toBeEmpty()
        ->and(mb_strlen($snippet->implode('text', '')))->toBeLessThan(300);
    $url = '/buscar?'.http_build_query(['q' => SEMANTIC_INTENT]);
    $all = $this->get($url)->inertiaProps('results');
    expect(array_column($all, 'name'))->toBe(array_column($hits, 'name'));
    $this->get($url.'&type=documents&company='.$this->company)
        ->assertInertia(fn (Page $page) => $page->where('pagination.total', 1)
            ->where('results.0.semantic', true)->where('results.0.name', $title));
    expect(DB::table('audit_events')->where('object_type', 'search')->pluck('changes')->toJson())
        ->not->toContain('Restablecer', 'retomar', 'contingencia');
});

it('mantiene la paginación y la empresa al puntuar por lotes más de cien registros', function () {
    DB::table('assets')->insert(array_map(fn ($n) => [
        'name' => "Servidor redundante $n", 'company_id' => $this->company,
    ], range(1, 260)));
    Http::fake(['http://semantic:8081/score' => function (Request $request) {
        expect(count($request['texts']))->toBeLessThanOrEqual(256);

        return Http::response(['scores' => array_map(fn ($text) => str_starts_with($text, 'Servidor') ? 0.86 : 0, $request['texts'])]);
    }]);
    $this->get('/buscar?'.http_build_query(['q' => SEMANTIC_INTENT, 'type' => 'assets', 'page' => 3]))
        ->assertInertia(fn (Page $page) => $page->where('pagination.total', 260)
            ->has('results', 60)->where('results.0.name', 'Servidor redundante 201')->where('results.0.semantic', true));
});

it('solo devuelve texto ante errores, redirecciones o puntuaciones incoherentes', function (string $failure) {
    foreach ([SEMANTIC_INTENT, 'Texto sin relación'] as $name) {
        DB::table('assets')->insert(['company_id' => $this->company, 'name' => $name]);
    }
    $sent = false;
    Http::fake(['http://semantic:8081/score' => function (Request $request) use ($failure, &$sent) {
        $sent = true;
        $n = count($request['texts']);

        return match ($failure) {
            'timeout' => throw new ConnectionException,
            'redirect' => Http::response([], 307, ['Location' => 'https://example.invalid']),
            'error' => Http::response([], 503),
            'size' => Http::response(['scores' => array_fill(0, $n + 1, 0.9)]),
            'type' => Http::response(['scores' => array_fill(0, $n, '0.9')]),
            'range' => Http::response(['scores' => array_fill(0, $n, 1.3)]),
            default => throw new InvalidArgumentException($failure),
        };
    }]);
    $this->postJson('/buscar/sugerencias', ['q' => SEMANTIC_INTENT])->assertOk()
        ->assertJsonCount(1, 'results')->assertJsonPath('results.0.name', SEMANTIC_INTENT);
    expect($sent)->toBeTrue();
})->with(['timeout', 'redirect', 'error', 'size', 'type', 'range']);

it('omite la inferencia para códigos, pulsaciones breves y cuando se desactiva', function () {
    DB::table('assets')->insert(['company_id' => $this->company, 'name' => 'Servidor duplicado']);
    Http::fake();
    foreach (['DOC-12', 'A.8.15', 'DRP', 'de', '***'] as $q) {
        $this->postJson('/buscar/sugerencias', compact('q'))->assertOk();
    }
    config(['semantic.enabled' => false]);
    $this->get('/buscar?'.http_build_query(['q' => SEMANTIC_INTENT]))->assertOk();
    Http::assertNothingSent();
});

it('prepara los pasajes localmente sin revelar el contenido en consola', function () {
    $this->post('/evidencias/documentos', [
        'title' => 'Manual interno', 'kind' => 'procedure', 'company_id' => $this->company,
        'markdown' => 'Secuencia de restauración.', 'valid_from' => today()->toDateString(),
    ])->assertValid()->assertRedirect();
    Http::fake(['http://semantic:8081/score' => fn (Request $request) => Http::response([
        'scores' => array_fill(0, count($request['texts']), 0.1),
    ])]);
    $this->artisan('tayka:preparar-busqueda-documental --semantica')
        ->doesntExpectOutputToContain('Manual interno')->doesntExpectOutputToContain('restauración')
        ->assertSuccessful();
    Http::assertSent(fn (Request $r) => in_array('Secuencia de restauración.', $r['texts'], true));
});
