<?php

use App\Identity\Models\Company;
use App\Identity\Models\CorporateGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** @return array{Company, Company, array<string,int>} */
function duplicateCustodyFixture(): array
{
    $duplicate = Company::create(['name' => 'Grupo Telar de prueba', 'country' => 'CL']);
    $custodian = Company::create(['name' => 'Grupo Telar de prueba Servicios', 'country' => 'CL']);
    CorporateGroup::query()->insert([
        'id' => CorporateGroup::GROUP, 'name' => 'Telar de prueba', 'revision' => 7,
        'registration_company_id' => $duplicate->id,
    ]);
    $options = [
        '--empresa-duplicada' => $duplicate->id, '--custodia' => $custodian->id, '--revision' => 7,
    ];

    return [$duplicate, $custodian, $options];
}

it('simula sin cambios y solo al confirmar archiva el duplicado íntegro y rectifica la custodia', function () {
    [$duplicate, $custodian, $options] = duplicateCustodyFixture();
    $original = $duplicate->fresh()->getRawOriginal();
    $target = $custodian->fresh()->getRawOriginal();
    $events = DB::table('system_events')->count();
    $this->artisan('tayka:rectificar-custodia', $options)->expectsOutputToContain('Simulación')->assertSuccessful();
    expect(DB::table('system_events')->count())->toBe($events)
        ->and(CorporateGroup::current()['revision'])->toBe(7);
    $this->assertDatabaseCount('group_company_archives', 0);
    $this->assertDatabaseCount('companies', 2);

    $this->artisan('tayka:rectificar-custodia', $options + ['--aplicar' => true])->assertSuccessful();
    $this->assertDatabaseMissing('companies', ['id' => $duplicate->id]);
    expect($custodian->fresh()->getRawOriginal())->toBe($target)
        ->and(CorporateGroup::current())->toBe([
            'name' => 'Telar de prueba', 'revision' => 8, 'registration_company_id' => $custodian->id,
        ]);
    $archive = DB::table('group_company_archives')->sole();
    expect($archive->original_id)->toBe($duplicate->id)
        ->and(json_decode($archive->snapshot, true))->toEqual($original);
    $event = DB::table('audit_events')->where('event', 'organization.group.custody_rectified')->sole();
    expect($event->user_id)->toBeNull()
        ->and(json_decode($event->changes, true))->toMatchArray([
            'previous_company_id' => $duplicate->id, 'registration_company_id' => $custodian->id, 'revision' => 8,
        ])
        ->and($event->changes)->not->toContain('Telar');
    $this->assertDatabaseHas('system_events', [
        'source' => 'console', 'actor_id' => null, 'event' => 'data.insert', 'object_type' => 'group_company_archives',
    ]);

    $this->artisan('tayka:rectificar-custodia', $options + ['--aplicar' => true])->assertFailed();
    $this->assertDatabaseCount('group_company_archives', 1);
    $this->assertDatabaseCount('companies', 1);
});

it('impide rectificar una identidad o una operación ambigua', function (string $case) {
    [$duplicate, $custodian, $options] = duplicateCustodyFixture();
    match ($case) {
        'sin opción' => $options = [],
        'revisión obsoleta' => $options['--revision'] = 6,
        'destino inexistente' => $options['--custodia'] = 1000000,
        'origen incorrecto' => $options['--empresa-duplicada'] = 1000000,
        'destino idéntico' => $options['--custodia'] = $duplicate->id,
        'identificador inválido' => $options['--empresa-duplicada'] .= 'abc',
        'custodia distinta' => CorporateGroup::query()->update(['registration_company_id' => $custodian->id]),
        'nombre diferente' => $duplicate->update(['name' => 'Sociedad independiente']),
        'otra coincidencia' => Company::create(['name' => 'Telar de prueba', 'country' => 'CL']),
        default => throw new LogicException('Caso sin definir.'),
    };

    $before = CorporateGroup::current();
    $this->artisan('tayka:rectificar-custodia', $options + ['--aplicar' => true])->assertFailed();
    expect(CorporateGroup::current())->toBe($before);
    $this->assertDatabaseHas('companies', ['id' => $duplicate->id]);
    $this->assertDatabaseHas('companies', ['id' => $custodian->id]);
    $this->assertDatabaseCount('group_company_archives', 0);
})->with(['sin opción', 'revisión obsoleta', 'destino inexistente', 'origen incorrecto', 'destino idéntico', 'identificador inválido', 'custodia distinta', 'nombre diferente', 'otra coincidencia']);

it('conserva las referencias empresariales, incluso con eliminación en cascada', function (string $case) {
    [$duplicate, , $options] = duplicateCustodyFixture();
    if ($case === 'permiso') {
        rbacGrant(User::factory()->create(), 'legal.view', $duplicate->id);
        $table = 'privilege_requests';
    } else {
        $table = 'custody_test_references';
        DB::statement('create table custody_test_references (company bigint references companies(id) on delete cascade)');
        DB::table($table)->insert(['company' => $duplicate->id]);
    }

    foreach ([[], ['--aplicar' => true]] as $confirmation) {
        $this->artisan('tayka:rectificar-custodia', $options + $confirmation)
            ->expectsOutputToContain('referencias')->assertFailed();
    }
    $this->assertDatabaseHas('companies', ['id' => $duplicate->id]);
    $this->assertDatabaseCount('group_company_archives', 0);
    $this->assertDatabaseCount($table, 1);
    expect(CorporateGroup::current()['revision'])->toBe(7)
        ->and(CorporateGroup::current()['registration_company_id'])->toBe($duplicate->id);
})->with(['permiso', 'cascada']);

it('revierte el archivo y la custodia si se interrumpe la retirada de la ficha', function () {
    [$duplicate, , $options] = duplicateCustodyFixture();
    Company::deleting(fn () => false);
    $before = CorporateGroup::current();
    $this->artisan('tayka:rectificar-custodia', $options + ['--aplicar' => true])->assertFailed();
    expect(CorporateGroup::current())->toBe($before);
    $this->assertDatabaseHas('companies', ['id' => $duplicate->id]);
    $this->assertDatabaseCount('group_company_archives', 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'organization.group.custody_rectified']);
});

it('rechaza el mantenimiento con una sesión de usuario', function () {
    [, , $options] = duplicateCustodyFixture();
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->artisan('tayka:rectificar-custodia', $options + ['--aplicar' => true])->assertFailed();
    $this->assertDatabaseCount('companies', 2);
    $this->assertDatabaseCount('group_company_archives', 0);
});
