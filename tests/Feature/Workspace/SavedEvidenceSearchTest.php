<?php

use App\Models\User;
use App\Workspace\Queries\EvidenceSearchQuery;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->entry = '/espacio/consultas-evidencias';
});

it('conserva la referencia completa cifrada y revalida en cada comparación aun después de la primera página', function () {
    $item = fn (int $i): array => ['name' => "Respaldo reservado $i", 'url' => "/evidencias?request_id=$i"];
    $before = $after = $visible = [];
    foreach (range(1, 106) as $i) {
        $visible[$i] = $item($i) + ['company_id' => 97];
        $before[$i] = $after[$i] = $item($i) + ['revision' => 1];
    }
    unset($before[101], $after[103], $after[104], $visible[104], $visible[105], $after[99]);
    $visible[99]['company_id'] = 98;
    $after[102]['revision'] = 2;
    $query = 'Término confidencial';
    $engine = Mockery::mock(EvidenceSearchQuery::class);
    $engine->shouldReceive('matches')->with($this->owner, $query, 97, false)->times(3)->andReturn($before, $after, $after);
    $engine->shouldReceive('references')->with($this->owner, Mockery::on(fn ($ids) => count($ids) === 106))
        ->twice()->andReturn($visible, []);
    app()->instance(EvidenceSearchQuery::class, $engine);

    $res = $this->postJson($this->entry, ['q' => $query, 'company' => 97, 'reference' => [900 => 3]])
        ->assertCreated()->assertJsonPath('q', $query)->assertJsonPath('company', 97)
        ->assertJsonMissingPath('reference')->assertDontSee('Respaldo reservado');
    $id = $res->json('id');
    $db = DB::table('saved_evidence_searches')->sole();
    expect($db->user_id)->toBe($this->owner->id);
    expect(json_decode(Crypt::decryptString($db->reference), true))->toBe(array_map(fn ($hit) => $hit['revision'], $before));
    expect(json_encode($db, JSON_UNESCAPED_UNICODE))->not->toContain($query, 'Respaldo reservado', 'request_id', '"106"');
    $this->getJson($this->entry)->assertOk()->assertJsonCount(1, 'searches')
        ->assertJsonPath('searches.0.q', $query)->assertJsonMissingPath('searches.0.reference')
        ->assertDontSee('Respaldo reservado');

    $path = "$this->entry/$id/revalidar";
    $changes = $this->postJson($path, ['q' => 'otra', 'company' => 1])->assertOk();
    $changes->assertExactJson([
        'added' => [$item(101)], 'changed' => [$item(102)], 'removed' => [$item(103)],
        'unchanged' => array_map($item, [...range(1, 98), 100, 106]),
    ]);
    expect($changes->headers->get('Cache-Control'))->toContain('no-store');
    $this->postJson($path)->assertOk()->assertExactJson(['added' => [], 'changed' => [], 'removed' => [], 'unchanged' => []]);
    expect(DB::table('saved_evidence_searches')->sole())->toEqual($db);
    $this->deleteJson("$this->entry/$id")->assertOk();
    $this->getJson($this->entry)->assertExactJson(['searches' => []]);
    $this->postJson($path)->assertNotFound();
    $events = DB::table('audit_events')->where('object_type', 'saved_evidence_search')->get();
    expect($events->pluck('event')->all())->toContain('evidence_search.saved', 'evidence_search.compared', 'evidence_search.deleted');
    foreach ([$events, DB::table('system_events')->get()] as $log) {
        expect(json_encode($log, JSON_UNESCAPED_UNICODE))->not->toContain($query, 'Respaldo reservado', 'request_id=106');
    }
});

it('acepta una referencia vacía y evita leer o eliminar consultas de otra cuenta', function () {
    $engine = Mockery::mock(EvidenceSearchQuery::class);
    $engine->shouldReceive('matches')->with($this->owner, 'Borrador', null, false)->once()->andReturn([]);
    app()->instance(EvidenceSearchQuery::class, $engine);
    $other = User::factory()->create();
    $id = $this->postJson($this->entry, ['user_id' => $other->id, 'q' => 'Borrador'])->assertCreated()->json('id');
    $this->actingAs($other)->getJson($this->entry)->assertExactJson(['searches' => []]);
    $this->postJson("$this->entry/$id/revalidar", ['user_id' => $this->owner->id])->assertNotFound();
    $this->deleteJson("$this->entry/$id")->assertNotFound();
    $this->actingAs($this->owner)->getJson($this->entry)->assertJsonPath('searches.0.id', $id);
});

it('valida los filtros antes de guardar una consulta privada', function () {
    $engine = Mockery::mock(EvidenceSearchQuery::class);
    $engine->shouldNotReceive('matches');
    app()->instance(EvidenceSearchQuery::class, $engine);
    $this->postJson($this->entry, ['q' => 'a', 'company' => -3])->assertUnprocessable()->assertInvalid(['q', 'company']);
    $this->postJson($this->entry, ['q' => str_repeat('a', 101)])->assertUnprocessable()->assertInvalid('q');
    $this->assertDatabaseCount('saved_evidence_searches', 0);
});

it('repite la consulta del anexo con la empresa original y oculta archivos al revocar el acceso real', function () {
    config(['semantic.enabled' => false]);
    $this->owner->assignRole('oficial');
    DB::table('positions')->insert(['name' => 'OSI']);
    $pages = Crypt::encryptString(json_encode([['page' => 4, 'method' => 'ocr', 'text' => 'Recuperación planificada']], JSON_THROW_ON_ERROR));
    foreach (['Unidad lavanda', 'Unidad esmeralda'] as $i => $name) {
        $company = DB::table('companies')->insertGetId(['name' => $name, 'country' => 'CL']);
        [$control, $version] = RiskEvidence::create($company, $this->owner, 'A.8.'.($i + 1));
        DB::table('control_editions')->where('control_id', $control)->update(['framework' => 'annex']);
        DB::table('evidence_texts')->insert([
            'version_id' => $version, 'source_sha256' => hash('sha256', 'x'), 'actor_id' => $this->owner->id,
            'attempt' => 1, 'revision' => 1, 'status' => 'ready', 'pages' => $pages,
        ]);
    }
    $id = $this->postJson($this->entry, ['q' => 'recuperacion', 'company' => $company])->assertCreated()->json('id');
    $path = "$this->entry/$id/revalidar";
    $this->postJson($path)->assertOk()->assertJsonCount(1, 'unchanged')
        ->assertJsonPath('unchanged.0.url', "/evidencias/versiones/$version/lectura-archivo?pagina=4")
        ->assertDontSee('planificada');
    DB::table('evidence_texts')->where('version_id', $version)->update(['revision' => 2]);
    $this->postJson($path)->assertOk()->assertJsonCount(1, 'changed')->assertJsonCount(0, 'unchanged');
    $this->owner->removeRole('oficial');
    $this->actingAs($this->owner->fresh())->postJson($path)
        ->assertOk()->assertExactJson(['added' => [], 'changed' => [], 'removed' => [], 'unchanged' => []]);
});
