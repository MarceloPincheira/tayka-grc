<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->candidate = User::factory()->create();
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->request = ['user_id' => $this->candidate->id, 'requested_by' => $this->officer->id,
        'resource' => 'evidence', 'action' => 'view', 'status' => 'granted', 'starts_at' => now()->subHour(),
        'reason' => 'Motivo reservado de prueba'];
});

it('compara por páginas sin cambiar concesiones vigentes ni bloquear las vencidas', function () {
    foreach (['evidence', 'control', 'document'] as $resource) {
        DB::table('privilege_requests')->insert(['resource' => $resource] + $this->request);
    }
    DB::table('privilege_requests')->insert(['resource' => 'inventory', 'resource_id' => 53, 'ends_at' => now()->subMinute()] + $this->request);
    $before = DB::table('privilege_requests')->orderBy('id')->get()->toJson();
    $this->artisan('tayka:verificar-rbac --lote=2')->expectsOutputToContain('paginas=2 concesiones=3 discrepancias=0')->assertSuccessful();
    expect(DB::table('privilege_requests')->orderBy('id')->get()->toJson())->toBe($before);
});

it('bloquea la activación por alcance ambiguo sin imprimir contenido de negocio', function () {
    DB::table('privilege_requests')->insert($this->request);
    $id = DB::table('privilege_requests')->insertGetId(['resource' => 'inventory', 'resource_id' => 53] + $this->request);
    $this->artisan('tayka:verificar-rbac --lote=1')->expectsOutputToContain("id=$id operacion=inventory.view ambito=R empresa=0 objeto=53 canal=referencia")
        ->doesntExpectOutputToContain($this->request['reason'])->doesntExpectOutputToContain($this->candidate->email)
        ->expectsOutputToContain('paginas=2 concesiones=2 discrepancias=1')->assertFailed();
});

it('detecta permisos directos sin procedencia, trámites históricos y plantillas incompletas', function () {
    $this->candidate->givePermissionTo(Permission::create(['name' => 'dato-reservado']));
    DB::table('privilege_requests')->insert(['status' => 'pending'] + $this->request);
    $version = DB::table('permission_profile_versions')->orderBy('id')->value('id');
    DB::table('permission_profile_items')->where('profile_version_id', $version)->delete();
    $this->artisan('tayka:verificar-rbac')->expectsOutputToContain('canal=plantilla')
        ->expectsOutputToContain('canal=spatie')->expectsOutputToContain('canal=tramite')
        ->doesntExpectOutputToContain('dato-reservado')->assertFailed();
});

it('rechaza un lote inválido en vez de omitir las comprobaciones', function () {
    $this->artisan('tayka:verificar-rbac --lote=0')->assertExitCode(2);
});

it('conserva lecturas históricas por tipo de inventario y expedientes de una actividad de tratamiento', function () {
    $company = DB::table('companies')->insertGetId(['name' => 'Empresa sintética', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'Responsable de prueba']);
    $record = ['company_id' => $company, 'owner_position_id' => $position, 'name' => 'Registro ficticio'];
    $activity = DB::table('processing_activities')->insertGetId($record);
    $service = DB::table('services')->insertGetId($record);
    DB::table('privilege_requests')->insert(['resource' => 'privacy_cases', 'resource_id' => $activity, 'company_id' => $company] + $this->request);
    DB::table('privilege_requests')->insert(['resource' => 'inventory', 'inventory_type' => 'services', 'resource_id' => $service, 'company_id' => $company] + $this->request);
    $this->artisan('tayka:verificar-rbac')->expectsOutputToContain('paginas=1 concesiones=2 discrepancias=0')->assertSuccessful();
});
