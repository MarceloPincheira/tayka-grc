<?php

use App\Compliance\Services\IsoCatalog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\IsoExamples;

// Huella independiente calculada con json.dumps de Python sobre los datos ficticios de este archivo.
const ISO_SYNTHETIC_SHA = '9f669e0beffb9482e69d6d7a436505efe6748215beab0e7962c5b1942ef9cae8';

/** @return array{schema: int, sha27001: string, sha27002: string, entries: list<array<string, int|string|null>>} */
function syntheticIsoBatch(): array
{
    $entries = [];
    foreach (IsoExamples::codes() as $code) {
        $annex = str_starts_with($code, 'A.');
        $entries[] = [
            'code' => $code, 'name' => "Ejemplo $code", 'framework' => $annex ? 'annex' : 'requirement',
            'section' => 'Familia sintética', 'statement' => "Prueba privada / $code\u{2028}Fin",
            'page' => $annex ? 19 : 8, 'end_page' => $annex ? 28 : 18,
            'guide_title' => $annex ? "Guía $code" : null,
            'purpose' => $annex ? "Propósito $code" : null,
            'guidance' => $annex ? "Orientación $code" : null,
            'additional' => $code === 'A.5.1' ? 'Anotación' : null,
            'guide_page' => $annex ? 21 : null, 'guide_end_page' => $annex ? 174 : null,
        ];
    }

    return ['schema' => 1, 'sha27001' => IsoCatalog::SHA27001, 'sha27002' => IsoCatalog::SHA27002, 'entries' => $entries];
}

/**
 * @param  array<string, int|string|list<array<string, scalar|null>>>|string  $input
 * @param  array<string, bool>  $options
 */
function runIsoCommand(array|string $input, array $options = ['--apply' => true], int $expected = 0): string
{
    $tester = new CommandTester(Artisan::all()['tayka:iso-import']);
    $tester->setInputs([is_string($input) ? $input : json_encode($input, JSON_THROW_ON_ERROR)]);
    $status = $tester->execute($options);
    $display = $tester->getDisplay();
    expect($display)->not->toMatch('/Prueba privada|Orientación A\.|Propósito A\.|Familia sintética|Ejemplo |SQLSTATE/u');
    expect($status)->toBe($expected, $display);

    return $display;
}

beforeEach(function () {
    app()->instance(IsoCatalog::class, new IsoCatalog(ISO_SYNTHETIC_SHA));
});

it('comprueba sin escribir e instala una referencia por edición sin decidir aplicabilidad', function () {
    $batch = syntheticIsoBatch();
    expect(runIsoCommand($batch, ['--check' => true]))->toContain('123 referencias');
    $this->assertDatabaseCount('controls', 0)->assertDatabaseCount('control_editions', 0)
        ->assertDatabaseCount('iso_references', 0)->assertDatabaseCount('audit_events', 0);
    expect(runIsoCommand($batch))->toContain('123 referencias');
    $this->assertDatabaseCount('controls', 123)->assertDatabaseCount('control_editions', 123)
        ->assertDatabaseCount('iso_references', 123)->assertDatabaseCount('control_decisions', 0)
        ->assertDatabaseCount('control_assessments', 0);

    $references = DB::table('iso_references as r')->join('control_editions as e', 'r.edition_id', 'e.id')
        ->join('controls as c', 'e.control_id', 'c.id')->where('e.edition', IsoCatalog::EDITION)
        ->get(['r.*', 'e.framework', 'e.guidance as summary', 'c.code'])->keyBy('code');
    expect($references->where('framework', 'requirement')->whereNull('guide_page')->whereNull('summary'))->toHaveCount(30)
        ->and($references->where('framework', 'annex')->whereNotNull('guide_page')->whereNotNull('purpose'))->toHaveCount(93)
        ->and($references['A.5.1']->summary)->toBe('Propósito A.5.1')
        ->and($references['A.5.1']->guidance)->toBe('Orientación A.5.1')
        ->and($references['A.5.1']->additional)->toBe('Anotación')
        ->and($references['A.8.34']->additional)->toBeNull()
        ->and($references['4.1']->sha27001)->toBe(IsoCatalog::SHA27001)
        ->and($references['A.8.34']->sha27002)->toBe(IsoCatalog::SHA27002);

    $batch['entries'] = array_reverse($batch['entries']);
    expect(runIsoCommand($batch))->toContain('0 referencias');
    expect(DB::table('iso_references')->orderBy('id')->pluck('edition_id', 'id')->all())
        ->toEqual($references->pluck('edition_id', 'id')->all());
    $this->assertDatabaseCount('audit_events', 1);
    $changes = DB::table('audit_events')->where('event', 'iso.imported')->sole()->changes;
    expect(json_decode($changes, true))->toEqual([
        'controls' => 123, 'editions' => 123, 'references' => 123,
        'sha27001' => IsoCatalog::SHA27001, 'sha27002' => IsoCatalog::SHA27002, 'catalog_sha256' => ISO_SYNTHETIC_SHA,
    ]);
});

