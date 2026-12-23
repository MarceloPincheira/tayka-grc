<?php

use App\Compliance\Models\DocumentTemplateRevision;
use App\Compliance\Services\DocumentManifest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Symfony\Component\Process\Process;
use Tests\Support\DocumentArchive;

beforeEach(function () {
    $this->travelTo('2026-12-21 09:00:00');
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Sociedad del Norte', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Sociedad del Sur', 'country' => 'PE']);
    $this->preset = [
        'name' => 'Grupo de Prueba', 'revision' => 0, 'shared_sgsi' => true,
        'registration_company_id' => $this->company,
    ];
    $this->doc = [
        'title' => 'Guía de accesos', 'kind' => 'procedure', 'valid_from' => '2026-12-21',
        'markdown' => 'Contenido original del procedimiento.',
    ];
});

it('asigna la custodia sin pedir empresa y conserva la identidad de la versión para los lectores autorizados', function () {
    $this->put('/organizacion/grupo', $this->preset)->assertValid();
    $this->post('/evidencias/documentos', [
        'kind' => 'policy', 'reading_days' => 7, 'reader_ids' => [$this->reader->id],
    ] + $this->doc)->assertValid();
    $v = DB::table('document_versions')->sole();
    expect($v->company_id)->toBe($this->company)->and($v->sgsi_group_name)->toBe($this->preset['name'])
        ->and($v->organization_wide)->toBeFalse()->and($v->title)->toBe($this->doc['title']);
    $path = "/evidencias/versiones/$v->id";
    $this->post("$path/transicion", ['action' => 'review'])->assertValid();
    $this->actingAs($this->reader)->post("$path/transicion", ['action' => 'approve'])->assertForbidden();
    $this->get($path)->assertForbidden();
    $this->actingAs($this->officer)->post("$path/transicion", ['action' => 'approve'])->assertValid();
    $this->post("$path/transicion", ['action' => 'publish'])->assertValid();
    $this->put('/organizacion/grupo', ['name' => 'Nombre posterior', 'revision' => 1, 'shared_sgsi' => false])->assertValid();
    $this->get('/evidencias')->assertInertia(fn (Page $page) => $page->where('versions.0.sgsi_group_name', $v->sgsi_group_name));
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $page) => $page
        ->where('readings.0.sgsi_group_name', $v->sgsi_group_name)->has('versions', 0));
    $this->getJson("$path/vista")->assertOk()->assertJsonPath('sgsi_group_name', $v->sgsi_group_name);
    $this->get($path)->assertContent($this->doc['markdown']);
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    $this->getJson("$path/vista")->assertForbidden();
    $this->get("$path/exportar/pdf")->assertForbidden();
});

it('rechaza cambios de empresa, nombres de grupo inyectados y altas sin permiso', function () {
    $path = '/evidencias/documentos';
    $this->post($path, $this->doc)->assertInvalid('company_id');
    $this->put('/organizacion/grupo', $this->preset)->assertValid();
    $this->post($path, ['company_id' => $this->other] + $this->doc)->assertInvalid('company_id');
    $this->post($path, ['sgsi_group_name' => 'Identidad falsa'] + $this->doc)->assertInvalid('sgsi_group_name');
    $this->actingAs($this->reader)->post($path, $this->doc)->assertForbidden();
    $this->assertDatabaseCount('documents', 0);
    $this->assertDatabaseCount('document_versions', 0);
});

it('conserva la empresa de una ficha anterior y no reescribe el original ni las emisiones previas', function () {
    $path = '/evidencias/documentos';
    $base = ['company_id' => $this->other] + $this->doc;
    $this->post($path, $base)->assertValid();
    $first = DB::table('document_versions')->sole();
    $this->get("/evidencias/versiones/$first->id/exportar/docx")->assertOk();
    $issue = DB::table('document_issues')->sole();
    $manifest = new DocumentManifest;
    $snapshot = $manifest->snapshot();
    $this->put('/organizacion/grupo', $this->preset)->assertValid();
    expect($manifest->snapshot())->toBe($snapshot);
    $new = ['document_id' => $first->document_id, 'base_version_id' => $first->id] + $base;
    $this->post($path, ['company_id' => $this->company] + $new)->assertForbidden();
    $this->post($path, array_diff_key($new, ['company_id' => true]))->assertValid();
    $second = DB::table('document_versions')->where('number', 2)->sole();
    expect($second->company_id)->toBe($this->other)->and($second->sgsi_group_name)->toBe($this->preset['name']);
    $this->put('/organizacion/grupo', ['name' => 'Otro nombre', 'revision' => 1, 'shared_sgsi' => false])->assertValid();
    $this->post($path, ['base_version_id' => $second->id] + $new)->assertValid();
    $this->assertDatabaseHas('document_versions', ['number' => 3, 'company_id' => $this->other, 'sgsi_group_name' => null]);
    expect(DB::table('document_versions')->find($first->id))->toEqual($first)
        ->and(DB::table('document_versions')->find($second->id))->toEqual($second)
        ->and(DB::table('document_issues')->sole())->toEqual($issue);
    $snapshot = $manifest->snapshot();
    DB::table('document_versions')->where('id', $second->id)->update(['sgsi_group_name' => 'Grupo alterado']);
    expect($manifest->snapshot())->not->toBe($snapshot);
});

