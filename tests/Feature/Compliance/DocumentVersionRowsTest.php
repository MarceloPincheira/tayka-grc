<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('private');
    $this->travelTo('2027-03-01 11:00:00');
    $this->officer = User::factory()->create(['name' => 'Autor & <Equipo>'])->assignRole('oficial');
    $this->second = User::factory()->create(['name' => 'Revisión | "Equipo"'])->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $template = collect($this->getJson('/evidencias/plantillas')->assertOk()->json('templates'))->firstWhere('kind', 'procedure');
    $this->doc = [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Organización de prueba', 'country' => 'CL']),
        'title' => 'Gestión de documentos', 'kind' => 'procedure', 'valid_from' => '2027-01-01', 'valid_until' => '2027-12-31',
        'editor_json' => json_encode(['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Contenido independiente']]],
        ]], JSON_THROW_ON_ERROR),
        'template_revision_id' => $template['revision_id'],
    ];
});

it('guarda la clasificación por versión y devuelve la fila calculada solo a usuarios autorizados', function (?string $code, string $label) {
    $this->post('/evidencias/documentos', $this->doc + ['classification' => $code])->assertValid()->assertRedirect();
    $v = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$v->id";
    $this->getJson("$url/vista")->assertOk()->assertJsonStructure(['classification', 'version_rows'])
        ->assertJsonPath('classification', $code)->assertJsonPath('version_rows', [[
            'number' => 1, 'author' => $this->officer->name, 'approver' => 'Pendiente', 'approved_on' => 'Pendiente',
            'classification' => $label, 'published' => false,
        ]]);
    expect($v->classification)->toBe($code);
    $this->get($url)->assertContent('Contenido independiente');
    $this->actingAs($this->reader)->getJson("$url/vista")->assertForbidden()->assertJsonMissingPath('version_rows');
    $this->postJson('/evidencias/documentos', $this->doc + ['classification' => $code])->assertForbidden();
    $this->assertDatabaseCount('document_versions', 1);
})->with([
    ['public', 'Pública'], ['internal', 'Interna'], ['confidential', 'Confidencial'], ['restricted', 'Restringida'], [null, 'Sin clasificar'],
]);

it('distingue aprobación, publicación y observación e incluye solo publicaciones anteriores de la misma ficha', function () {
    $this->post('/evidencias/documentos', $this->doc + ['classification' => 'restricted'])->assertValid();
    $first = DB::table('document_versions')->sole();
    $url = "/evidencias/versiones/$first->id";
    $this->post("$url/transicion", ['action' => 'review'])->assertValid();
    $this->getJson("$url/vista")->assertOk()->assertJsonPath('version_rows.0.approver', 'Pendiente');
    $this->travelTo('2027-03-02 10:30:00');
    $this->actingAs($this->second)->post("$url/transicion", ['action' => 'approve', 'comment' => 'Nota reservada'])->assertValid();
    $approved = ['number' => 1, 'author' => $this->officer->name, 'approver' => $this->second->name, 'approved_on' => '02/03/2027', 'classification' => 'Restringida', 'published' => false];
    $this->getJson("$url/vista")->assertOk()->assertJsonPath('version_rows', [$approved])->assertDontSee('Nota reservada');
    $this->travelTo('2027-03-06 09:00:00');
    $this->actingAs($this->officer)->post("$url/transicion", ['action' => 'publish'])->assertValid();
    $approved['published'] = true;
    $this->getJson("$url/vista")->assertOk()->assertJsonPath('version_rows', [$approved]);
    $this->post("/evidencias/documentos/$first->document_id/acceso", ['user_id' => $this->reader->id, 'enabled' => true])->assertValid();
    $this->actingAs($this->reader)->getJson("$url/vista")->assertOk()->assertJsonPath('version_rows', [$approved])
        ->assertJsonMissingPath('template.body')->assertDontSee('Nota reservada');
    $this->actingAs($this->officer)->post("/evidencias/documentos/$first->document_id/acceso", ['user_id' => $this->reader->id, 'enabled' => false])->assertValid();
    $this->actingAs($this->reader)->getJson("$url/vista")->assertForbidden();
    $this->actingAs($this->officer);
    $document = $this->doc + ['document_id' => $first->document_id];
    $this->post('/evidencias/documentos', $document + ['base_version_id' => $first->id, 'classification' => 'public'])->assertValid();
    $second = DB::table('document_versions')->where('number', 2)->sole();
    $url2 = "/evidencias/versiones/$second->id";
    $this->post("$url2/transicion", ['action' => 'review'])->assertValid();
    $this->actingAs($this->second)->post("$url2/transicion", ['action' => 'observe', 'comment' => 'Observación reservada'])->assertValid();
    $this->getJson("$url2/vista")->assertOk()->assertJsonPath('version_rows.0.approver', 'Pendiente')
        ->assertJsonPath('version_rows.0.approved_on', 'Pendiente')->assertJsonPath('version_rows.1', $approved)
        ->assertDontSee('Observación reservada');
    $this->post('/evidencias/documentos', $document + ['base_version_id' => $second->id, 'classification' => 'internal'])->assertValid();
    $third = DB::table('document_versions')->where('number', 3)->sole();
    foreach (['review', 'approve', 'publish', 'obsolete'] as $action) {
        $this->post("/evidencias/versiones/$third->id/transicion", compact('action'))->assertValid();
    }
    $this->post('/evidencias/documentos', ['title' => 'Documento ajeno', 'classification' => 'confidential'] + $this->doc)->assertValid();
    $other = DB::table('document_versions')->where('document_id', '!=', $first->document_id)->sole();
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$other->id/transicion", compact('action'))->assertValid();
    }
    $this->actingAs($this->officer)->post('/evidencias/documentos', $document + ['base_version_id' => $third->id, 'classification' => ''])->assertValid();
    $fourth = DB::table('document_versions')->where('number', 4)->sole();
    $this->getJson("/evidencias/versiones/$fourth->id/vista")->assertOk()->assertJsonPath('classification', null)
        ->assertJsonPath('version_rows', [
            ['number' => 4, 'author' => $this->officer->name, 'approver' => 'Pendiente', 'approved_on' => 'Pendiente', 'classification' => 'Sin clasificar', 'published' => false],
            ['number' => 3, 'author' => $this->second->name, 'approver' => $this->second->name, 'approved_on' => '06/03/2027', 'classification' => 'Interna', 'published' => true],
            $approved,
        ])->assertDontSee('Documento ajeno')->assertDontSee('Observación reservada')->assertDontSee('Nota reservada');
    $this->getJson("$url/vista")->assertOk()->assertJsonPath('version_rows', [$approved])->assertJsonPath('classification', 'restricted');
});

