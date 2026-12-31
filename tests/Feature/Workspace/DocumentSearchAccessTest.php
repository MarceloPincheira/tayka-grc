<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-06-10 10:00:00');
    Storage::fake('private');
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad zafiro', 'country' => 'CL']);
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
});

/**
 * @param  array<string, mixed>  $fields
 * @return stdClass&object{id: int, document_id: int}
 */
function searchableVersion(array $fields = [], bool $publish = true): object
{
    test()->actingAs(test()->officer)->post('/evidencias/documentos', $fields + [
        'company_id' => test()->company, 'kind' => 'procedure', 'title' => 'Manual del observatorio',
        'valid_from' => today()->toDateString(), 'markdown' => 'Calibración del telescopio de prueba.',
    ])->assertRedirect()->assertValid();
    $version = DB::table('document_versions')->orderByDesc('id')->firstOrFail();
    if ($publish) {
        foreach (['review', 'approve', 'publish'] as $action) {
            test()->post("/evidencias/versiones/$version->id/transicion", compact('action'))->assertRedirect()->assertValid();
        }
    }

    return $version;
}

it('da al lector la publicación aunque haya un borrador y retira resultados y favoritos al revocar', function () {
    $public = searchableVersion(['reader_ids' => [$this->reader->id]]);
    $draft = searchableVersion([
        'document_id' => $public->document_id, 'base_version_id' => $public->id,
        'markdown' => 'Telescopio con diafragma reservado.',
    ], false);
    $query = ['q' => 'telescopio'];
    $this->postJson('/buscar/sugerencias', $query)->assertOk()->assertJsonCount(1, 'results')
        ->assertJsonPath('results.0.url', "/evidencias?view=documentos&version_id=$draft->id");

    $ref = "documents:$public->id:$this->company";
    $url = "/evidencias?view=lecturas&reading_id=$public->id";
    $this->actingAs($this->reader)->postJson('/buscar/sugerencias', $query)->assertOk()
        ->assertJsonCount(1, 'results')->assertJsonPath('results.0.url', $url)->assertDontSee('diafragma');
    $this->get('/buscar?q=telescopio&type=documents')->assertInertia(fn (Page $p) => $p
        ->has('results', 1)->where('results.0.ref', $ref)->where('results.0.url', $url))->assertDontSee('diafragma');
    $this->postJson('/buscar/sugerencias', ['q' => 'diafragma'])->assertExactJson(['results' => []]);
    $this->postJson('/espacio/registro', ['ref' => $ref, 'favorite' => true])->assertOk();
    $this->getJson('/espacio')->assertJsonPath('records.0.url', $url)->assertJsonMissingPath('records.0.snippet');

    $this->actingAs($this->officer)->post("/evidencias/documentos/$public->document_id/acceso", [
        'user_id' => $this->reader->id, 'enabled' => '0',
    ])->assertRedirect()->assertValid();
    $this->actingAs($this->reader)->postJson('/buscar/sugerencias', $query + ['user_id' => $this->officer->id])
        ->assertExactJson(['results' => []]);
    $this->get('/buscar?q=telescopio')->assertInertia(fn (Page $p) => $p->has('results', 0)
        ->has('companies', 0)->has('types', 0)->where('pagination.total', 0))->assertDontSee('Manual del observatorio');
    $this->getJson('/espacio')->assertJsonCount(0, 'records');
    $this->postJson('/espacio/registro', ['ref' => $ref])->assertNotFound();
});

it('aplica empresa y vigencia antes de formar opciones, pasajes y recuentos', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'Unidad amatista', 'country' => 'CL']);
    searchableVersion();
    searchableVersion(['company_id' => $other, 'title' => 'Manual restringido', 'markdown' => 'Telescopio infrarrojo.']);
    foreach (['view', 'file'] as $permission) {
        rbacGrant($this->reader, 'document.'.$permission, $this->company);
    }
    $this->actingAs($this->reader)->get('/buscar?q=telescopio')->assertInertia(fn (Page $p) => $p
        ->has('results', 1)->where('pagination.total', 1)->has('companies', 1)->where('companies.0.id', $this->company)
        ->where('results.0.name', 'Manual del observatorio'))
        ->assertDontSee('Unidad amatista')->assertDontSee('Manual restringido')->assertDontSee('infrarrojo');
    $this->get("/buscar?q=telescopio&company=$other")->assertInertia(fn (Page $p) => $p->where('pagination.total', 0));
    $this->travel(2)->days();
    $this->postJson('/buscar/sugerencias', ['q' => 'telescopio'])->assertExactJson(['results' => []]);
});

it('no convierte acceso a metadatos del borrador en acceso al archivo', function () {
    $version = searchableVersion([], false);
    foreach (['view', 'update'] as $permission) {
        rbacGrant($this->reader, 'document.'.$permission, $this->company, $version->document_id);
    }
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $p) => $p
        ->where('versions.0.id', $version->id)->where('versions.0.can_file', false));
    foreach (['observatorio', 'telescopio'] as $q) {
        $this->postJson('/buscar/sugerencias', compact('q'))->assertExactJson(['results' => []]);
        $this->get("/buscar?q=$q")->assertInertia(fn (Page $p) => $p
            ->has('results', 0)->has('companies', 0)->has('types', 0)->where('pagination.total', 0));
    }
    rbacGrant($this->reader, 'document.file', $this->company, $version->document_id);
    $this->postJson('/buscar/sugerencias', ['q' => 'telescopio'])->assertJsonCount(1, 'results');
});

it('descarta publicaciones retiradas, caducadas o dañadas incluso para quien las gestiona', function () {
    $retired = searchableVersion();
    searchableVersion(['title' => 'Guía temporal', 'valid_until' => today()->toDateString()]);
    $damaged = searchableVersion(['title' => 'Guía de pruebas']);
    $this->postJson('/buscar/sugerencias', ['q' => 'telescopio'])->assertJsonCount(3, 'results');
    $this->post("/evidencias/versiones/$retired->id/transicion", ['action' => 'obsolete'])->assertRedirect()->assertValid();
    DB::table('document_versions')->where('id', $damaged->id)->update(['damaged_at' => now()]);
    $this->travel(1)->day();
    $this->get('/buscar?q=telescopio')->assertInertia(fn (Page $p) => $p
        ->has('results', 0)->has('types', 0)->where('pagination.total', 0));
});
