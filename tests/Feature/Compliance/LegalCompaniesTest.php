<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    $this->actingAs($this->officer = User::factory()->create()->assignRole('oficial'));
    $this->company = DB::table('companies')->insertGetId(['name' => 'Taller de ámbar', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Taller de jade', 'country' => 'PE']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->entry = '/controles/obligaciones';
    $this->base = ['regulation' => 'Norma del taller', 'article' => 'Artículo 8', 'duty' => 'Revisar procesos',
        'owner_position_id' => $this->position, 'valid_from' => today()->toDateString(),
        'valid_until' => today()->addYear()->toDateString(), 'status' => 'pending'];
});

it('propone todas las empresas aunque la declaración sea parcial y la custodia sea individual', function () {
    $third = DB::table('companies')->insertGetId(['name' => 'Grupo de Talleres Serranos SA', 'country' => 'AR']);
    $this->put('/organizacion/grupo', ['name' => 'Talleres de prueba', 'revision' => 0, 'shared_sgsi' => false])->assertValid();
    $this->post('/controles/declaraciones', ['group_name' => 'Talleres de prueba', 'statement' => 'Servicios digitales', 'company_ids' => [$this->company, $this->other]])->assertValid();
    $view = $this->get('/controles?tab=legal')->assertOk();
    expect($view->inertiaProps('legalDefaults'))->toEqualCanonicalizing([$this->company, $this->other, $third])
        ->and(array_column($view->inertiaProps('companies'), 'id'))->toEqualCanonicalizing([$this->company, $this->other, $third]);
    $this->post($this->entry, $this->base + ['company_ids' => [(string) $this->other, (string) $this->company]])->assertValid()->assertRedirect();
    $rows = DB::table('legal_obligations')->get();
    expect($rows)->toHaveCount(2)->and($rows->pluck('batch_id')->unique()->filter())->toHaveCount(1)
        ->and($rows->pluck('decision_id')->filter())->toBeEmpty();
    $items = $this->get('/controles?tab=legal&country=PE')->assertOk()->inertiaProps('obligations');
    expect($items)->toHaveCount(1)->and($items[0]['company_id'])->toBe($this->other)
        ->and($items[0]['company_ids'])->toEqualCanonicalizing([$this->company, $this->other]);
    $this->assertDatabaseCount('control_decisions', 0);
});

it('edita, retira y vuelve a incluir sin duplicar ni borrar el respaldo histórico', function () {
    RiskEvidence::create($this->company, $this->officer);
    $decision = DB::table('control_decisions')->soleValue('id');
    $version = DB::table('document_versions')->soleValue('id');
    DB::table('legal_obligations')->insert($this->base + ['decision_id' => $decision, 'version_id' => $version, 'author_id' => $this->officer->id]);
    $id = DB::table('legal_obligations')->soleValue('id');
    $this->post("$this->entry/$id", $this->base + ['company_ids' => [$this->company, $this->other]])->assertRedirect()->assertValid();
    $other = DB::table('legal_obligations')->where('company_id', $this->other)->sole();
    expect($other->version_id)->toBeNull()->and($other->decision_id)->toBeNull();
    $this->post("$this->entry/$id", $this->base + ['company_ids' => [$this->other]])->assertValid();
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'decision_id' => $decision, 'version_id' => $version]);
    expect($this->get('/controles?tab=legal')->inertiaProps('obligations'))->toHaveCount(1);
    $this->post("$this->entry/$other->id", $this->base + ['company_ids' => [$this->company, $this->other]])->assertValid();
    $this->assertDatabaseCount('legal_obligations', 2);
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'version_id' => $version, 'withdrawn_at' => null]);
    $this->artisan('tayka:verificar-eventos')->assertSuccessful();
});

it('rechaza listas inválidas y combinaciones ambiguas sin escrituras parciales', function () {
    foreach ([[], [$this->company, $this->company], [$this->company, 9999999]] as $ids) {
        $this->postJson($this->entry, $this->base + ['company_ids' => $ids])->assertUnprocessable();
    }
    $this->postJson($this->entry, $this->base + ['company_ids' => [$this->company], 'decision_id' => 1])->assertUnprocessable();
    $this->assertDatabaseCount('legal_obligations', 0);
});

