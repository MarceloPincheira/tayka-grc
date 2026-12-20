<?php

use App\Models\User;
use App\Workspace\InventoryQuery;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Norte', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'CL']);
    $this->base = ['company_id' => $this->company, 'owner_id' => $this->officer->id];
    $this->request = ['user_id' => $this->reader->id, 'action' => 'view', 'resource' => 'inventory',
        'company_id' => $this->company, 'reason' => 'Revisión de un registro individual', 'ends_at' => now()->addHour()->toDateTimeString()];
});

it('restringe la lectura al tipo, empresa y registro y oculta nombres, responsables y vínculos ajenos', function () {
    $asset = DB::table('assets')->insertGetId($this->base + ['name' => 'Información de pagos', 'kind' => 'Información']);
    $private = User::factory()->create();
    DB::table('services')->insert(['id' => $asset, 'company_id' => $this->company, 'name' => 'Servicio ajeno', 'owner_id' => $private->id]);
    DB::table('processes')->insert(['id' => $asset, 'company_id' => $this->other, 'name' => 'Proceso ajeno']);
    DB::table('assets')->insert($this->base + ['name' => 'Otro activo']);
    $link = ['source' => "assets:$asset", 'target' => "services:$asset", 'reason' => 'Depende del servicio ajeno'];
    $this->post('/inventario/dependencias', $link)->assertValid();
    $grant = ['resource_id' => $asset] + $this->request;
    $this->postJson('/accesos', $grant)->assertInvalid('inventory_type');
    $this->postJson('/accesos', ['inventory_type' => 'assets', 'company_id' => $this->other] + $grant)->assertInvalid('inventory_type');
    $this->postJson('/accesos', ['inventory_type' => 'assets', 'action' => 'manage'] + $grant)->assertInvalid('inventory_type');
    $this->post('/accesos', ['inventory_type' => 'assets'] + $grant)->assertValid();
    $id = DB::table('privilege_requests')->sole()->id;
    $this->post("/accesos/$id/aprobar")->assertValid();
    $this->actingAs($this->reader)->get("/inventario?impact=assets:$asset")->assertInertia(fn (Page $p) => $p
        ->has('rows.assets', 1)->has('rows.processes', 0)->has('rows.services', 0)->has('companies', 1)->has('actors', 1)
        ->where('actors.0.id', $this->officer->id)->where('manageable', [])->where('edges', [])->where('impact', []));
    $this->get("/inventario?impact=services:$asset")->assertNotFound();
    $this->post('/inventario/dependencias', $link)->assertForbidden();
    $this->get('/accesos')->assertInertia(fn (Page $p) => $p->has('companies', 1)->where('companies.0.name', 'Norte')
        ->where('requests.0.inventory_type', 'assets')->missing('requests.0.requested_by'));
    expect($this->reader->allows('view', 'inventory', $asset, $this->company))->toBeTrue()
        ->and($this->reader->allows('view', 'inventory', null, $this->company))->toBeFalse()
        ->and(InventoryQuery::visible($this->reader, 'services')->exists())->toBeFalse();
    DB::table('privilege_requests')->where('id', $id)->update(['inventory_type' => null]);
    $this->get('/inventario')->assertForbidden();
    expect($this->reader->allows('view', 'inventory', $asset, $this->company))->toBeFalse();
    DB::table('privilege_requests')->where('id', $id)->update(['inventory_type' => 'services']);
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('rows.assets', 0)->has('rows.services', 1));
    $this->travel(61)->minutes();
    $this->get('/inventario')->assertForbidden();
});

it('conserva cada evaluación por filial y recorre el contrato al servicio y proceso con responsable y vigencia', function () {
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor común']);
    $service = DB::table('services')->insertGetId($this->base + ['name' => 'Atención']);
    $process = DB::table('processes')->insertGetId($this->base + ['name' => 'Soporte']);
    $this->post('/inventario/dependencias', ['source' => "services:$service", 'target' => "processes:$process", 'reason' => 'Recibe llamadas'])->assertValid();
    $contract = ['supplier_id' => $supplier, 'service' => 'Telefonía', 'starts_on' => '2025-01-01', 'criticality' => 'Alta'];
    $other = ['company_id' => $this->other, 'owner_id' => $this->reader->id, 'evaluation' => 'Requiere seguimiento'] + $contract;
    $this->postJson('/inventario/contracts', $other + ['service_id' => $service])->assertInvalid('service_id');
    $this->post('/inventario/contracts', $this->base + $contract + ['service_id' => $service, 'evaluation' => 'Aprobado'])->assertValid();
    $id = DB::table('contracts')->sole()->id;
    $this->post('/inventario/contracts', $other)->assertValid();
    $this->post("/contratos/$id/terminar", ['ends_on' => '2025-02-01'])->assertValid();
    $this->assertDatabaseHas('contracts', $other + ['ends_on' => null]);
    $this->post('/accesos', $this->request)->assertValid();
    $this->post('/accesos/'.DB::table('privilege_requests')->sole()->id.'/aprobar')->assertValid();
    $this->actingAs($this->reader)->get("/inventario?impact=suppliers:$supplier")->assertInertia(fn (Page $p) => $p
        ->has('rows.contracts', 1)->where('rows.contracts.0.evaluation', 'Aprobado')
        ->where("nodes.services:$service.owner_id", $this->officer->id)->has('impact', 3)
        ->where('impact.2.name', 'Soporte')->where('impact.2.path.1', 'Telefonía · Servicio del contrato finalizado'));
    $this->post("/contratos/$id/terminar", ['ends_on' => '2025-01-02'])->assertForbidden();
});

