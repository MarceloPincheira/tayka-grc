<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->officer = User::factory()->create();
    $this->officer->assignRole(Role::findOrCreate('oficial'));
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Chile', 'country' => 'CL']);
});

it('recorre causas y dependencias sin perder el origen ante ciclos', function () {
    $base = ['company_id' => $this->company, 'owner_id' => $this->officer->id];
    foreach (['services' => 'Identidad', 'processes' => 'Ingreso', 'assets' => 'Identidades'] as $type => $name) {
        $this->post('/inventario/'.$type, $base + ['name' => $name, 'kind' => 'Información', 'custodian_id' => $this->officer->id, 'sensitivity' => 'Alta', 'criticality' => 'Alta'])->assertSessionHasNoErrors();
    }
    $nodes = collect(['assets', 'services', 'processes'])->map(fn ($t) => $t.':'.DB::table($t)->value('id'));
    foreach ([0, 1, 2] as $i) {
        $this->post('/inventario/dependencias', ['source' => $nodes[$i], 'target' => $nodes[($i + 1) % 3], 'reason' => 'Requiere datos'])->assertSessionHasNoErrors();
    }
    $this->get('/inventario?impact='.$nodes[0])->assertInertia(fn (Page $p) => $p->has('impact', 2));
});

it('finaliza un contrato sin afectar al mismo proveedor en otra filial', function () {
    $other = DB::table('companies')->insertGetId(['name' => 'Perú', 'country' => 'PE']);
    $this->post('/inventario/suppliers', ['name' => 'Tercero'])->assertSessionHasNoErrors();
    foreach ([$other, $this->company] as $company) {
        $this->post('/inventario/contracts', ['company_id' => $company, 'supplier_id' => DB::table('suppliers')->value('id'), 'service' => 'Consultoría', 'owner_id' => $this->officer->id, 'criticality' => 'Alta', 'starts_on' => '2026-01-01', 'evaluation' => 'Aprobado'])->assertSessionHasNoErrors();
    }
    $id = DB::table('contracts')->where('company_id', $other)->value('id');
    $this->post("/contratos/$id/terminar", ['ends_on' => '2026-05-30'])->assertSessionHasNoErrors();
    expect(DB::table('contracts')->whereNull('ends_on')->value('company_id'))->toBe($this->company);
});

it('respeta el aislamiento de notas privadas y conserva el chat desactivado', function () {
    $company = $this->company;
    $url = "/comunicaciones/$company";
    $this->post($url.'/canales', ['chat' => true, 'slack' => false])->assertSessionHasNoErrors();
    $id = DB::table('risks')->insertGetId(['company_id' => $company, 'name' => 'Continuidad', 'owner_id' => $this->officer->id, 'threat' => 'Incendio', 'vulnerability' => 'Sede única', 'asset_id' => DB::table('assets')->insertGetId(['company_id' => $company, 'name' => 'Sala'])]);
    $thread = ['resource' => 'risks', 'object_id' => $id];
    $this->post($url, $thread + ['body' => 'Compartido', 'kind' => 'chat'])->assertSessionHasNoErrors();
    $this->post($url, $thread + ['body' => 'Confidencial', 'kind' => 'private'])->assertSessionHasNoErrors();
    $this->post($url.'/canales', ['chat' => false, 'slack' => false]);
    $this->post($url, $thread + ['body' => 'Mensaje nuevo', 'kind' => 'chat'])->assertForbidden();
    $this->get('/comunicaciones?company='.$company)->assertInertia(fn (Page $p) => $p->has('chat', 1)->has('notes', 1));
});

it('limita las búsquedas y protege las consultas de auditoría', function () {
    DB::table('assets')->insert(['name' => 'Tesorería', 'company_id' => $this->company]);
    $this->get('/buscar?q=Tesoreria')->assertInertia(fn (Page $p) => $p->has('results', 1));
    $this->actingAs(User::factory()->create())->get('/buscar?q=Tesoreria')->assertInertia(fn (Page $p) => $p->has('results', 0));
    $this->get('/bitacora')->assertForbidden();
});
