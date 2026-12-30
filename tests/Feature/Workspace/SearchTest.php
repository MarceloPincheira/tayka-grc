<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad celeste', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Unidad violeta', 'country' => 'CL']);
    $this->officer = User::factory()->create();
    $this->officer->assignRole(Role::findOrCreate('oficial'));
    $this->actingAs($this->officer);
});

it('filtra antes de paginar y conserva coincidencias posteriores a la número cien con desempate estable', function () {
    DB::table('assets')->insert(array_map(fn ($i) => [
        'company_id' => $this->company, 'name' => sprintf('Satélite %03d', $i),
    ], range(1, 103)));
    $last = DB::table('assets')->max('id');
    DB::table('services')->insert(['company_id' => $this->company, 'name' => 'Satélite']);
    DB::table('assets')->insert(['company_id' => $this->other, 'name' => 'Satélite lejano de prueba']);

    $this->get("/buscar?q=satelite&company=$this->other&type=assets")->assertInertia(fn (Page $p) => $p
        ->has('results', 1)->where('results.0.name', 'Satélite lejano de prueba')
        ->where('pagination.total', 1)->where('pagination.next_page_url', null));
    $this->get('/buscar?q=satelite')->assertInertia(fn (Page $p) => $p
        ->has('results', 100)->where('results.0.label', 'Servicio')
        ->where('pagination.total', 105)->has('companies', 2)->has('types', 2));

    $query = ['q' => 'satelite', 'type' => 'assets', 'company' => $this->company];
    $first = $this->get('/buscar?'.http_build_query($query))->assertInertia(fn (Page $p) => $p
        ->has('results', 100)->where('results.0.name', 'Satélite 001')->where('results.99.name', 'Satélite 100')
        ->where('pagination.total', 103)->where('pagination.prev_page_url', null));
    $next = $first->inertiaProps('pagination.next_page_url');
    $this->get($next)->assertInertia(fn (Page $p) => $p
        ->has('results', 3)->where('results.0.name', 'Satélite 101')
        ->where('results.2.url', "/inventario?impact=assets:$last")
        ->where('q', 'satelite')->where('filters.type', 'assets')->where('filters.company', $this->company)
        ->where('pagination.current_page', 2)->where('pagination.total', 103)
        ->where('pagination.next_page_url', null)
        ->where('pagination.prev_page_url', function (string $url) use ($query) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $params);

            return $params == $query + ['page' => 1];
        }));
});

it('no expone registros, enlaces ni opciones de otros ámbitos y revalida el acceso entre páginas', function () {
    $reader = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $reader->id, 'requested_by' => $reader->id, 'resource' => 'inventory',
        'company_id' => $this->company, 'status' => 'granted', 'action' => 'view',
        'reason' => 'Consulta temporal', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
    ]);
    DB::table('services')->insert(['company_id' => $this->other, 'name' => 'Satélite reservado']);
    DB::table('assets')->insert(array_map(fn ($i) => [
        'company_id' => $this->company, 'name' => "Satélite $i",
    ], range(1, 101)));
    $this->actingAs($reader)->get("/buscar?q=satelite&company=$this->other&user_id={$this->officer->id}")
        ->assertInertia(fn (Page $p) => $p->has('results', 0)->where('pagination.total', 0)
            ->where('pagination.next_page_url', null))
        ->assertDontSee('Unidad violeta')->assertDontSee('Satélite reservado');
    $first = $this->get('/buscar?q=satelite')->assertInertia(fn (Page $p) => $p
        ->has('companies', 1)->where('companies.0.name', 'Unidad celeste')
        ->has('types', 1)->where('types.0.label', 'Activo')->where('pagination.total', 101));

    $this->travel(2)->hours();
    $this->get($first->inertiaProps('pagination.next_page_url'))->assertInertia(fn (Page $p) => $p
        ->has('results', 0)->has('companies', 0)->has('types', 0)->where('pagination.total', 0));
});

it('rechaza tipos ajenos al buscador y filtros mal formados', function () {
    $this->get('/buscar?q=satelite&type=users&company=-1&page=0')
        ->assertInvalid(['type', 'company', 'page']);
});
