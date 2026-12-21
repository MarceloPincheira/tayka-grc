<?php

use App\Compliance\Services\VersionVault;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->templates = '/evidencias/plantillas';
    $this->layout = [
        'paper' => 'A4', 'orientation' => 'portrait', 'margins' => ['top' => 20, 'bottom' => 20, 'left' => 20, 'right' => 20],
        'fontFamily' => 'Arial', 'fontSize' => 11, 'color' => '#007668',
        'header' => '{{grupo.nombre}}', 'footer' => '{{pagina.actual}} de {{pagina.total}}',
        'before' => 'Texto fijo aprobado', 'after' => '{{documento.aprobador}}', 'logoPosition' => 'header', 'logoAlign' => 'right', 'logoWidth' => 100,
    ];
    $this->body = ['type' => 'doc', 'content' => [
        ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Contenido de trabajo']]],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Instrumento interno', 'marks' => [['type' => 'bold']]]]],
    ]];
    $this->preset = ['name' => 'Modelo controlado', 'kind' => 'procedure', 'layout' => $this->layout, 'body' => $this->body];
    $this->doc = [
        'title' => 'Guía de adopción', 'kind' => 'procedure', 'valid_from' => '2026-01-01', 'valid_until' => '2099-12-31',
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Empresa de ensayo', 'country' => 'CL']),
        'editor_json' => json_encode($this->body),
    ];
});

it('ofrece cinco modelos iniciales, los valida y previsualiza sin persistir documentos', function () {
    $response = $this->getJson($this->templates)->assertOk()->assertJsonCount(5, 'templates')
        ->assertJsonStructure(['group_name', 'logo_url', 'templates' => [['id', 'revision_id', 'revision', 'name', 'kind', 'layout', 'body', 'author', 'created_at']]]);
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $models = $response->json('templates');
    expect(array_column($models, 'name'))->toEqualCanonicalizing(['Política', 'Procedimiento', 'Instrucción técnica', 'Manual', 'Acta de comité']);
    foreach ($models as $model) {
        expect($model['layout']['footer'])->toBe('Página {{pagina.actual}} de {{pagina.total}}');
        $data = array_intersect_key($model, $this->preset);
        $this->postJson("$this->templates/vista", $data)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertSee('%PDF-', false);
    }
    $this->assertDatabaseCount('document_template_revisions', 5);
    $this->assertDatabaseCount('documents', 0);
});

it('propone paginación neutra sin sobrescribir revisiones históricas ni pies personalizados', function () {
    $old = 'Uso interno · Página {{pagina.actual}} de {{pagina.total}}';
    $models = $this->getJson($this->templates)->collect('templates');
    foreach ($models as $model) {
        $layout = ['footer' => $old] + $model['layout'];
        DB::table('document_template_revisions')->where('id', $model['revision_id'])
            ->update(['layout' => Crypt::encryptString(json_encode($layout, JSON_THROW_ON_ERROR))]);
    }
    $previous = $models->firstWhere('name', 'Acta de comité');
    $this->post('/evidencias/documentos', $this->doc + ['template_revision_id' => $previous['revision_id']])->assertValid();
    $doc = DB::table('document_versions')->sole();
    $edited = $models->firstWhere('name', 'Manual');
    $this->postJson($this->templates, [
        'id' => $edited['id'], 'base_revision_id' => $edited['revision_id'], 'name' => $edited['name'],
        'layout' => ['footer' => 'Pie del grupo'] + $this->layout,
    ] + $this->preset)->assertCreated();
    $migration = require database_path('migrations/2026_12_22_110001_use_neutral_template_footers.php');
    $migration->up();
    $migration->up();

    $active = $this->getJson($this->templates)->assertJsonCount(5, 'templates')->collect('templates');
    expect($active->firstWhere('name', 'Manual')['layout']['footer'])->toBe('Pie del grupo')
        ->and($active->firstWhere('name', 'Acta de comité')['layout']['footer'])->toBe('Página {{pagina.actual}} de {{pagina.total}}')
        ->and($active->pluck('revision')->all())->toBe([2, 2, 2, 2, 2]);
    $this->getJson("/evidencias/versiones/$doc->id/vista")->assertJsonPath('template.layout.footer', $old)
        ->assertJsonPath('template.revision_id', $previous['revision_id']);
});