it('preserva una decisión histórica y completa una edición manual compatible sin reemplazarla', function () {
    $control = DB::table('controls')->insertGetId(['code' => '4.1', 'name' => 'Ejemplo 4.1']);
    $edition = ['control_id' => $control, 'framework' => 'requirement'];
    $old = DB::table('control_editions')->insertGetId($edition + ['edition' => 'Anterior']);
    $current = DB::table('control_editions')->insertGetId($edition + ['edition' => IsoCatalog::EDITION]);
    $company = DB::table('companies')->insertGetId(['name' => 'Prueba', 'country' => 'CL']);
    $scope = DB::table('control_scopes')->insertGetId([
        'company_id' => $company, 'service' => 'Prueba', 'period_from' => '2020-01-01', 'period_until' => '2020-12-31',
        'processes' => 'Proceso', 'stakeholders' => 'Parte', 'needs' => 'Necesidad',
    ]);
    DB::table('control_decisions')->insert([
        'scope_id' => $scope, 'control_id' => $control, 'edition_id' => $old, 'applicable' => true,
        'justification' => 'Anterior', 'author_id' => User::factory()->create()->id, 'created_at' => now(),
    ]);

    expect(runIsoCommand(syntheticIsoBatch()))->toContain('122 controles, 122 ediciones y 123 referencias');
    $this->assertDatabaseCount('control_decisions', 1)->assertDatabaseHas('control_decisions', ['edition_id' => $old])
        ->assertDatabaseHas('iso_references', ['edition_id' => $current])->assertDatabaseMissing('iso_references', ['edition_id' => $old]);
});

it('rechaza lotes incompletos, sustituciones, ubicaciones inválidas y alteraciones aun con las dos huellas de origen', function () {
    $batch = syntheticIsoBatch();
    $invalid = $batch;
    array_pop($invalid['entries']);
    runIsoCommand($invalid, expected: 1);
    foreach ([
        ['schema', '1'], ['sha27001', str_repeat('a', 64)], ['sha27002', str_repeat('b', 64)], ['user_id', 3],
        ['entries.0.code', '4.2'], ['entries.0.code', '6.1'], ['entries.30.code', 'A.5.38'],
        ['entries.0.framework', 'annex'], ['entries.0.purpose', 'Texto'], ['entries.0.page', 7],
        ['entries.0.end_page', 19], ['entries.30.page', '19'], ['entries.30.end_page', 18],
        ['entries.30.guide_page', 20], ['entries.30.guide_end_page', 175], ['entries.30.purpose', ' '],
        ['entries.30.guidance', null], ['entries.30.guide_title', ''], ['entries.30.unknown', true],
        ['entries.30.statement', 'Prueba privada alterada'], ['entries.30.guidance', 'Prueba privada alterada'],
    ] as [$path, $value]) {
        $invalid = $batch;
        data_set($invalid, $path, $value);
        runIsoCommand($invalid, expected: 1);
    }
    runIsoCommand('{"entries": [', expected: 1);
    runIsoCommand($batch, [], 2);
    runIsoCommand($batch, ['--apply' => true, '--check' => true], 2);
    app()->instance(IsoCatalog::class, new IsoCatalog);
    expect(runIsoCommand($batch, expected: 1))->toContain('no coincide');
    $this->assertDatabaseCount('controls', 0)->assertDatabaseCount('audit_events', 0);
});

