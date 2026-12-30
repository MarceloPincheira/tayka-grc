<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

it('guarda y permite corregir los datos comerciales de un cliente sin romper sus integraciones', function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $profile = [
        'name' => 'Cliente de ejercicio',
        'legal_name' => 'Servicios de Ejercicio SpA',
        'tax_id' => 'FICT-0023',
        'country' => 'Chile',
        'contact_name' => 'Contacto de ejercicio',
        'contact_email' => 'contacto@example.test',
        'contact_phone' => '+56 2 2000 0000',
    ];
    $this->post('/inventario/clients', $profile)->assertValid();
    $client = DB::table('clients')->where('name', $profile['name'])->sole();
    $this->assertDatabaseHas('clients', ['id' => $client->id] + $profile);

    $company = DB::table('companies')->insertGetId(['name' => 'Filial de ejercicio', 'country' => 'CL']);
    $service = DB::table('services')->insertGetId(['company_id' => $company, 'name' => 'Servicio de ejercicio']);
    $integration = DB::table('integrations')->insertGetId([
        'client_id' => $client->id, 'company_id' => $company, 'service_id' => $service, 'api' => 'API de ejercicio',
        'environment' => 'Pruebas', 'permissions' => 'Consulta', 'data' => 'Totales', 'operations' => 'Listar',
    ]);
    $response = $this->get('/inventario?tab=clients')->assertInertia(fn (Page $page) => $page
        ->where('rows.clients.0.contact_email', $profile['contact_email'])->has('rows.integrations', 1));
    $revision = $response->viewData('page')['props']['rows']['clients'][0]->edit_version;
    $url = '/inventario/clients/'.$client->id;

    $this->patch($url, ['edit_version' => $revision, 'fields' => ['contact_email' => 'incorrecto']])->assertInvalid('fields.contact_email');
    $this->patch($url, ['edit_version' => $revision, 'fields' => ['contact_email' => null, 'legal_name' => 'Razón actualizada']])->assertValid();
    $this->assertDatabaseHas('clients', ['id' => $client->id, 'contact_email' => null, 'legal_name' => 'Razón actualizada']);
    $this->assertDatabaseHas('integrations', ['id' => $integration, 'client_id' => $client->id]);
    $this->patch($url, ['edit_version' => $revision, 'fields' => ['contact_phone' => null]])->assertInvalid('edit_version');

    $audit = DB::table('audit_events')->where('object_type', 'clients')->where('object_id', (string) $client->id)
        ->whereIn('event', ['inventory.created', 'inventory.updated'])->get()->toJson();
    $this->assertStringContainsString('contact_email', $audit);
    foreach ([$profile['contact_email'], $profile['tax_id'], 'Razón actualizada'] as $value) {
        $this->assertStringNotContainsString($value, $audit);
    }
});

it('conserva el alta por nombre y oculta los datos nuevos en consultas con permiso de lectura', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($officer)->post('/inventario/clients', ['name' => 'Ficha anterior'])->assertValid();
    $client = DB::table('clients')->where('name', 'Ficha anterior')->sole();
    $page = $this->get('/inventario?tab=clients')->assertInertia(fn (Page $page) => $page
        ->where('rows.clients.0.legal_name', null))->viewData('page');
    $revision = $page['props']['rows']['clients'][0]->edit_version;
    $url = '/inventario/clients/'.$client->id;
    $this->patch($url, ['edit_version' => $revision, 'fields' => [
        'legal_name' => 'Entidad ficticia', 'tax_id' => 'FICT-2', 'contact_email' => 'privado@example.test',
    ]])->assertValid();

    $reader = User::factory()->create();
    DB::table('privilege_requests')->insert([
        'user_id' => $reader->id, 'requested_by' => $officer->id, 'action' => 'view', 'resource' => 'inventory',
        'status' => 'granted', 'reason' => 'Lectura de ejercicio', 'starts_at' => now()->subDay(),
    ]);
    $this->actingAs($reader)->get('/inventario?tab=clients')->assertInertia(fn (Page $page) => $page
        ->where('rows.clients.0', ['id' => $client->id, 'name' => 'Ficha anterior']));
    $this->patch($url, ['edit_version' => $revision, 'fields' => ['contact_email' => null]])->assertForbidden();
    $this->post('/inventario/clients', ['name' => 'Alta sin permiso'])->assertForbidden();
});
