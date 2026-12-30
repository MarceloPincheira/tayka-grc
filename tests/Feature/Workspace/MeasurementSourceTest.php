<?php

use App\Models\User;
use App\Workspace\Models\Indicator;
use App\Workspace\Queries\IndicatorMetric;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Empresa de ensayo', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Otra empresa de ensayo', 'country' => 'CL']);
});

/** @return array{Indicator, string, array{period_from: string, period: string}} */
function sourceIndicator(int $company, IndicatorMetric $metric = IndicatorMetric::Incidents): array
{
    $indicator = Indicator::create([
        'company_id' => $company, 'name' => 'Indicador de ensayo', 'kind' => 'KRI',
        'metric' => $metric->value, 'unit' => $metric->unit(),
    ]);

    return [$indicator, "/indicadores/$indicator->id/mediciones", ['period_from' => '2024-03-01', 'period' => '2024-03-31']];
}

it('pagina solo los incidentes del período guardado y conserva el valor si la fuente cambia', function () {
    [$indicator, $url, $period] = sourceIndicator($this->company);
    $insert = function (int $company, string $date) {
        $service = DB::table('services')->insertGetId(['company_id' => $company, 'name' => 'Servicio de ensayo '.$date]);

        return DB::table('incidents')->insertGetId([
            'company_id' => $company, 'service_id' => $service, 'name' => 'Incidente de prueba',
            'occurred_at' => $date, 'severity' => 'alta', 'measures' => 'Registro privado', 'versions' => '[]',
        ]);
    };
    $first = $insert($this->company, '2024-03-01 00:00:00');
    $insert($this->other, '2024-03-12 15:00:00');
    $insert($this->company, '2024-04-01 00:00:00');
    $this->post($url, $period)->assertValid();
    $measurement = $indicator->history()->sole();
    $path = "$url/$measurement->id/origen";
    $this->getJson($path.'?company_id='.$this->other.'&period=2024-04-01')->assertOk()
        ->assertJsonPath('total', 1)->assertJsonPath('rows.0.id', $first)
        ->assertJsonPath('rows.0.href', "/incidentes?id=$first")->assertJsonMissingPath('rows.0.measures');
    foreach (range(1, 9) as $day) {
        $insert($this->company, "2024-03-1$day 10:00:00");
    }
    $last = $insert($this->company, '2024-03-31 23:59:59');
    $this->getJson($path)->assertOk()->assertJsonPath('total', 11)->assertJsonCount(10, 'rows')
        ->assertJsonPath('rows.0.id', $last)->assertJsonPath('pages', 2);
    $this->getJson($path.'?page=2')->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.id', $first);
    $this->getJson($path.'?page=-1')->assertUnprocessable();
    expect((int) $measurement->refresh()->value)->toBe(1);
});