it('acota la consulta y la edición al permiso legal y protege otras sociedades del conjunto', function () {
    $this->post($this->entry, $this->base + ['company_ids' => [$this->company, $this->other]])->assertValid();
    $id = DB::table('legal_obligations')->where('company_id', $this->company)->soleValue('id');
    $other = DB::table('legal_obligations')->where('company_id', $this->other)->soleValue('id');
    $user = User::factory()->create();
    rbacGrant($user, 'legal.view', $this->company);
    $props = $this->actingAs($user)->get('/controles?tab=legal')->assertOk()->inertiaProps();
    expect($props['obligations'])->toHaveCount(1)->and($props['obligations'][0]['company_ids'])->toBe([$this->company])
        ->and($props['legalEditable'])->toBeEmpty();
    $this->post("$this->entry/$id", $this->base + ['company_ids' => [$this->company]])->assertForbidden();
    rbacGrant($user, 'legal.update', $this->company);
    $this->post("$this->entry/$other", $this->base + ['company_ids' => [$this->company]])->assertForbidden();
    $this->post("$this->entry/$id", ['regulation' => 'Sin permiso', 'company_ids' => [$this->company, $this->other]] + $this->base)->assertForbidden();
    $this->assertDatabaseMissing('legal_obligations', ['regulation' => 'Sin permiso']);
    $this->post("$this->entry/$id", ['regulation' => 'Cambio autorizado', 'company_ids' => [$this->company]] + $this->base)->assertValid()->assertRedirect();
    $this->assertDatabaseHas('legal_obligations', ['id' => $other, 'regulation' => $this->base['regulation'], 'withdrawn_at' => null]);
});

it('muestra las normas de empresa al filtrar por su servicio sin asignarles un control y separa estado y respaldo', function () {
    [, $version] = RiskEvidence::create($this->company, $this->officer);
    $scope = DB::table('control_scopes')->soleValue('id');
    $this->post($this->entry, $this->base + ['company_ids' => [$this->company, $this->other]])->assertValid();
    $id = DB::table('legal_obligations')->where('company_id', $this->company)->soleValue('id');
    $other = DB::table('legal_obligations')->where('company_id', $this->other)->soleValue('id');
    $request = ['company_ids' => [$this->company, $this->other], 'status' => 'compliant', 'version_id' => $version] + $this->base;
    $this->post("$this->entry/$other", $request)->assertInvalid('version_id');
    $this->post("$this->entry/$id", $request)->assertValid();
    $items = $this->get("/controles?tab=legal&scope_id=$scope")->assertOk()->inertiaProps('obligations');
    expect($items)->toHaveCount(1)->and($items[0]['id'])->toBe($id)->and($items[0]['version_id'])->toBe($version);
    $this->assertDatabaseHas('legal_obligations', ['id' => $other, 'version_id' => null, 'status' => 'pending']);
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'decision_id' => null, 'status' => 'compliant']);
});

it('mantiene la sociedad oculta aunque quede vigente un permiso de escritura aislado', function () {
    $this->post($this->entry, $this->base + ['company_ids' => [$this->company, $this->other]])->assertValid();
    $id = DB::table('legal_obligations')->where('company_id', $this->company)->soleValue('id');
    $editor = User::factory()->create();
    rbacGrant($editor, 'legal.view', $this->company);
    rbacGrant($editor, 'legal.update', $this->company);
    rbacGrant($editor, 'legal.update', $this->other);
    $this->actingAs($editor)->post("$this->entry/$id", $this->base + ['company_ids' => [$this->company]])->assertValid();
    $this->assertDatabaseHas('legal_obligations', ['company_id' => $this->other, 'withdrawn_at' => null]);
    $this->post("$this->entry/$id", $this->base + ['company_ids' => [$this->company, $this->other]])->assertForbidden();
});

it('preselecciona todas las empresas del SGSI compartido aunque se filtre una y respeta el permiso de edición', function () {
    $this->get('/controles?tab=legal')->assertOk()->assertInertia(fn ($page) => $page->has('legalDefaults', 0));
    $this->put('/organizacion/grupo', [
        'name' => 'Grupo de talleres', 'revision' => 0, 'shared_sgsi' => true,
        'registration_company_id' => $this->company,
    ])->assertValid();
    $url = '/controles?tab=legal&company_id='.$this->company;
    expect($this->get($url)->inertiaProps('legalDefaults'))->toEqualCanonicalizing([$this->company, $this->other]);

    $editor = User::factory()->create();
    rbacGrant($editor, 'legal.view', $this->company);
    rbacGrant($editor, 'legal.update', $this->company);
    rbacGrant($editor, 'legal.view', $this->other);
    expect($this->actingAs($editor)->get($url)->inertiaProps('legalDefaults'))->toBe([$this->company]);
});

it('una declaración histórica sin grupo activo no preselecciona varias empresas', function () {
    $id = DB::table('sgsi_declarations')->insertGetId([
        'version' => 1, 'group_name' => 'Alianza histórica', 'statement' => 'Servicios pasados',
        'created_by' => $this->officer->id, 'created_at' => now(),
    ]);
    DB::table('sgsi_declaration_companies')->insertUsing(
        ['declaration_id', 'company_id', 'name', 'country'],
        DB::table('companies')->selectRaw('?::bigint, id, name, country', [$id])
    );
    $data = $this->get('/controles?tab=legal')->assertOk()->inertiaProps();
    expect($data['corporateName'])->toBeNull()->and($data['declarations'])->toHaveCount(1)
        ->and($data['legalDefaults'])->toBeEmpty()->and($data['legalEditable'])->toHaveCount(2);
});