it('presenta al grupo de la versión en Word y PDF tras cambiar el nombre, incluso con un encabezado personalizado', function (string $mode) {
    $this->put('/organizacion/grupo', $this->preset)->assertValid();
    $input = ['company_id' => $this->company] + $this->doc;
    if ($mode !== 'simple') {
        $template = DocumentTemplateRevision::current()->where('kind', 'procedure')->firstOrFail();
        $input['template_revision_id'] = $template->id;
        $input['editor_json'] = json_encode(['type' => 'doc', 'content' => [[
            'type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $input['markdown']]],
        ]]], JSON_THROW_ON_ERROR);
        $input['page_sections'] = json_encode(['header' => $mode === 'grupo' ? '{{grupo.nombre}}' : 'Manual interno'], JSON_THROW_ON_ERROR);
        unset($input['markdown']);
    }
    $this->post('/evidencias/documentos', $input)->assertValid();
    $v = DB::table('document_versions')->sole();
    $path = "/evidencias/versiones/$v->id";
    $this->put('/organizacion/grupo', ['name' => 'Otra identidad', 'revision' => 1])->assertValid();
    $source = $this->get($path)->assertOk()->getContent();
    expect(hash('sha256', $source))->toBe($v->sha256)->and($source)->not->toContain($this->preset['name']);
    $pdf = $this->get("$path/exportar/pdf")->assertOk()->getContent();
    $text = (new Process(['pdftotext', '-', '-']))->setInput($pdf)->mustRun()->getOutput();
    $docx = DocumentArchive::entries($this->get("$path/exportar/docx")->assertOk()->getContent());
    $outputs = [$text, implode('', $docx)];
    if ($mode !== 'simple') {
        $outputs[] = $this->get("$path?plantilla=1")->assertOk()->getContent();
        expect($this->getJson("$path/vista")->assertOk()->json('fields')['grupo.nombre'])->toBe($this->preset['name']);
    }
    foreach ($outputs as $output) {
        expect($output)->toContain($this->preset['name']);
        expect($output)->not->toContain('Otra identidad');
    }
    $this->put('/organizacion/grupo', ['name' => 'Tercer nombre', 'revision' => 2])->assertValid();
    $this->get("$path/exportar/pdf")->assertContent($pdf);
    $this->assertDatabaseCount('document_issues', 2);
})->with(['simple', 'grupo', 'personalizado']);

it('identifica al grupo una vez en la vista continua y en la copia sin cambiar el diseño editable', function (string $header, string $paragraph, bool $addGroup) {
    $this->put('/organizacion/grupo', $this->preset)->assertValid();
    $template = DocumentTemplateRevision::current()->where('kind', 'procedure')->firstOrFail();
    $body = ['type' => 'doc', 'content' => [[
        'type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $paragraph]],
    ]]];
    $sections = ['header' => $header, 'footer' => 'Uso interno'];
    $this->post('/evidencias/documentos', [
        'title' => 'Instrucciones de prueba', 'kind' => 'procedure', 'valid_from' => '2026-12-21',
        'template_revision_id' => $template->id,
        'editor_json' => json_encode($body, JSON_THROW_ON_ERROR),
        'page_sections' => json_encode($sections, JSON_THROW_ON_ERROR),
    ])->assertValid();
    $original = DB::table('document_designs')->sole();
    $path = "/evidencias/versiones/$original->version_id";
    $this->put('/organizacion/grupo', ['name' => 'Nombre posterior', 'revision' => 1])->assertValid();
    $preview = $this->getJson("$path/vista")->assertOk();
    expect($preview->json('template.layout'))->toEqual($template->layout)
        ->and($preview->json('editor_json'))->toEqual($body)
        ->and($preview->json('page_sections'))->toEqual($sections)
        ->and($preview->json('fields')['grupo.nombre'])->toBe($this->preset['name']);
    if ($addGroup) {
        $before = $template->layout['before'] ?? '';
        $preview->assertJsonPath('display_before', '{{grupo.nombre}}'.($before === '' ? '' : "\n".$before));
    } else {
        $preview->assertJsonMissingPath('display_before');
    }
    $copy = $this->get("$path?plantilla=1")->assertOk()->getContent();
    expect(substr_count($copy, $this->preset['name']))->toBe(1)
        ->and(DB::table('document_designs')->sole())->toEqual($original);
})->with([
    'sin marcador' => ['Manual interno', 'Procedimiento de ejemplo', true],
    'marcador en encabezado' => ['{{grupo.nombre}}', 'Procedimiento de ejemplo', false],
    'nombre en encabezado' => ['Grupo de Prueba', 'Procedimiento de ejemplo', false],
    'marcador en cuerpo' => ['Manual interno', 'Procedimiento de {{grupo.nombre}}', false],
]);