it('rechaza en ambos modos conflictos manuales sin sobrescribir ni añadir datos', function (string $field) {
    $id = DB::table('controls')->insertGetId(['code' => 'A.8.9', 'name' => $field === 'name' ? 'Otro' : 'Ejemplo A.8.9']);
    DB::table('control_editions')->insert([
        'control_id' => $id, 'framework' => $field === 'framework' ? 'cis' : 'annex',
        'edition' => $field === 'guidance' ? IsoCatalog::EDITION : 'Histórica', 'guidance' => 'Otra',
    ]);
    runIsoCommand(syntheticIsoBatch(), ['--check' => true], 1);
    runIsoCommand(syntheticIsoBatch(), expected: 1);
    $this->assertDatabaseCount('controls', 1)->assertDatabaseCount('control_editions', 1)
        ->assertDatabaseCount('iso_references', 0)->assertDatabaseCount('audit_events', 0);
})->with(['name', 'framework', 'guidance']);

it('detecta discrepancias en una referencia instalada y no la sustituye', function () {
    $batch = syntheticIsoBatch();
    runIsoCommand($batch);
    DB::table('iso_references')->where('id', DB::table('iso_references')->max('id'))->update(['statement' => 'Existente']);
    expect(runIsoCommand($batch, expected: 1))->toContain('referencia existente');
    $this->assertDatabaseHas('iso_references', ['statement' => 'Existente'])->assertDatabaseCount('audit_events', 1);
});

it('revierte todas las inserciones si la bitácora rechaza el último paso', function () {
    DB::statement("ALTER TABLE audit_events ADD CONSTRAINT iso_test_rollback CHECK (event <> 'iso.imported')");
    expect(runIsoCommand(syntheticIsoBatch(), expected: 1))->toContain('No se pudo completar');
    $this->assertDatabaseCount('controls', 0)->assertDatabaseCount('control_editions', 0)
        ->assertDatabaseCount('iso_references', 0)->assertDatabaseCount('audit_events', 0);
});

it('autoriza la importación web solo por la sesión con permiso corporativo de importar', function () {
    $osi = User::factory()->create()->assignRole('oficial');
    $operator = User::factory()->create();
    $grant = function (string $code) use ($operator, $osi) {
        return DB::table('privilege_requests')->insertGetId(['requested_by' => $osi->id, 'user_id' => $operator->id, 'resource' => 'permission', 'action' => 'grant', 'scope_kind' => 'G', 'permission_code' => $code, 'status' => 'granted', 'reason' => 'Instalación autorizada', 'starts_at' => now()]);
    };
    $grant('frameworks.view');
    $path = '/controles/importacion';
    $this->actingAs($operator)->post($path, ['user_id' => $osi->id])->assertForbidden();
    $id = $grant('frameworks.import');
    $file = fn (string $json) => UploadedFile::fake()->createWithContent('catalogo.json', $json);
    $this->post($path, ['file' => $file('{}')])->assertInvalid('file');
    $this->assertDatabaseCount('iso_references', 0);
    $this->post($path, ['file' => $file(json_encode(syntheticIsoBatch(), JSON_THROW_ON_ERROR)), 'user_id' => $osi->id])->assertValid()->assertRedirect();
    $this->assertDatabaseCount('iso_references', 123)->assertDatabaseHas('audit_events', ['event' => 'iso.imported', 'user_id' => $operator->id]);
    DB::table('privilege_requests')->where('id', $id)->update(['status' => 'revoked']);
    $this->post($path)->assertForbidden();
});