it('identifica las lecturas y la versión sin entregar constancias o datos de otras empresas', function () {
    [$indicator, $url, $period] = sourceIndicator($this->company, IndicatorMetric::Readings);
    foreach ([[$this->other, '2024-03-12'], [$this->company, '2024-04-01'], [$this->company, '2024-03-31']] as [$company, $date]) {
        $doc = DB::table('documents')->insertGetId(['company_id' => $company, 'title' => "Política $date", 'kind' => 'policy']);
        $version = DB::table('document_versions')->insertGetId([
            'company_id' => $company, 'document_id' => $doc, 'author_id' => $this->officer->id,
            'title' => "Política $date", 'number' => 1, 'status' => 'published', 'object_key' => "compliance/ensayo-$doc",
            'sha256' => hash('sha256', 'abc'), 'bytes' => 3, 'mime' => 'text/plain', 'valid_from' => '2024-01-01',
            'valid_until' => '2024-12-31', 'created_at' => now(), 'confirmed_at' => now(), 'published_at' => now(),
        ]);
        $reading = DB::table('document_readings')->insertGetId([
            'version_id' => $version, 'user_id' => $this->officer->id, 'author_id' => $this->officer->id,
            'read_on' => $date, 'created_at' => now(), 'proof' => 'Constancia privada',
        ]);
    }
    $second = DB::table('document_readings')->insertGetId([
        'version_id' => $version, 'user_id' => User::factory()->create()->id, 'author_id' => $this->officer->id,
        'read_on' => '2024-03-31', 'created_at' => now(), 'proof' => 'Segunda constancia privada',
    ]);
    $this->post($url, $period)->assertValid();
    $id = $indicator->history()->sole()->id;
    $response = $this->getJson("$url/$id/origen")->assertOk()->assertJsonCount(2, 'rows')
        ->assertJsonPath('rows.0.id', $second)->assertJsonPath('rows.1.id', $reading)
        ->assertJsonPath('rows.0.date', '2024-03-31')->assertJsonPath('rows.1.date', '2024-03-31')
        ->assertJsonPath('rows.0.href', "/evidencias?view=documentos&version_id=$version")
        ->assertJsonPath('rows.1.href', "/evidencias?view=documentos&version_id=$version")
        ->assertJsonMissingPath('rows.0.proof')->assertJsonMissingPath('rows.0.user_id');
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();

    $reader = User::factory()->create();
    $this->actingAs($reader);
    $grant = fn (string $resource, string $action, ?int $record = null) => DB::table('privilege_requests')->insertGetId([
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'company_id' => $this->company,
        'action' => $action, 'resource' => $resource, 'resource_id' => $record, 'status' => 'granted',
        'reason' => 'Consulta documental de ensayo', 'starts_at' => now()->subDay(),
    ]);
    $grant('dashboard', 'view');
    $grant('document', 'view');
    $this->getJson("$url/$id/origen")->assertForbidden();
    $grant('document', 'manage', $doc);
    $this->getJson("$url/$id/origen")->assertForbidden();
    $this->get('/?view=indicadores')->assertInertia(fn (Page $page) => $page
        ->where('indicators.0.can_view_source', false));
    $access = $grant('document', 'manage');
    $this->getJson("$url/$id/origen")->assertOk()->assertJsonPath('rows.0.id', $second);
    $this->get($response->json('rows.0.href'))->assertInertia(fn (Page $page) => $page
        ->where("history.$version", fn ($events) => $events->pluck('id')->sort()->values()->all() === [$reading, $second]));
    DB::table('privilege_requests')->where('id', $access)->update(['ends_at' => now()->subHour()]);
    $this->getJson("$url/$id/origen")->assertForbidden();
});

it('revalida los permisos de panel y fuente en la misma empresa incluso para resultados vacíos', function () {
    [$indicator, $url, $period] = sourceIndicator($this->company);
    $this->post($url, $period)->assertValid();
    $id = $indicator->history()->sole()->id;
    $path = "$url/$id/origen";
    $reader = User::factory()->create();
    $this->actingAs($reader);
    $grant = fn (string $resource, int $company) => DB::table('privilege_requests')->insertGetId([
        'user_id' => $reader->id, 'requested_by' => $this->officer->id, 'company_id' => $company,
        'action' => 'view', 'resource' => $resource, 'status' => 'granted',
        'reason' => 'Consulta de ensayo', 'starts_at' => now()->subDay(),
    ]);
    $grant('incidents', $this->other);
    $grant('dashboard', $this->company);
    $this->getJson($path)->assertForbidden();
    $access = $grant('incidents', $this->company);
    $this->get('/?view=indicadores')->assertInertia(fn (Page $page) => $page
        ->where('indicators.0.can_view_source', true)->where('indicators.0.editable', false)
        ->where('indicators.0.history.0.id', $id));
    $this->getJson($path)->assertOk()->assertJsonPath('total', 0)->assertJsonCount(0, 'rows');
    DB::table('privilege_requests')->where('id', $access)->update(['ends_at' => now()->subHour()]);
    $this->getJson($path)->assertForbidden();
    $grant('incidents', $this->company);
    DB::table('privilege_requests')->where('resource', 'dashboard')->update(['ends_at' => now()->subHour()]);
    $this->getJson($path)->assertForbidden();
});

it('rechaza mediciones manuales y números de mediciones de otro indicador', function () {
    [, $url] = sourceIndicator($this->company);
    $manual = Indicator::create([
        'company_id' => $this->company, 'name' => 'Tiempo de ensayo', 'kind' => 'KPI', 'unit' => 'días',
    ]);
    $id = $manual->history()->create(['period' => '2024-03-31', 'value' => 3, 'user_id' => $this->officer->id])->id;
    $this->getJson("/indicadores/$manual->id/mediciones/$id/origen")->assertNotFound();
    $this->getJson("$url/$id/origen")->assertNotFound();
});