it('retira solo los modelos originales y conserva la edición y exportación de sus documentos', function () {
    $revisions = DB::table('document_template_revisions');
    $stock = (array) (clone $revisions)->where('name', 'Procedimiento')->sole();
    unset($stock['id']);
    (clone $revisions)->where('template_id', '>=', 5)->delete();
    DB::table('document_templates')->where('id', '>=', 5)->delete();

    $legacy = [
        5 => 'Registro', 6 => 'Acta de comité', 7 => 'Informe de auditoría', 8 => 'Informe de riesgos',
        9 => 'Declaración de aplicabilidad', 10 => 'Plan de tratamiento', 11 => 'Registro',
    ];
    foreach ($legacy as $id => $name) {
        DB::table('document_templates')->insert(['id' => $id]);
        $ids[$id] = (clone $revisions)->insertGetId([
            'template_id' => $id, 'name' => $name, 'kind' => in_array($id, [5, 9, 11]) ? 'annex' : 'procedure',
            'author_id' => $id === 11 ? $this->officer->id : null,
        ] + $stock);
    }
    $this->postJson($this->templates, ['id' => 10, 'base_revision_id' => $ids[10]] + $this->preset)->assertCreated();
    $data = $this->doc + ['template_revision_id' => $ids[8]];
    $this->post('/evidencias/documentos', $data)->assertValid()->assertRedirect();
    $version = DB::table('document_versions')->sole();

    $migration = require database_path('migrations/2026_12_22_090001_retire_unused_document_templates.php');
    $migration->down();
    $migration->up();

    $gallery = $this->getJson($this->templates)->assertOk()->json('templates');
    expect(array_column($gallery, 'id'))->toBe([1, 2, 3, 4, 6, 10, 11]);
    foreach ([5, 7, 9] as $id) {
        $this->assertDatabaseMissing('document_templates', ['id' => $id]);
        $this->assertDatabaseMissing('document_template_revisions', ['template_id' => $id]);
    }
    $this->getJson("$this->templates/10")->assertJsonCount(2, 'revisions');
    $this->getJson("$this->templates/8")->assertNotFound();
    $this->postJson('/evidencias/documentos', ['title' => 'Otro informe'] + $data)->assertJsonValidationErrors('template_revision_id');
    $url = "/evidencias/versiones/$version->id";
    $this->getJson("$url/vista")->assertOk()->assertJsonPath('template.name', 'Informe de riesgos');
    $this->get("$url?plantilla=1")->assertOk()->assertSee('Instrumento interno');
    $this->post('/evidencias/documentos', $data + ['document_id' => $version->document_id, 'base_version_id' => $version->id])->assertValid();
    $this->assertDatabaseCount('document_versions', 2);
});

it('conserva versiones, rechaza revisiones obsoletas y duplica de forma independiente', function () {
    $first = $this->postJson($this->templates, $this->preset)->assertCreated()->assertJsonPath('template.revision', 1)
        ->assertJsonPath('template.author', $this->officer->name)->json('template');
    $changes = ['id' => $first['id'], 'base_revision_id' => $first['revision_id'], 'name' => 'Modelo nuevo'] + $this->preset;
    $this->postJson($this->templates, $changes)->assertCreated()->assertJsonPath('template.revision', 2);
    $this->postJson($this->templates, $changes)->assertUnprocessable()->assertJsonValidationErrors('base_revision_id');
    $this->getJson($this->templates.'/'.$first['id'])->assertOk()->assertJsonCount(2, 'revisions')
        ->assertJsonPath('revisions.0.name', 'Modelo nuevo')->assertJsonPath('revisions.1.name', 'Modelo controlado');
    $this->getJson($this->templates)->assertJsonCount(6, 'templates')->assertJsonMissing(['name' => 'Modelo controlado']);
    $copy = $this->postJson($this->templates, ['name' => 'Duplicado'] + $this->preset)->assertCreated()->json('template');
    expect($copy['id'])->not->toBe($first['id'])->and($copy['revision'])->toBe(1);
    expect(DB::table('document_template_revisions')->get()->toJson())->not->toContain('Instrumento interno', 'Texto fijo aprobado');
    expect(DB::table('audit_events')->get()->toJson())->not->toContain('Instrumento interno', 'Texto fijo aprobado');
    $this->assertDatabaseHas('audit_events', ['event' => 'document.template.created', 'user_id' => $this->officer->id]);
    $this->assertDatabaseHas('audit_events', ['event' => 'document.template.updated', 'user_id' => $this->officer->id]);
});

