<?php

use App\Identity\Models\CorporateGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-07-15 12:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->base = [];
    $this->base['north'] = DB::table('companies')->insertGetId(['name' => 'Filial Norte', 'country' => 'CL']);
    $this->base['south'] = DB::table('companies')->insertGetId(['name' => 'Filial Sur', 'country' => 'CL']);
    $this->base['payer'] = DB::table('companies')->insertGetId(['name' => 'Matriz de prueba', 'country' => 'CL']);
    $this->base['supplier'] = DB::table('suppliers')->insertGetId(['name' => 'Marca de origen']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Responsable de compras']);
    $this->base['url'] = "/inventario/proveedores/{$this->base['supplier']}/servicios";
    $this->request = [
        'company_ids' => [$this->base['north'], $this->base['south']], 'contracting_company_id' => $this->base['payer'],
        'service' => 'Soporte remoto', 'owner_position_id' => $this->position,
        'starts_on' => '2026-01-01', 'criticality' => 'Alta',
    ];
});

function corporateInventoryGrant(User $reader, int $company, string $action): void
{
    DB::table('privilege_requests')->insert([
        'status' => 'granted', 'starts_at' => now(), 'requested_by' => test()->officer->id, 'decided_by' => test()->officer->id,
        'user_id' => $reader->id, 'action' => $action, 'resource' => 'inventory', 'company_id' => $company,
        'reason' => 'Gestión de servicios de prueba', 'ends_at' => now()->addHour()->toDateTimeString(),
    ]);
}

it('muestra el grupo con custodia por documento sin ampliar las empresas permitidas', function () {
    $this->get('/')->assertInertia(fn (Page $p) => $p->where('auth.corporateName', null));
    $this->put('/organizacion/grupo', [
        'name' => 'Consorcio de ensayo', 'revision' => 0, 'shared_sgsi' => false,
    ])->assertValid();
    corporateInventoryGrant($this->reader, $this->base['north'], 'view');
    $this->actingAs($this->reader)->get('/inventario')->assertInertia(fn (Page $p) => $p
        ->where('auth.corporateName', 'Consorcio de ensayo')->where('auth.sgsiGroup', null)
        ->missing('auth.registration_company_id')
        ->has('companies', 1)->where('companies.0.id', $this->base['north']));
    $this->actingAs($this->officer)->put('/organizacion/grupo', ['enabled' => false, 'revision' => 1])->assertValid();
    $this->get('/evidencias')->assertInertia(fn (Page $p) => $p
        ->where('auth.corporateName', null)->where('auth.sgsiGroup', null));
});

it('activa el SGSI común, conserva su custodia al editar el nombre y vuelve al modo por empresa', function () {
    $url = '/organizacion/grupo';
    $group = ['name' => 'Consorcio del Faro', 'revision' => 0, 'shared_sgsi' => true,
        'registration_company_id' => $this->base['south']];
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->where('auth.sgsiGroup', null));
    $this->put($url, $group)->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p
        ->where('corporateGroup.registration_company_id', $this->base['south'])
        ->where('auth.sgsiGroup', 'Consorcio del Faro'));
    $this->put($url, ['name' => 'Grupo del Faro', 'revision' => 1])->assertValid();
    expect(CorporateGroup::sharedSgsi())
        ->toBe(['name' => 'Grupo del Faro', 'company_id' => $this->base['south']]);
    $this->actingAs($this->reader)->get('/evidencias')->assertInertia(fn (Page $p) => $p
        ->where('auth.corporateName', 'Grupo del Faro')
        ->where('auth.sgsiGroup', 'Grupo del Faro')->missing('auth.registration_company_id'));
    $this->actingAs($this->officer)->put($url, ['revision' => 2, 'shared_sgsi' => false] + $group)->assertValid();
    expect(CorporateGroup::sharedSgsi())->toBeNull();
    expect(DB::table('audit_events')->where('event', 'organization.group.updated')->count())->toBe(3);
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p
        ->where('corporateGroup.registration_company_id', null)->where('auth.sgsiGroup', null));
});

it('protege la configuración común ante cambios sin permiso, sin empresa o con revisión antigua', function () {
    $url = '/organizacion/grupo';
    $data = ['name' => 'Consorcio del Faro', 'revision' => 0, 'shared_sgsi' => true];
    $valid = $data + ['registration_company_id' => $this->base['north']];
    $this->actingAs($this->reader)->putJson($url, $valid)->assertForbidden();
    $this->actingAs($this->officer)->putJson($url, $data)->assertInvalid('registration_company_id');
    $this->putJson($url, $data + ['registration_company_id' => 999999])->assertInvalid('registration_company_id');
    $this->put($url, $valid)->assertValid();
    $this->putJson($url, ['shared_sgsi' => false] + $data)->assertInvalid('revision');
    $this->assertDatabaseHas('corporate_groups', ['registration_company_id' => $this->base['north'], 'revision' => 1]);
    expect(DB::table('audit_events')->where('event', 'organization.group.updated')->count())->toBe(1);
});