it('muestra la integración aprobada sin publicar el servicio ni las demás integraciones del cliente', function () {
    $client = DB::table('clients')->insertGetId(['name' => 'Cliente común']);
    $service = DB::table('services')->insertGetId($this->base + ['name' => 'Servicio confidencial']);
    $data = ['company_id' => $this->company, 'client_id' => $client, 'service_id' => $service,
        'api' => 'Informes', 'permissions' => 'Lectura restringida', 'operations' => 'Listar', 'data' => 'Cifras de actividad'];
    $this->post('/inventario/integrations', ['environment' => 'Piloto'] + $data)->assertValid();
    $id = DB::table('integrations')->sole()->id;
    $this->post('/inventario/integrations', ['environment' => 'Producción'] + $data)->assertValid();
    $this->post('/accesos', ['inventory_type' => 'integrations', 'resource_id' => $id] + $this->request)->assertValid();
    $this->post('/accesos/'.DB::table('privilege_requests')->sole()->id.'/aprobar')->assertValid();
    $this->actingAs($this->reader)->get("/inventario?impact=clients:$client")->assertInertia(fn (Page $p) => $p
        ->has('rows.integrations', 1)->where('rows.integrations.0.environment', 'Piloto')->where('rows.integrations.0.data', 'Cifras de actividad')
        ->where('rows.integrations.0.operations', 'Listar')->where('rows.integrations.0.permissions', 'Lectura restringida')
        ->where('rows.integrations.0.service_id', null)->has('impact', 1)->has('rows.services', 0)->has('actors', 0));
    expect(DB::table('audit_events')->where('event', 'inventory.created')->get()->toJson())->not->toContain('Cifras de actividad', 'Lectura restringida');
});

it('limita los responsables a cuentas internas activas y bloquea opciones de arranque y certificación', function () {
    $bootstrap = User::factory()->create()->assignRole('arranque');
    $auditor = User::factory()->create();
    $inactive = User::factory()->create(['active' => false]);
    $audit = DB::table('audits')->insertGetId(['company_id' => $this->company, 'name' => 'Certificación', 'starts_on' => today(), 'ends_on' => today()->addWeek(), 'versions' => '[]']);
    DB::table('audit_readers')->insert(['audit_id' => $audit, 'user_id' => $auditor->id]);
    foreach ([$bootstrap, $auditor, $inactive] as $user) {
        $this->postJson('/inventario/services', ['name' => 'Tesorería', 'owner_id' => $user->id] + $this->base)->assertInvalid('owner_id');
    }
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->has('eligible', 2)->has('actors', 2));
    $this->assertDatabaseCount('services', 0);
});

it('retira la referencia y el título de la evidencia contractual al caducar el permiso documental', function () {
    $supplier = DB::table('suppliers')->insertGetId(['name' => 'Proveedor de datos']);
    $doc = DB::table('documents')->insertGetId(['company_id' => $this->company, 'title' => 'Informe', 'kind' => 'procedure']);
    $version = DB::table('document_versions')->insertGetId([
        'document_id' => $doc, 'company_id' => $this->company, 'number' => 1, 'title' => 'Informe reservado',
        'author_id' => $this->officer->id, 'created_at' => now(), 'confirmed_at' => now(), 'published_at' => now(),
        'object_key' => 'referencia-de-prueba', 'sha256' => str_repeat('0', 64), 'bytes' => 1, 'mime' => 'application/pdf',
        'status' => 'published', 'valid_from' => today(), 'valid_until' => today()->addWeek(),
    ]);
    $contract = ['supplier_id' => $supplier, 'service' => 'Procesamiento', 'starts_on' => '2025-01-01',
        'evaluation' => 'Aprobado', 'criticality' => 'Alta', 'document_version_id' => $version] + $this->base;
    $this->post('/inventario/contracts', $contract)->assertValid()->assertRedirect();
    $this->post('/accesos', ['inventory_type' => 'contracts', 'resource_id' => DB::table('contracts')->sole()->id] + $this->request)->assertValid();
    $this->post('/accesos/'.DB::table('privilege_requests')->sole()->id.'/aprobar')->assertValid();
    $this->post('/accesos', ['resource' => 'document', 'resource_id' => $doc, 'ends_at' => now()->addMinute()->toDateTimeString()] + $this->request)->assertValid();
    $this->post('/accesos/'.DB::table('privilege_requests')->max('id').'/aprobar')->assertValid();
    $this->actingAs($this->reader)->get('/inventario')->assertInertia(fn (Page $p) => $p
        ->has('versions', 1)->where('versions.0.name', 'Informe reservado · v1')->missing('versions.0.object_key')
        ->where('rows.contracts.0.document_version_id', $version));
    $this->travel(2)->minutes();
    $this->get('/inventario')->assertInertia(fn (Page $p) => $p->where('versions', [])->where('rows.contracts.0.document_version_id', null));
    $this->assertDatabaseHas('contracts', $contract);
});