it('limita la gestión al oficial habilitado y el uso a gestores según el tipo', function () {
    $this->actingAs($this->reader)->getJson($this->templates)->assertForbidden();
    $this->postJson($this->templates, $this->preset)->assertForbidden();
    DB::table('privilege_requests')->insert([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'document',
        'action' => 'manage', 'status' => 'granted', 'starts_at' => now()->subDay(), 'granted_at' => now(), 'reason' => 'Gestionar procedimientos',
    ]);
    $models = $this->getJson($this->templates)->assertOk()->assertJsonPath('logo_url', null)->json('templates');
    expect(array_unique(array_column($models, 'kind')))->toBe(['procedure']);
    $this->getJson($this->templates.'/'.$models[0]['id'])->assertForbidden();
    $this->postJson($this->templates, $this->preset)->assertForbidden();
    $this->postJson("$this->templates/vista", $this->preset)->assertForbidden();
    $this->post('/evidencias/documentos', $this->doc + ['template_revision_id' => $models[0]['revision_id']])->assertValid()->assertRedirect();
    $this->actingAs(User::factory()->create(['active' => false])->assignRole('oficial'))->get($this->templates)->assertRedirect('/login');
});

it('vincula una revisión al contenido cifrado y deriva una única fuente Markdown sin exponerla en la página', function () {
    $first = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->doc + ['template_revision_id' => $first['revision_id']])->assertValid()->assertRedirect();
    $version = DB::table('document_versions')->sole();
    $this->postJson($this->templates, ['id' => $first['id'], 'base_revision_id' => $first['revision_id'], 'name' => 'Cambio'] + $this->preset)->assertCreated();
    $url = "/evidencias/versiones/$version->id";
    $source = $this->get($url)->assertOk()->getContent();
    expect($source)->toContain('## Contenido de trabajo', '**Instrumento interno**');
    $this->getJson("$url/vista")->assertOk()->assertJsonPath('content', $source)->assertJsonPath('editor_json', $this->body)
        ->assertJsonPath('template.name', $first['name'])->assertJsonPath('template.layout.before', $this->layout['before']);
    $this->get('/evidencias?view=documentos')->assertOk()->assertDontSee('Instrumento interno')->assertDontSee('Texto fijo aprobado');
    expect(DB::table('document_designs')->get()->toJson())->not->toContain('Instrumento interno');
    $this->actingAs($this->reader)->getJson("$url/vista")->assertForbidden()->assertDontSee('Instrumento interno');
    $this->actingAs($this->officer);
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("$url/transicion", compact('action'))->assertValid()->assertRedirect();
    }
    DB::table('document_readers')->insert(['document_id' => $version->document_id, 'user_id' => $this->reader->id, 'granted_at' => now()]);
    $this->actingAs($this->reader)->getJson("$url/vista")->assertOk()->assertJsonPath('template.revision', 1);
    DB::table('document_readers')->update(['revoked_at' => now()]);
    $this->getJson("$url/vista")->assertForbidden();
});