it('ofrece el acceso a la declaración en Empresas solo con gestión global de controles', function () {
    $this->reader->assignRole('tecnico');
    $grant = DB::table('privilege_requests')->insertGetId([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id,
        'resource' => 'control', 'action' => 'manage', 'company_id' => $this->base['north'],
        'status' => 'granted', 'starts_at' => now(), 'reason' => 'Gestión de alcance de prueba',
    ]);
    $this->actingAs($this->reader)->get('/organizacion?tab=empresas')->assertInertia(fn (Page $p) => $p
        ->where('canManageGroupScope', false)->missing('declarations'));
    DB::table('privilege_requests')->where('id', $grant)->update(['company_id' => null]);
    $this->get('/organizacion?tab=empresas')->assertInertia(fn (Page $p) => $p
        ->where('functional', false)->where('canManageGroupScope', true)->missing('declarations'));
});

it('mantiene el nombre actual del grupo independiente de sociedades y declaraciones', function () {
    $this->put('/organizacion/grupo', ['name' => 'Grupo inicial', 'revision' => 0])->assertValid();
    $this->post('/controles/declaraciones', [
        'group_name' => 'Grupo inicial', 'statement' => 'Servicios de infraestructura', 'company_ids' => [$this->base['north']],
    ])->assertValid();
    $this->put('/organizacion/grupo', ['name' => ' Grupo Cobalto ', 'revision' => 1, 'user_id' => $this->reader->id])
        ->assertRedirect()->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p->where('corporateGroup.name', 'Grupo Cobalto')
        ->where('corporateGroup.revision', 2));
    $this->get('/controles')->assertInertia(fn (Page $p) => $p->where('corporateName', 'Grupo Cobalto')
        ->has('declarations', 1)->where('declarations.0.group_name', 'Grupo inicial')->has('declarations.0.companies', 1));
    $this->putJson('/organizacion/grupo', ['name' => 'Otro nombre', 'revision' => 1])->assertInvalid('revision');
    $this->putJson('/organizacion/grupo', ['name' => '  ', 'revision' => 2])->assertInvalid('name');
    $this->actingAs($this->reader)->put('/organizacion/grupo', ['name' => 'Otro nombre', 'revision' => 2])->assertForbidden();
    $this->assertDatabaseCount('companies', 3);
    expect(DB::table('audit_events')->where('event', 'organization.group.updated')->latest('id')->value('user_id'))->toBe($this->officer->id);
});

it('admite nombres comerciales compartidos y conserva la identidad anterior sin inventar una razón social', function () {
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->where('rows.suppliers.0.name', 'Marca de origen')
        ->where('rows.suppliers.0.legal_name', null)->where('rows.suppliers.0.trade_name', null));
    $this->patch("/inventario/proveedores/{$this->base['supplier']}", [
        'legal_name' => 'Prestador de muestra SpA', 'trade_name' => 'Cobalto', 'revision' => 1,
    ])->assertRedirect()->assertValid();
    $this->get('/organizacion')->assertInertia(fn (Page $p) => $p
        ->where('resources.suppliers.0.name', 'Cobalto · Prestador de muestra SpA'));
    $this->post('/inventario/suppliers', ['legal_name' => 'Prestador distinto SA', 'trade_name' => 'Cobalto'])
        ->assertRedirect()->assertValid();
    $this->postJson('/inventario/suppliers', [])->assertInvalid('name');
    $this->patchJson("/inventario/proveedores/{$this->base['supplier']}", ['legal_name' => 'Otro', 'revision' => 1])
        ->assertInvalid('revision');
    $this->assertDatabaseCount('suppliers', 2)->assertDatabaseHas('suppliers', [
        'id' => $this->base['supplier'], 'name' => 'Marca de origen', 'legal_name' => 'Prestador de muestra SpA', 'trade_name' => 'Cobalto',
    ]);
    $this->assertDatabaseHas('audit_events', ['event' => 'supplier.identity.updated', 'user_id' => $this->officer->id]);
});

it('distingue las usuarias y la contratante, permite editar y cerrar un uso sin afectar el resto', function () {
    $this->post($this->base['url'], $this->request)->assertRedirect()->assertValid();
    $this->assertDatabaseCount('suppliers', 1)->assertDatabaseCount('contracts', 0)->assertDatabaseCount('supplier_services', 2);
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('supplierServices', 2)
        ->where('supplierServices.0.contracting_company_id', $this->base['payer'])->where('supplierServices.0.contracting_restricted', false)
        ->where('supplierServices.0.evaluation', null));
    $id = DB::table('supplier_services')->where('company_id', $this->base['north'])->sole()->id;
    $changes = ['revision' => 1, 'evaluation' => 'Revisión favorable', 'ends_on' => '2026-06-30'] + $this->request;
    unset($changes['company_ids']);
    $this->patch("{$this->base['url']}/$id", $changes)->assertRedirect()->assertValid();
    $this->assertDatabaseHas('supplier_services', ['company_id' => $this->base['north'], 'criticality' => 'Alta',
        'evaluation' => 'Revisión favorable', 'ends_on' => '2026-06-30', 'revision' => 2]);
    $this->assertDatabaseHas('supplier_services', ['company_id' => $this->base['south'], 'criticality' => 'Alta',
        'evaluation' => null, 'ends_on' => null, 'revision' => 1]);
    $this->patchJson("{$this->base['url']}/$id", ['revision' => 2, 'ends_on' => null] + $changes)->assertInvalid('ends_on');
    $this->post($this->base['url'], ['company_ids' => [$this->base['north']], 'starts_on' => '2026-07-01'] + $this->request)->assertValid();
    $this->assertDatabaseCount('supplier_services', 3);
    expect(DB::table('audit_events')->where('event', 'supplier.service.created')->count())->toBe(3);
    $this->assertDatabaseHas('audit_events', ['event' => 'supplier.service.updated', 'user_id' => $this->officer->id]);
});

