<?php

use App\Models\User;
use App\Workspace\Queries\SearchQuery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad ámbar', 'country' => 'CL']);
});

function searchableDraft(string $title, string $text): object
{
    test()->post('/evidencias/documentos', [
        'title' => $title, 'markdown' => $text, 'kind' => 'procedure',
        'company_id' => test()->company, 'valid_from' => today()->toDateString(),
    ])->assertValid()->assertRedirect();

    return DB::table('document_versions')->where('title', $title)->sole();
}

it('encuentra la ficha, el plan y la sigla en sugerencias y resultados, sin depender de la frase literal', function () {
    $titles = ['Ficha operativa de continuidad', 'Plan de continuidad del servicio', 'Análisis del entorno'];
    searchableDraft($titles[0], 'Pasos de recuperación ante situaciones de emergencia o desastre.');
    searchableDraft($titles[1], 'Criterios para restablecer funciones críticas.');
    searchableDraft($titles[2], 'Proveedores de respaldo y DRP. Protocolo interno.');
    searchableDraft('Taller de redacción', 'Actividad ante una situación desastrosa.');
    searchableDraft('Soporte', 'Recuperación de una contraseña extraviada.');
    foreach (['recuperación ante desastres', 'recuperacion ante desas', 'DRP', 'BCP', 'disaster recovery', 'continuidad del negocio'] as $q) {
        /** @var list<array{label:string,name:string,status:string,snippet:list<array{text:string,match:bool}>}> $suggestions */
        $suggestions = $this->postJson('/buscar/sugerencias', ['q' => $q])->assertOk()->json('results');
        $full = $this->get('/buscar?'.http_build_query(['q' => $q]))->inertiaProps('results');
        expect(array_column($suggestions, 'name'))->toEqualCanonicalizing($titles)
            ->and(array_column($full, 'name'))->toBe(array_column($suggestions, 'name'));
        foreach ($suggestions as $record) {
            expect($record['label'])->toBe('Documento')
                ->and($record['status'])->toBe('Borrador')
                ->and(collect($record['snippet'])->where('match', true))->not->toBeEmpty();
        }
        if ($q === 'DRP') {
            expect($suggestions[0]['name'])->toBe($titles[2]);
        }
    }
    expect(DB::table('audit_events')->where('object_type', 'search')->pluck('changes')->toJson())
        ->not->toContain('desas', 'Proveedores', 'DRP', 'restablecer');
});

it('resalta con tildes y acota el fragmento aunque el término esté al final del texto', function () {
    $v = searchableDraft('Operaciones en talleres', str_repeat('Informe técnico ordinario. ', 100).'Chequeo de VÁLVULAS por turno nocturno.');
    /** @var array{url:string,snippet:list<array{text:string,match:bool}>}|null $hit */
    $hit = $this->postJson('/buscar/sugerencias', ['q' => 'nocturno valvulas'])->assertOk()->json('results.0');
    $this->assertNotNull($hit);
    $snippet = collect($hit['snippet']);
    expect($snippet->where('match', true)->pluck('text')->all())->toContain('VÁLVULAS', 'nocturno')
        ->and(mb_strlen($snippet->implode('text', '')))->toBeLessThan(245)
        ->and($hit['url'])->toBe("/evidencias?view=documentos&version_id=$v->id");
    $this->postJson('/buscar/sugerencias', ['q' => 'TALLERES valvulas'])->assertJsonPath('results.0.name', $v->title);
    $this->postJson('/buscar/sugerencias', ['q' => 'valvulas ausentes'])->assertJsonCount(0, 'results');
});

it('permite filtrar por documento y abrir una referencia de versión sin conceder historial por ella', function () {
    $v = searchableDraft('Cartografía de rutas', 'Mapa de acceso al taller.');
    $ref = "documents:$v->id:$v->company_id";
    $this->get("/buscar?q=DOC-$v->document_id&type=documents&company=$v->company_id")
        ->assertInertia(fn (Page $page) => $page->where('pagination.total', 1)
            ->where('results.0.ref', $ref)->where('results.0.name', $v->title)
            ->where('types.0.value', 'documents')->where('companies.0.id', $v->company_id));
    $reference = app(SearchQuery::class)->references($this->officer, [$ref])[$ref];
    expect($reference)->toHaveKeys(['label', 'name', 'url']);
    $this->assertArrayNotHasKey('snippet', $reference);
    $this->getJson("/espacio/historial/documents/$v->id/$v->company_id")->assertNotFound();
});

it('prioriza la frase directa, exige los términos adicionales y mantiene el filtro de otros tipos', function () {
    searchableDraft('Plan de continuidad', 'Control de la terminal marítima.');
    searchableDraft('Práctica de recuperación ante desastres', 'Ensayo en la terminal marítima.');
    searchableDraft('Otra sede', 'DRP del recinto deportivo.');
    DB::table('assets')->insert(['company_id' => $this->company, 'name' => 'Sala de ensayos en la terminal marítima']);
    $q = 'recuperación ante desastres marítima';
    $this->postJson('/buscar/sugerencias', compact('q'))->assertOk()
        ->assertJsonCount(2, 'results')->assertJsonPath('results.0.name', 'Práctica de recuperación ante desastres');
    $this->get('/buscar?q=maritima+sala&type=assets')->assertInertia(fn (Page $page) => $page->where('pagination.total', 1)->where('results.0.label', 'Activo'));
});