it('rechaza mezclas de fuentes, cambios de zonas bloqueadas y árboles con recursos inseguros', function () {
    $models = $this->getJson($this->templates)->assertOk()->collect('templates');
    $data = $this->doc + ['template_revision_id' => $models->firstWhere('kind', 'procedure')['revision_id']];
    foreach ([
        ['markdown' => 'Otro contenido'], ['layout' => $this->layout], ['template' => $this->preset],
        ['author_id' => $this->reader->id],
        ['file' => UploadedFile::fake()->createWithContent('texto.txt', 'Texto')], ['editor_json' => '{}'],
        ['template_revision_id' => $models->firstWhere('kind', 'policy')['revision_id']],
    ] as $invalid) {
        $this->postJson('/evidencias/documentos', $invalid + $data)->assertUnprocessable();
    }
    foreach ([
        ['type' => 'script'], ['type' => 'image', 'attrs' => ['src' => 'https://example.invalid/privada.png', 'width' => 60, 'align' => 'left']],
        ['type' => 'image', 'attrs' => ['src' => 'data:image/png;base64,MTIz', 'width' => 60, 'align' => 'left']],
        ['type' => 'image', 'attrs' => ['src' => 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('ancha.png', 2049, 1)->get()), 'width' => 60, 'align' => 'left']],
        ['type' => 'table', 'content' => []], ['type' => 'heading', 'attrs' => ['level' => 9]],
        ['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [['type' => 'tableCell', 'attrs' => ['rowspan' => 2], 'content' => [['type' => 'paragraph']]]]]]],
        ['type' => 'paragraph', 'attrs' => ['style' => 'display:none']], ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Privado', 'marks' => [['type' => 'link']]]]],
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Página {{pagina.actual}} de {{pagina.total}}']]],
    ] as $bad) {
        $invalid = ['type' => 'doc', 'content' => [$bad]];
        $this->postJson('/evidencias/documentos', ['editor_json' => json_encode($invalid)] + $data)->assertUnprocessable();
        $this->postJson($this->templates, ['body' => $invalid] + $this->preset)->assertUnprocessable();
    }
    foreach ([['header' => '{{actor}}'], ['after' => '{{pagina.actual}}'], ['logoWidth' => 321], ['paper' => 'B4'], ['color' => 'red'], ['fontSize' => 40], ['margins' => ['top' => 3]]] as $invalid) {
        $this->postJson($this->templates, ['layout' => $invalid + $this->layout] + $this->preset)->assertUnprocessable();
    }
    $this->postJson($this->templates, ['author_id' => $this->reader->id] + $this->preset)->assertUnprocessable();
    $this->assertDatabaseCount('documents', 0);
    $this->assertDatabaseCount('document_template_revisions', 5);
});

it('resuelve campos y logo de la versión sin entregar el borrador base al lector', function () {
    $this->put('/organizacion/grupo', ['name' => 'Grupo Modelo', 'revision' => 0])->assertValid();
    $this->post('/organizacion/grupo/logo', ['logo' => UploadedFile::fake()->image('grupo.png', 300, 100), 'alignment' => 'left', 'width' => 160, 'revision' => 0])->assertValid();
    $base = $this->preset;
    $base['body']['content'][0]['content'][0]['text'] = 'Indicaciones privadas del modelo';
    $template = $this->postJson($this->templates, $base)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->doc + ['template_revision_id' => $template['revision_id']])->assertValid();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $draft = $this->getJson("$url/vista")->assertOk()->json();
    expect($draft['fields'] ?? [])->toMatchArray([
        'grupo.nombre' => 'Grupo Modelo', 'documento.titulo' => $this->doc['title'],
        'documento.codigo' => "DOC-$v->document_id", 'documento.version' => '1',
        'documento.aprobador' => 'Pendiente de aprobación',
    ]);
    expect($draft['logo_url'])->toStartWith('data:image/png;base64,');
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("$url/transicion", compact('action'))->assertValid();
    }
    DB::table('document_readers')->insert(['document_id' => $v->document_id, 'user_id' => $this->reader->id, 'granted_at' => now()]);
    $response = $this->actingAs($this->reader)->getJson("$url/vista")->assertOk()
        ->assertJsonMissingPath('template.body')->assertDontSee('Indicaciones privadas del modelo')
        ->assertJsonPath('template.layout', $this->layout)->assertJsonPath('editor_json', $this->body);
    expect($response->json('fields')['documento.aprobador'])->toBe($this->officer->name);
    expect($response->json('logo_url'))->toBe($draft['logo_url']);
});

it('impide aprobar o conciliar un diseño cuyo contenido cifrado se ha dañado', function () {
    $template = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->doc + ['template_revision_id' => $template['revision_id']])->assertValid();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $this->post("$url/transicion", ['action' => 'review'])->assertValid();
    DB::table('document_designs')->where('version_id', $v->id)->update(['editor' => 'contenido dañado']);
    $this->getJson("$url/vista")->assertConflict();
    $this->post("$url/transicion", ['action' => 'approve'])->assertConflict();
    expect(VersionVault::reconcile())->toContain("No se pudo verificar la versión $v->id");
});