it('admite servicios sin contrato ni vigencia confirmada y evita duplicados o altas parciales', function () {
    $this->post($this->base['url'], ['company_ids' => [$this->base['south']], 'service' => 'Soporte remoto', 'owner_position_id' => $this->position])
        ->assertRedirect()->assertValid();
    $this->assertDatabaseHas('supplier_services', ['contracting_company_id' => null, 'starts_on' => null, 'evaluation' => null]);
    $this->postJson($this->base['url'], ['service' => ' SOPORTE REMOTO '] + $this->request)->assertInvalid('service');
    $this->postJson($this->base['url'], ['company_ids' => [$this->base['north'], (string) $this->base['north']]] + $this->request)->assertInvalid('company_ids.0');
    $this->postJson($this->base['url'], ['ends_on' => '2025-01-01'] + $this->request)->assertInvalid('ends_on');
    $this->postJson($this->base['url'], ['owner_position_id' => 999999] + $this->request)->assertInvalid('owner_position_id');
    $this->assertDatabaseCount('supplier_services', 1);
});

it('restringe el acceso al uso autorizado sin revelar contratante, filiales ni cargos ajenos', function () {
    $this->post($this->base['url'], $this->request)->assertRedirect()->assertValid();
    $private = DB::table('positions')->insertGetId(['name' => 'Responsable privado']);
    DB::table('supplier_services')->where('company_id', $this->base['south'])->update(['owner_position_id' => $private]);
    DB::table('suppliers')->insert(['name' => 'Proveedor ajeno']);
    corporateInventoryGrant($this->reader, $this->base['north'], 'view');
    $this->actingAs($this->reader)->get('/inventario')->assertInertia(fn (Page $p) => $p
        ->has('rows.suppliers', 1)->has('positions', 1)->has('companies', 1)->has('supplierServices', 1)
        ->where('supplierServices.0.company_id', $this->base['north'])->where('supplierServices.0.contracting_company_id', null)
        ->where('supplierServices.0.contracting_restricted', true)
        ->where('positions.0.id', $this->position)->where('manageable', []));
    $this->patch("/inventario/proveedores/{$this->base['supplier']}", ['legal_name' => 'Cambio', 'revision' => 1])->assertForbidden();
    $this->post($this->base['url'], ['company_ids' => [$this->base['north']]] + $this->request)->assertForbidden();
    $this->travel(61)->minutes();
    $this->get('/inventario')->assertForbidden();
});

it('comprueba toda la selección, la visibilidad del proveedor y el ámbito al editar', function () {
    $this->post($this->base['url'], $this->request)->assertRedirect()->assertValid();
    $hidden = DB::table('suppliers')->insertGetId(['name' => 'Proveedor fuera de ámbito']);
    $own = DB::table('supplier_services')->where('company_id', $this->base['north'])->sole()->id;
    $foreign = DB::table('supplier_services')->where('company_id', $this->base['south'])->sole()->id;
    corporateInventoryGrant($this->reader, $this->base['north'], 'manage');
    $this->actingAs($this->reader);
    $extra = ['service' => 'Custodia', 'contracting_company_id' => null] + $this->request;
    $this->post($this->base['url'], $extra)->assertForbidden();
    $local = ['company_ids' => [$this->base['north']]] + $extra;
    $this->post($this->base['url'], ['contracting_company_id' => $this->base['payer']] + $local)->assertForbidden();
    $this->post("/inventario/proveedores/$hidden/servicios", $local)->assertForbidden();
    $this->post($this->base['url'], $local)->assertRedirect()->assertValid();
    $edit = ['service' => 'Soporte remoto', 'revision' => 1, 'evaluation' => 'En revisión', 'owner_position_id' => $this->position];
    $this->patch("{$this->base['url']}/$foreign", $edit)->assertForbidden();
    $this->patch("{$this->base['url']}/$own", ['contracting_company_id' => $this->base['payer']] + $edit)->assertForbidden();
    $this->patch("{$this->base['url']}/$own", $edit)->assertRedirect()->assertValid();
    $this->patchJson("{$this->base['url']}/$own", $edit)->assertInvalid('revision');
    $this->assertDatabaseHas('supplier_services', ['id' => $own, 'contracting_company_id' => $this->base['payer'], 'evaluation' => 'En revisión']);
    $this->assertDatabaseCount('supplier_services', 3);
});