it('trata los metadatos ausentes de una publicación previa como históricos sin inferir nada del día de publicación', function () {
    $plain = $this->doc;
    unset($plain['editor_json'],$plain['template_revision_id']);
    $this->post('/evidencias/documentos', $plain + ['markdown' => 'Contenido histórico'])->assertValid();
    $v = DB::table('document_versions')->sole();
    DB::table('document_versions')->where('id', $v->id)->update(['status' => 'published', 'published_at' => now()]);
    $this->getJson("/evidencias/versiones/$v->id/vista")->assertOk()->assertJsonMissingPath('version_rows')->assertJsonMissingPath('classification');
    $this->post('/evidencias/documentos', $this->doc + ['document_id' => $v->document_id, 'base_version_id' => $v->id])->assertValid();
    $id = DB::table('document_versions')->where('number', 2)->sole()->id;
    $this->getJson("/evidencias/versiones/$id/vista")->assertOk()->assertJsonPath('version_rows.1', [
        'number' => 1, 'author' => $this->officer->name, 'approver' => 'Sin registrar', 'approved_on' => 'Sin registrar',
        'classification' => 'Sin clasificar', 'published' => true,
    ]);
});

it('rechaza clasificaciones y datos de historial adulterados sin reservar versiones ni archivos', function () {
    foreach (['privada', 'Internal', 1, ['restricted']] as $classification) {
        $this->postJson('/evidencias/documentos', $this->doc + compact('classification'))->assertUnprocessable()->assertJsonValidationErrors('classification');
    }
    foreach (['author_id', 'author', 'approved_on', 'approved_at', 'approver', 'approver_id', 'reviewer_id', 'reviewed_at', 'version_rows', 'number', 'status', 'published', 'published_at', 'history', 'approved_by', 'created_by', 'reviewer', 'versionRows'] as $key) {
        $this->postJson('/evidencias/documentos', $this->doc + [$key => 'inventado'])->assertUnprocessable()->assertJsonValidationErrors($key);
    }
    $plain = $this->doc;
    unset($plain['editor_json'],$plain['template_revision_id']);
    foreach ([['markdown' => 'Sin plantilla'], ['file' => UploadedFile::fake()->createWithContent('ejemplo.txt', 'Texto')]] as $input) {
        $this->postJson('/evidencias/documentos', $plain + $input + ['classification' => 'restricted'])->assertUnprocessable()->assertJsonValidationErrors('classification');
    }
    $this->assertDatabaseCount('documents', 0);
    $this->assertDatabaseCount('document_versions', 0);
    expect(Storage::disk('private')->allFiles())->toBeEmpty();
});