it('mantiene separadores entre estilos y genera Markdown legible en listas y tablas combinadas', function () {
    $p = fn (string $text) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
    $cell = fn (string $text, int $rowspan = 1) => ['type' => 'tableCell', 'attrs' => ['rowspan' => $rowspan, 'colspan' => 1, 'align' => null, 'colwidth' => null], 'content' => [$p($text)]];
    $body = ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'justify', 'lineHeight' => 1.15], 'content' => [
            ['type' => 'text', 'text' => 'Primera ', 'marks' => [['type' => 'bold']]],
            ['type' => 'text', 'text' => 'parte', 'marks' => [['type' => 'italic']]],
            ['type' => 'hardBreak'], ['type' => 'text', 'text' => 'Fin'],
        ]],
        ['type' => 'orderedList', 'attrs' => ['start' => 3, 'type' => null], 'content' => [['type' => 'listItem', 'content' => [$p('Revisar')]]]],
        ['type' => 'table', 'attrs' => ['border' => 'none'], 'content' => [
            ['type' => 'tableRow', 'content' => [$cell('Área', 2), $cell('Responsable')]],
            ['type' => 'tableRow', 'content' => [$cell('Cargo')]],
        ]],
        ['type' => 'blockquote', 'content' => [$p('<texto>')]],
    ]];
    $template = $this->postJson($this->templates, ['body' => $body] + $this->preset)->assertCreated()
        ->assertJsonPath('template.body.content.0.content.0.text', 'Primera ')
        ->assertJsonMissingPath('template.body.content.1.attrs.type')->json('template');
    $this->post('/evidencias/documentos', ['editor_json' => json_encode($body), 'template_revision_id' => $template['revision_id']] + $this->doc)->assertValid();
    $v = DB::table('document_versions')->sole();
    $source = $this->get("/evidencias/versiones/$v->id")->assertOk()->getContent();
    expect($source)->toContain("**Primera** *parte*  \nFin", '3. Revisar', '| Área | Responsable |', '|  | Cargo |', '> &lt;texto&gt;');
});

it('permite heredar un diseño anterior solo al crear una versión de esa misma ficha', function () {
    $original = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $doc = $this->doc + ['template_revision_id' => $original['revision_id']];
    $this->post('/evidencias/documentos', $doc)->assertValid();
    $v = DB::table('document_versions')->sole();
    $this->postJson($this->templates, ['id' => $original['id'], 'base_revision_id' => $original['revision_id'], 'name' => 'Revisión dos'] + $this->preset)->assertCreated();
    $this->postJson('/evidencias/documentos', $doc)->assertUnprocessable()->assertJsonValidationErrors('template_revision_id');
    $this->post('/evidencias/documentos', $doc + ['document_id' => $v->document_id, 'base_version_id' => $v->id])->assertValid();
    $this->assertDatabaseCount('documents', 1);
    $this->assertDatabaseCount('document_designs', 2);
    $id = DB::table('document_versions')->where('number', 2)->sole()->id;
    $this->getJson("/evidencias/versiones/$id/vista")->assertOk()->assertJsonPath('template.revision', 1);
});

/** @return array{align: string, fontFamily: string, fontSize: int, color: string, bold: bool, italic: bool} */
function documentSectionStyle(): array
{
    return ['align' => 'center', 'fontFamily' => 'Courier New', 'fontSize' => 9, 'color' => '#8b4133', 'bold' => false, 'italic' => true];
}

it('versiona el estilo independiente de cada franja sin alterar plantillas anteriores', function () {
    $base = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $layout = [
        'header' => '{{documento.titulo}} · {{grupo.nombre}}', 'footer' => '',
        'headerStyle' => documentSectionStyle(),
        'footerStyle' => ['align' => 'right', 'fontSize' => 14, 'bold' => true] + documentSectionStyle(),
    ] + $this->layout;
    $change = ['id' => $base['id'], 'base_revision_id' => $base['revision_id'], 'layout' => $layout] + $this->preset;
    $this->postJson($this->templates, $change)->assertCreated()
        ->assertJsonPath('template.layout.headerStyle', $layout['headerStyle'])
        ->assertJsonPath('template.layout.footerStyle', $layout['footerStyle'])
        ->assertJsonPath('template.layout.footer', '');
    $this->getJson($this->templates.'/'.$base['id'])->assertOk()->assertJsonPath('revisions.0.revision', 2)
        ->assertJsonPath('revisions.1.layout', $this->layout)->assertJsonMissingPath('revisions.1.layout.headerStyle');
});

