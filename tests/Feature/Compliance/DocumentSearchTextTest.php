<?php

use App\Compliance\Models\DocumentTranscription;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentExport;
use App\Compliance\Services\DocumentSearchText;
use App\Models\User;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->base = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Sociedad de prueba', 'country' => 'CL']),
        'title' => 'Guía sintética', 'kind' => 'procedure', 'valid_from' => '2025-01-01', 'valid_until' => '2099-01-01',
    ];
});

function searchableFile(string $format, string $markdown): object
{
    $data = ['markdown' => $markdown];
    if ($format !== 'md') {
        $bytes = DocumentExport::render((object) (test()->base + [
            'current' => false, 'status' => 'draft', 'document_id' => 1, 'number' => 1,
        ]), $markdown, $format);
        $data = ['file' => UploadedFile::fake()->createWithContent("guia.$format", $bytes)];
    }
    test()->post('/evidencias/documentos', $data + test()->base)->assertValid()->assertRedirect();

    return DocumentPolicy::versions()->orderByDesc('v.id')->firstOrFail();
}

it('extrae Markdown, PDF y Word verificables y reutiliza el texto cifrado sin publicar transcripciones', function (string $format) {
    $version = searchableFile($format, 'Preparar **simulacro** mensual.');
    $writes = [];
    Event::listen(KeyWritten::class, function (KeyWritten $event) use (&$writes) {
        $writes[$event->key] = $event->value;
    });
    $reader = app(DocumentSearchText::class);
    $found = iterator_to_array($reader->texts([$version]));
    expect($found[$version->id])->toContain('simulacro');
    expect($found[$version->id])->not->toContain('**')
        ->and($writes)->toHaveCount(1)
        ->and(array_values($writes)[0])->not->toContain('simulacro');
    $this->postJson('/buscar/sugerencias', ['q' => 'simulacro mensual'])
        ->assertOk()->assertJsonPath('results.0.label', 'Documento')
        ->assertJsonPath('results.0.url', "/evidencias?view=documentos&version_id=$version->id");
    $results = $this->get('/buscar?q=simulacro+mensual&type=documents')->assertOk();
    expect($results->inertiaProps('results.0.url'))->toBe("/evidencias?view=documentos&version_id=$version->id");
    Storage::disk('private')->delete($version->object_key);
    expect(iterator_to_array($reader->texts([$version])))->toBe($found);
    $version->sha256 = str_repeat('0', 64);
    expect(iterator_to_array($reader->texts([$version])))->toBe([$version->id => '']);
    $this->assertDatabaseCount('document_transcriptions', 0);
})->with(['md', 'pdf', 'docx']);

it('utiliza la corrección más reciente con la huella del original incluso con caché caliente', function () {
    $version = searchableFile('docx', 'Procedimiento original.');
    $reader = app(DocumentSearchText::class);
    $read = fn () => iterator_to_array($reader->texts([$version]))[$version->id];
    expect($read())->toContain('Procedimiento original');
    foreach ([1 => 'Primera corrección', 2 => 'Lectura definitiva', 3 => 'Huella ajena'] as $revision => $text) {
        DocumentTranscription::forceCreate([
            'version_id' => $version->id, 'revision' => $revision, 'markdown' => $text,
            'source_sha256' => $revision === 3 ? str_repeat('0', 64) : $version->sha256,
            'author_id' => $this->officer->id, 'created_at' => now(), 'notice' => '',
        ]);
    }
    $text = $read();
    expect($text)->toContain('Procedimiento original', 'Lectura definitiva');
    expect($text)->not->toContain('Primera corrección', 'Huella ajena');
});

it('aísla el original alterado, omite enlaces ocultos y descarta la caché corrupta', function () {
    $bad = searchableFile('md', 'Archivo ilegible');
    $this->base['title'] = 'Plan alternativo';
    $good = searchableFile('md', '[Copia verificada](https://example.test/fragmento-interno)');
    Storage::disk('private')->put($bad->object_key, 'Alterado');
    $reader = app(DocumentSearchText::class);
    $written = [];
    Event::listen(KeyWritten::class, function (KeyWritten $event) use (&$written) {
        $written[] = $event->key;
    });
    $result = iterator_to_array($reader->texts([$bad, $good]));
    expect($result)->toBe([$bad->id => '', $good->id => 'Copia verificada']);
    foreach ($written as $key) {
        Cache::put($key, 'Entrada inválida', 60);
    }
    expect(iterator_to_array($reader->texts([$good])))->toBe([$good->id => 'Copia verificada']);
});

it('admite una transcripción verificada aunque el conversor no pueda leer el PDF', function () {
    $this->post('/evidencias/documentos', $this->base + [
        'file' => UploadedFile::fake()->createWithContent('prueba.pdf', "%PDF-1.4\n%%EOF"),
    ])->assertValid()->assertRedirect();
    $version = DocumentPolicy::versions()->sole();
    $reader = app(DocumentSearchText::class);
    expect(iterator_to_array($reader->texts([$version])))->toBe([$version->id => '']);
    DocumentTranscription::forceCreate([
        'version_id' => $version->id, 'revision' => 1, 'markdown' => 'Respaldo alternativo',
        'source_sha256' => $version->sha256, 'author_id' => $this->officer->id, 'created_at' => now(), 'notice' => '',
    ]);
    expect(iterator_to_array($reader->texts([$version])))->toBe([$version->id => 'Respaldo alternativo']);
});

it('prepara el texto desde consola sin imprimir títulos ni pasajes', function () {
    $version = searchableFile('md', 'Información privada');
    $this->artisan('tayka:preparar-busqueda-documental')
        ->doesntExpectOutputToContain('Información privada')
        ->doesntExpectOutputToContain($version->title)->assertSuccessful();
    Storage::disk('private')->delete($version->object_key);
    expect(iterator_to_array(app(DocumentSearchText::class)->texts([$version])))
        ->toBe([$version->id => 'Información privada']);
});
