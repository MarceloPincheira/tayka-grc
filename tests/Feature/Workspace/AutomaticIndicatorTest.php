<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

it('calcula el indicador con el período y la empresa indicados y conserva su procedencia', function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $company = DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL']);
    $other = DB::table('companies')->insertGetId(['name' => 'Otra filial de prueba', 'country' => 'CL']);
    foreach ([
        [$company, '2024-03-01 00:00:00'],
        [$company, '2024-03-31 23:59:59'],
        [$company, '2024-04-01 00:00:00'],
        [$other, '2024-03-15 12:00:00'],
    ] as $index => [$companyId, $date]) {
        $service = DB::table('services')->insertGetId(['company_id' => $companyId, 'name' => "Servicio de prueba $index"]);
        DB::table('incidents')->insert([
            'company_id' => $companyId, 'service_id' => $service, 'name' => "Incidente de prueba $index",
            'occurred_at' => $date, 'severity' => 'alta', 'measures' => 'Registro de prueba', 'versions' => '[]',
        ]);
    }

    $indicator = ['company_id' => $company, 'name' => 'Incidentes de ejercicio', 'kind' => 'KRI', 'metric' => 'incidents'];
    $this->post('/indicadores', $indicator)->assertValid();
    $id = DB::table('indicators')->where('name', $indicator['name'])->sole()->id;
    $period = ['period_from' => '2024-03-01', 'period' => '2024-03-31'];
    $this->post("/indicadores/$id/mediciones", $period + ['value' => 999])->assertInvalid('value');
    $this->post("/indicadores/$id/mediciones", $period)->assertValid();
    $this->post("/indicadores/$id/mediciones", $period)->assertInvalid('period');
    $this->post("/indicadores/$id/mediciones", ['period_from' => '2024-05-01', 'period' => '2024-05-31'])->assertValid();
    $this->assertDatabaseHas('measurements', ['indicator_id' => $id, 'value' => 2, 'metric' => 'incidents'] + $period);
    $this->assertDatabaseHas('measurements', ['indicator_id' => $id, 'period' => '2024-05-31', 'value' => 0]);
    $this->post("/indicadores/$id", ['metric' => null, 'unit' => 'incidentes'] + $indicator)->assertInvalid('metric');
    $this->get('/?view=indicadores')->assertInertia(fn (Page $page) => $page
        ->where('indicators.0.metric', 'incidents')->where('indicators.0.unit', 'incidentes')
        ->where('indicators.0.history.1.period_from', '2024-03-01')
        ->where('indicators.0.history.1.metric', 'incidents'));
});

it('exige acceso de lectura a la empresa en el módulo de origen', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $manager = User::factory()->create();
    $company = DB::table('companies')->insertGetId(['name' => 'Filial experimental', 'country' => 'CL']);
    $fields = ['company_id' => $company, 'name' => 'Incidentes de ejercicio', 'kind' => 'KRI', 'metric' => 'incidents', 'unit' => 'incidentes'];
    $this->actingAs($officer)->post('/indicadores', $fields)->assertValid();
    $id = DB::table('indicators')->where('name', $fields['name'])->sole()->id;
    DB::table('privilege_requests')->insert([
        'user_id' => $manager->id, 'requested_by' => $officer->id, 'company_id' => $company,
        'action' => 'manage', 'resource' => 'dashboard', 'status' => 'granted',
        'reason' => 'Gestión de ejercicio', 'starts_at' => now()->subDay(),
    ]);
    $this->actingAs($manager)->post('/indicadores', ['name' => 'Otra medición'] + $fields)->assertForbidden();
    $this->post("/indicadores/$id/mediciones", ['period_from' => '2024-03-01', 'period' => '2024-03-31'])->assertForbidden();
    $this->assertDatabaseCount('measurements', 0);
});