it('mantiene cifradas las franjas particulares de una versión y permite restaurar la plantilla', function () {
    $template = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $sections = ['header' => '', 'footer' => 'Leyenda particular · {{pagina.actual}}', 'footerStyle' => documentSectionStyle()];
    $doc = $this->doc + ['template_revision_id' => $template['revision_id']];
    $payload = $doc + ['page_sections' => json_encode($sections)];
    $this->actingAs($this->reader)->postJson('/evidencias/documentos', $payload)->assertForbidden();
    DB::table('privilege_requests')->insert([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'document',
        'action' => 'manage', 'status' => 'granted', 'starts_at' => now()->subDay(), 'granted_at' => now(), 'reason' => 'Editar las franjas de un procedimiento',
    ]);
    $this->post('/evidencias/documentos', $payload)->assertValid()->assertRedirect();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $this->actingAs($this->officer)->getJson("$url/vista")->assertOk()
        ->assertJsonPath('page_sections', $sections)->assertJsonPath('template.layout', $this->layout);
    $this->get($url)->assertOk()->assertDontSee('Leyenda particular');
    foreach (['audit_events', 'document_designs', 'document_versions', 'document_template_revisions'] as $table) {
        expect(DB::table($table)->get()->toJson())->not->toContain('Leyenda particular');
    }
    $this->actingAs(User::factory()->create())->getJson("$url/vista")->assertForbidden()->assertDontSee('Leyenda particular');
    $this->actingAs($this->officer);
    $this->post('/evidencias/documentos', $doc + [
        'document_id' => $v->document_id, 'base_version_id' => $v->id, 'page_sections' => '{}',
    ])->assertValid();
    $new = DB::table('document_versions')->where('number', 2)->sole();
    $this->getJson("/evidencias/versiones/$new->id/vista")->assertOk()
        ->assertJsonMissingPath('page_sections')->assertJsonPath('template.layout', $this->layout);
    $this->getJson("$url/vista")->assertOk()->assertJsonPath('page_sections', $sections);
    $this->assertDatabaseCount('document_template_revisions', 6);
});

it('descarta los valores de franja idénticos a la plantilla incluso si el estilo se recibe reordenado', function () {
    $layout = ['headerStyle' => documentSectionStyle()] + $this->layout;
    $template = $this->postJson($this->templates, ['layout' => $layout] + $this->preset)->assertCreated()->json('template');
    $this->post('/evidencias/documentos', $this->doc + [
        'template_revision_id' => $template['revision_id'],
        'page_sections' => json_encode(['header' => $layout['header'], 'headerStyle' => array_reverse(documentSectionStyle()), 'footer' => '']),
    ])->assertValid();
    $id = DB::table('document_versions')->sole()->id;
    $this->getJson("/evidencias/versiones/$id/vista")->assertOk()->assertJsonPath('page_sections', ['footer' => '']);
});

