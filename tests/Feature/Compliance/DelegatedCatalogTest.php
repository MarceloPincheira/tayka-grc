<?php

use App\Models\User;
use App\Workspace\Queries\NavigationQuery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->candidate = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Compañía A', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Compañía B', 'country' => 'PE']);
    $this->actingAs($this->candidate);
});

function grantCatalogOperation(User $user, string $code): int
{
    return DB::table('privilege_requests')->insertGetId([
        'user_id' => $user->id, 'requested_by' => test()->officer->id, 'action' => 'grant', 'resource' => 'permission', 'permission_code' => $code,
        'scope_kind' => 'G', 'status' => 'granted', 'starts_at' => now()->subMinute(), 'reason' => 'Operación del catálogo',
    ]);
}

it('expone cada operación de marcos de forma independiente sin convertir al lector en administrador', function (string $operation) {
    grantCatalogOperation($this->candidate, 'frameworks.view');
    if ($operation !== 'view') {
        grantCatalogOperation($this->candidate, 'frameworks.'.$operation);
    }
    expect(app(NavigationQuery::class)->forUser($this->candidate)['nav'])->toContain('/controles');
    $this->get('/controles')->assertInertia(function (Page $page) use ($operation) {
        $page->where('manage', false)->where('frameworkAccess.view', true)->where('benchmarkAccess.view', false)->has('companies', 2)->has('positions', 0);
        foreach (['import', 'catalog', 'map', 'scope', 'declaration', 'request', 'certify'] as $name) {
            $page->where('frameworkAccess.'.$name, $name === $operation);
        }
    });
    foreach (['catalog' => '/controles', 'map' => '/controles/correspondencias', 'scope' => '/controles/alcances'] as $name => $url) {
        if ($name !== $operation) {
            $this->postJson($url, [])->assertForbidden();
        }
    }
})->with(['view', 'catalog', 'scope', 'import', 'map', 'declaration', 'request', 'certify']);

it('restringe lectura y registro de benchmarks a la intersección entre empresas y activos visibles', function () {
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Activo permitido']);
    $other = DB::table('assets')->insertGetId(['company_id' => $this->other, 'name' => 'Activo fuera de alcance']);
    $row = ['technology' => 'Linux', 'profile' => 'L1', 'version' => '2', 'tested_on' => '2026-05-01', 'source' => 'Manual', 'result' => 'pass'];
    foreach ([$asset, $other] as $assetId) {
        $this->actingAs($this->officer)->post('/controles/benchmarks', ['asset_id' => $assetId] + $row)->assertValid();
    }
    $this->actingAs($this->candidate);
    rbacGrant($this->candidate, 'benchmarks.view', $this->company);
    expect(app(NavigationQuery::class)->forUser($this->candidate)['nav'])->toContain('/controles');
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('benchmarkAccess.view', true)->where('frameworkAccess.view', false)->has('benchmarks', 0)->has('editions', 0));
    grantCatalogOperation($this->candidate, 'assets.view');
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('companies', 1)->has('assets', 1)->has('benchmarks', 1)
        ->where('benchmarks.0.asset_id', $asset)->where('benchmarkAccess.record', false)->where('benchmarkAccess.import', false));
    $this->postJson('/controles/benchmarks', ['asset_id' => $asset] + $row)->assertForbidden();
    rbacGrant($this->candidate, 'benchmarks.record', $this->company);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('benchmarkAccess.record', true)->where('assets.0.recordable', true));
    $this->post('/controles/benchmarks', ['asset_id' => $asset] + $row)->assertRedirect()->assertValid();
    $this->postJson('/controles/benchmarks', ['asset_id' => $other] + $row)->assertForbidden();
    $this->postJson('/controles/benchmarks/excel')->assertForbidden();
    grantCatalogOperation($this->candidate, 'benchmarks.view');
    grantCatalogOperation($this->candidate, 'benchmarks.import');
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('benchmarkAccess.import', false));
    $this->postJson('/controles/benchmarks/excel')->assertForbidden();
    grantCatalogOperation($this->candidate, 'frameworks.view');
    grantCatalogOperation($this->candidate, 'frameworks.catalog');
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->where('benchmarkAccess.import', true)->has('benchmarks', 3));
    $book = new Spreadsheet;
    $book->getActiveSheet()->fromArray([['asset_id', ...array_keys($row)], [$asset, ...array_values($row)], [$other, ...array_values($row)]]);
    $file = UploadedFile::fake()->create('pruebas.xlsx');
    (new Xlsx($book))->save($file->getPathname());
    $this->post('/controles/benchmarks/excel', ['file' => $file])->assertForbidden();
    $this->assertDatabaseCount('benchmarks', 3);
});

it('exige gestión del catálogo y permiso de aplicar para importar desde intercambio', function () {
    foreach (['benchmarks.view', 'benchmarks.import', 'frameworks.view'] as $code) {
        grantCatalogOperation($this->candidate, $code);
    }
    foreach (['benchmarks.record', 'assets.view', 'exchange.preview'] as $code) {
        rbacGrant($this->candidate, $code, $this->company);
    }
    $path = "/intercambio/empresas/$this->company/benchmarks";
    $this->postJson($path)->assertForbidden();
    $catalog = grantCatalogOperation($this->candidate, 'frameworks.catalog');
    $this->postJson($path)->assertForbidden();
    rbacGrant($this->candidate, 'exchange.apply', $this->company);
    $this->postJson($path)->assertInvalid('file');
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page->where('canBenchmark', true));
    DB::table('privilege_requests')->where('id', $catalog)->update(['status' => 'revoked']);
    $this->postJson($path)->assertForbidden();
    $this->get('/intercambio')->assertInertia(fn (Page $page) => $page->where('canBenchmark', false));
});
