<?php

use App\Assistance\Models\IntakeBatch;
use App\Assistance\Queries\MetadataQuery;
use App\Assistance\Services\IntakeRecords;
use App\Exchange\Queries\ExportQuery;
use App\Identity\Queries\PendingResponsibilities;
use App\Identity\Queries\PositionVacancies;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->company = DB::table('companies')->insertGetId(['name' => 'Empresa de prueba A', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Empresa de prueba B', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Cargo de prueba']);
    $this->body = [
        'regulation' => 'Norma de prueba', 'article' => 'Artículo A', 'duty' => 'Revisar',
        'owner_position_id' => $this->position, 'valid_from' => today()->toDateString(),
        'valid_until' => today()->addMonth()->toDateString(), 'status' => 'pending',
    ];
    $this->base = ['author_id' => $this->officer->id] + $this->body;
});

it('incorpora obligaciones sin decisión usando únicamente la empresa del lote', function () {
    $records = app(IntakeRecords::class);
    $batch = new IntakeBatch;
    $batch->company_id = $this->company;
    $row = ['module' => 'legal_obligations', 'values' => $this->body, 'target' => null];
    expect($records->error($this->officer, $this->company, 'legal_obligations', $this->body, null))->toBeNull();
    $id = $records->write($this->officer, $batch, $row);
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'company_id' => $this->company, 'decision_id' => null]);
    expect($records->scoped('legal_obligations', $this->other)->find($id))->toBeNull();
    $reader = User::factory()->create();
    rbacGrant($reader, 'legal.view', $this->company);
    expect(fn () => $records->write($reader, $batch, $row))->toThrow(HttpException::class);
    $this->assertDatabaseCount('legal_obligations', 1);
});

it('mantiene las obligaciones históricas sin conceder su lectura por ver el control', function () {
    $control = DB::table('controls')->insertGetId(['code' => 'A-1', 'name' => 'Medida de ensayo']);
    $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => 'annex', 'edition' => '2025']);
    $scope = DB::table('control_scopes')->insertGetId(['company_id' => $this->company, 'service' => 'Operación', 'period_from' => today(), 'period_until' => today()->addMonth(), 'processes' => 'A', 'stakeholders' => 'B', 'needs' => 'C']);
    $decision = DB::table('control_decisions')->insertGetId(['scope_id' => $scope, 'control_id' => $control, 'edition_id' => $edition, 'applicable' => true, 'justification' => 'Prueba', 'created_at' => now(), 'author_id' => $this->officer->id]);
    $id = DB::table('legal_obligations')->insertGetId(['decision_id' => $decision] + $this->base);
    $reader = User::factory()->create();
    rbacGrant($reader, 'control.view', $this->company);
    $read = fn () => app(MetadataQuery::class)->read($reader, ['module' => 'legal'], ['restricted'])['items'];
    expect($read())->toBeEmpty();
    rbacGrant($reader, 'legal.view', $this->company);
    expect(array_column($read(), 'company_id', 'id'))->toBe([$id => $this->company]);
    $records = app(IntakeRecords::class);
    expect($records->scoped('legal_obligations', $this->company)->find($id))->not->toBeNull()
        ->and($records->error($this->officer, $this->other, 'legal_obligations', ['decision_id' => $decision] + $this->body, null))->not->toBeNull();
    [, $rows] = app(ExportQuery::class)->export($reader, $this->company, 'legal', null);
    expect(collect($rows)->pluck('code')->all())->toBe(['A-1']);
    $legalReader = User::factory()->create();
    rbacGrant($legalReader, 'legal.view', $this->company);
    [, $legalRows] = app(ExportQuery::class)->export($legalReader, $this->company, 'legal', null);
    expect(collect($legalRows)->pluck('regulation')->all())->toBe(['Norma de prueba']);
});

it('restringe la actualización importada a la sociedad del lote incluso con privilegios en todo el grupo', function () {
    $records = app(IntakeRecords::class);
    $batch = new IntakeBatch;
    $batch->company_id = $this->company;
    $law = ['batch_id' => (string) Str::uuid()] + $this->base;
    $id = DB::table('legal_obligations')->insertGetId(['company_id' => $this->company] + $law);
    $other = DB::table('legal_obligations')->insertGetId(['company_id' => $this->other] + $law);
    $retired = DB::table('legal_obligations')->insertGetId(['company_id' => $this->company, 'withdrawn_at' => now()] + $this->base);
    $row = ['module' => 'legal_obligations', 'values' => ['article' => 'Artículo B'] + $this->body];
    $records->write($this->officer, $batch, ['target' => $id] + $row);
    $this->assertDatabaseHas('legal_obligations', ['id' => $id, 'article' => 'Artículo B']);
    foreach ([$other, $retired] as $target) {
        expect(fn () => $records->write($this->officer, $batch, ['target' => $target] + $row))->toThrow(HttpException::class);
    }
    $this->assertDatabaseHas('legal_obligations', ['id' => $other, 'article' => 'Artículo A', 'withdrawn_at' => null]);
    $this->assertDatabaseCount('legal_obligations', 3);
});

it('filtra metadatos y exportaciones legales por permiso de lectura, empresa y retirada', function () {
    $id = DB::table('legal_obligations')->insertGetId(['company_id' => $this->company] + $this->base);
    DB::table('legal_obligations')->insert(['company_id' => $this->other, 'regulation' => 'Otra norma'] + $this->base);
    DB::table('legal_obligations')->insert(['company_id' => $this->company, 'withdrawn_at' => now()] + $this->base);
    $reader = User::factory()->create();
    rbacGrant($reader, 'legal.view', $this->company);
    rbacGrant($reader, 'control.view', $this->other);
    $read = fn (?int $company) => app(MetadataQuery::class)->read($reader, ['module' => 'legal', 'company' => $company], ['restricted'])['items'];
    expect(array_column($read(null), 'company_id', 'id'))->toBe([$id => $this->company])
        ->and(array_column($read($this->company), 'id'))->toBe([$id])
        ->and($read($this->other))->toBeEmpty();
    [, $records] = app(ExportQuery::class)->export($reader, $this->company, 'legal', null);
    expect(collect($records)->pluck('regulation')->all())->toBe(['Norma de prueba'])
        ->and(collect($records)->pluck('code')->all())->toBe([null]);
    [, $denied] = app(ExportQuery::class)->export($reader, $this->other, 'legal', null);
    expect($denied)->toBeEmpty();
});

it('incluye vacantes y responsabilidades vigentes de normas sin control y omite retiradas y vencidas', function () {
    $legacy = ['owner_id' => $this->officer->id, 'owner_position_id' => null] + $this->base;
    $id = DB::table('legal_obligations')->insertGetId(['company_id' => $this->company] + $legacy);
    DB::table('legal_obligations')->insert(['company_id' => $this->company] + $this->base);
    foreach ([['withdrawn_at' => now()], ['valid_from' => today()->subDays(2), 'valid_until' => today()->subDay()]] as $inactive) {
        foreach ([$legacy, $this->base] as $law) {
            DB::table('legal_obligations')->insert(['company_id' => $this->other] + $inactive + $law);
        }
    }
    expect(PositionVacancies::get()->pluck('company_id')->all())->toBe([$this->company])
        ->and(app(PendingResponsibilities::class)->get(collect())->pluck('id')->all())->toBe([$id]);
});