it('rechaza campos extra, estilos inválidos o franjas sin plantilla antes de reservar un documento', function () {
    $template = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $plain = $this->doc;
    unset($plain['editor_json']);
    $this->postJson('/evidencias/documentos', $plain + ['markdown' => 'Texto', 'page_sections' => '{}'])
        ->assertUnprocessable()->assertJsonValidationErrors('page_sections');
    $this->postJson('/evidencias/documentos', $plain + ['file' => UploadedFile::fake()->createWithContent('texto.txt', 'Texto'), 'page_sections' => '{}'])
        ->assertUnprocessable()->assertJsonValidationErrors('page_sections');
    $doc = $this->doc + ['template_revision_id' => $template['revision_id']];
    foreach (['null', '[]', 'false', '{', json_encode(['header' => null]), json_encode(['footer' => 1]), json_encode(['header' => '{{actor}}']),
        json_encode(['before' => 'Cambio']), json_encode(['after' => 'Modificación']), json_encode(['logoPosition' => 'none']),
        json_encode(['footer' => str_repeat('x', 181)]), json_encode(['header' => "Leyenda\0"]), json_encode(['footerStyle' => null])] as $bad) {
        $this->postJson('/evidencias/documentos', $doc + ['page_sections' => $bad])->assertUnprocessable()->assertJsonValidationErrors('page_sections');
    }
    foreach ([['align' => 'left'], ...array_map(fn ($override) => $override + documentSectionStyle(), [
        ['align' => 'justify'], ['fontFamily' => 'desconocida'], ['fontSize' => 7], ['fontSize' => 15], ['fontSize' => '10'],
        ['italic' => 'true'], ['bold' => 1], ['color' => '#fff'], ['src' => 'https://example.invalid'],
    ])] as $style) {
        $this->postJson($this->templates, ['layout' => ['headerStyle' => $style] + $this->layout] + $this->preset)->assertUnprocessable();
        $this->postJson('/evidencias/documentos', $doc + ['page_sections' => json_encode(['footerStyle' => $style])])
            ->assertUnprocessable()->assertJsonValidationErrors('page_sections');
    }
    $this->post('/evidencias/documentos', $doc + ['page_sections' => '{"before":"Texto privado"}'])->assertSessionHasErrors('page_sections')
        ->assertSessionMissing('_old_input.page_sections');
    $this->assertDatabaseCount('documents', 0);
    $this->assertDatabaseCount('document_versions', 0);
});

it('guarda la colocación del logo por revisión sin sustituir modelos que la omiten', function () {
    $base = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $layout = ['logoPlacement' => 'beside', 'logoAlign' => 'left', 'logoPosition' => 'footer', 'logoWidth' => 40] + $this->layout;
    $this->postJson($this->templates, ['id' => $base['id'], 'base_revision_id' => $base['revision_id'], 'layout' => $layout] + $this->preset)
        ->assertCreated()->assertJsonPath('template.layout', $layout);
    $this->getJson($this->templates.'/'.$base['id'])->assertOk()->assertJsonPath('revisions.0.layout', $layout)
        ->assertJsonMissingPath('revisions.1.layout.logoPlacement');
    foreach ([['logoPlacement' => 'below', 'logoAlign' => 'center'], ['logoPosition' => 'after', 'logoPlacement' => 'above', 'logoWidth' => 320], ['logoPosition' => 'before', 'logoAlign' => 'right']] as $changes) {
        $this->postJson($this->templates, ['layout' => $changes + $this->layout] + $this->preset)->assertCreated();
    }
});

it('permite mover el logo solo en una copia y restaurarlo sin perder el encabezado', function () {
    $base = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $doc = $this->doc + ['template_revision_id' => $base['revision_id']];
    $change = ['header' => 'Título personalizado', 'logoPosition' => 'footer', 'logoAlign' => 'left', 'logoWidth' => 320, 'logoPlacement' => 'beside'];
    $this->post('/evidencias/documentos', $doc + ['page_sections' => json_encode($change)])->assertValid();
    $v = DB::table('document_versions')->sole();
    $this->getJson("/evidencias/versiones/$v->id/vista")->assertOk()->assertJsonPath('page_sections', $change)
        ->assertJsonPath('template.layout', $this->layout);
    $reset = ['header' => $change['header'], 'logoPosition' => 'header', 'logoAlign' => 'right', 'logoWidth' => 100, 'logoPlacement' => 'above'];
    $this->post('/evidencias/documentos', $doc + [
        'document_id' => $v->document_id, 'base_version_id' => $v->id, 'page_sections' => json_encode($reset),
    ])->assertValid();
    $id = DB::table('document_versions')->where('number', 2)->sole()->id;
    $this->getJson("/evidencias/versiones/$id/vista")->assertOk()->assertJsonPath('page_sections', ['header' => $change['header']]);
    $this->getJson("/evidencias/versiones/$v->id/vista")->assertOk()->assertJsonPath('page_sections', $change);
    $this->assertDatabaseCount('document_template_revisions', 6);
});

it('valida la combinación de logo resultante y bloquea modificaciones de la imagen original', function () {
    $base = $this->postJson($this->templates, $this->preset)->assertCreated()->json('template');
    $doc = $this->doc + ['template_revision_id' => $base['revision_id']];
    foreach ([
        ['logoWidth' => '72'], ['logoWidth' => 39], ['logoWidth' => 321], ['logoPlacement' => null], ['logoPlacement' => 'over'],
        ['logoAlign' => 'justify'], ['logoPosition' => 'body'], ['logoPlacement' => 'beside', 'logoAlign' => 'center'],
        ['logoPlacement' => 'below', 'logoPosition' => 'before'], ['logoPlacement' => 'beside', 'logoPosition' => 'after'],
        ['logo' => 'imagen'], ['logo_url' => 'https://example.invalid/image.png'],
    ] as $invalid) {
        $this->postJson($this->templates, ['layout' => $invalid + $this->layout] + $this->preset)->assertUnprocessable();
        $this->postJson('/evidencias/documentos', $doc + ['page_sections' => json_encode($invalid)])
            ->assertUnprocessable()->assertJsonValidationErrors('page_sections');
    }
    $side = $this->postJson($this->templates, ['layout' => ['logoPlacement' => 'beside'] + $this->layout] + $this->preset)
        ->assertCreated()->json('template');
    foreach ([['logoAlign' => 'center'], ['logoPosition' => 'before'], ['logoPosition' => 'none']] as $invalid) {
        $this->postJson('/evidencias/documentos', $this->doc + ['template_revision_id' => $side['revision_id'], 'page_sections' => json_encode($invalid)])
            ->assertUnprocessable()->assertJsonValidationErrors('page_sections');
    }
    $hidden = $this->postJson($this->templates, ['layout' => ['logoPosition' => 'none'] + $this->layout] + $this->preset)
        ->assertCreated()->json('template');
    foreach ([['logoPosition' => 'header'], ['logoPlacement' => 'above'], ['logoWidth' => 224], ['logoAlign' => 'left']] as $invalid) {
        $this->postJson('/evidencias/documentos', $this->doc + ['template_revision_id' => $hidden['revision_id'], 'page_sections' => json_encode($invalid)])
            ->assertUnprocessable()->assertJsonValidationErrors('page_sections');
    }
    $this->assertDatabaseCount('documents', 0);
    $this->post('/evidencias/documentos', $this->doc + [
        'template_revision_id' => $side['revision_id'], 'page_sections' => '{"logoPosition":"after","logoPlacement":"above","logoAlign":"center"}',
    ])->assertValid();
});

it('muestra el logo de presentación a gestores solo cuando sus plantillas vigentes lo incluyen', function () {
    $this->post('/organizacion/grupo/logo', ['logo' => UploadedFile::fake()->image('marca.png', 300, 120), 'width' => 180, 'alignment' => 'left', 'revision' => 0])->assertValid();
    $this->getJson($this->templates)->assertOk()->assertJsonPath('logo_url', '/organizacion/grupo/logo?v=1');
    $this->actingAs($this->reader)->getJson($this->templates)->assertForbidden()->assertDontSee('data:image');
    DB::table('privilege_requests')->insert([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'document', 'action' => 'manage',
        'status' => 'granted', 'starts_at' => now()->subDay(), 'granted_at' => now(), 'reason' => 'Gestionar procedimientos',
    ]);
    $response = $this->getJson($this->templates)->assertOk()->assertDontSee('/organizacion/grupo/logo');
    expect($response->json('logo_url'))->toStartWith('data:image/png;base64,');
    $this->get('/organizacion/grupo/logo?v=1')->assertForbidden();
    $this->postJson('/organizacion/grupo/logo', ['width' => 160, 'alignment' => 'right', 'revision' => 1])->assertForbidden();
    $this->actingAs($this->officer);
    foreach ($response->json('templates') as $current) {
        $this->postJson($this->templates, [
            'id' => $current['id'], 'base_revision_id' => $current['revision_id'], 'layout' => ['logoPosition' => 'none'] + $this->layout,
        ] + $this->preset)->assertCreated();
    }
    $this->actingAs($this->reader)->getJson($this->templates)->assertOk()->assertJsonPath('logo_url', null);
});
