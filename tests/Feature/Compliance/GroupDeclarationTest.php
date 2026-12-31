<?php

use App\Compliance\Actions\ManageGroupDeclaration;
use App\Compliance\Data\GroupDeclarationData;
use App\Compliance\Queries\GroupDeclarationQuery;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-06-01 10:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Tayka Chile', 'country' => 'CL']);
    $this->base = ['previous_id' => null, 'group_name' => 'Grupo Tayka', 'statement' => 'Procesamiento de pagos', 'company_ids' => [$this->company]];
    $this->actingAs($this->officer);
    $this->put('/organizacion/grupo', ['name' => 'Grupo Tayka', 'revision' => 0])->assertValid();
});

it('obtiene el nombre del grupo desde Organización y rechaza otro nombre sin cambiar el historial', function () {
    $url = '/controles/declaraciones';
    $this->postJson($url, ['group_name' => 'Segundo nombre'] + $this->base)->assertInvalid('group_name');
    $data = $this->base;
    unset($data['group_name']);
    $this->post($url, $data)->assertValid();
    $id = DB::table('sgsi_declarations')->soleValue('id');
    $this->post("$url/$id/solicitar")->assertValid();
    $this->post("$url/$id/certificar", groupCertificate())->assertValid();
    $this->put('/organizacion/grupo', ['name' => 'Grupo Renovado', 'revision' => 1])->assertValid();
    $this->postJson($url, ['previous_id' => $id] + $this->base)->assertInvalid('group_name');
    $this->post($url, ['previous_id' => $id] + $data)->assertValid();
    [$new, $signed] = GroupDeclarationQuery::history($this->officer);
    expect($new['group_name'])->toBe('Grupo Renovado')
        ->and($signed)->toMatchArray(['group_name' => 'Grupo Tayka', 'current' => true] + groupCertificate());
});

it('sin grupo configurado conserva el historial e impide publicar, solicitar o certificar', function () {
    $url = '/controles/declaraciones';
    $this->post($url, $this->base)->assertValid();
    $id = DB::table('sgsi_declarations')->soleValue('id');
    $this->put('/organizacion/grupo', ['enabled' => false, 'revision' => 1])->assertValid();
    $this->postJson($url, ['previous_id' => $id, 'statement' => 'Otra actividad'] + $this->base)->assertInvalid('group_name');
    $this->postJson("$url/$id/solicitar")->assertInvalid('group_name');
    $this->postJson("$url/$id/certificar", groupCertificate())->assertInvalid('group_name');
    expect(GroupDeclarationQuery::history($this->officer))->toHaveCount(1);
    $this->assertDatabaseHas('sgsi_declarations', ['id' => $id, 'requested_at' => null, 'certified_on' => null]);
});

/** @return array{certificate_reference: string, certifier: string, certified_on: string, valid_until: string} */
function groupCertificate(string $reference = 'SGSI-01'): array
{
    return ['certificate_reference' => $reference, 'certifier' => 'Entidad certificadora',
        'certified_on' => '2026-05-25', 'valid_until' => '2027-05-24'];
}

it('mantiene una certificación del grupo al incorporar una sociedad y conserva sus versiones históricas', function () {
    $url = '/controles/declaraciones';
    expect(GroupDeclarationQuery::history($this->officer))->toBe([]);
    $this->post($url, $this->base + ['created_by' => $this->reader->id, 'version' => 100] + groupCertificate())->assertRedirect()->assertValid();
    $original = GroupDeclarationQuery::history($this->officer)[0];
    $id = $original['id'];
    $companies = [['id' => $this->company, 'name' => 'Tayka Chile', 'country' => 'CL']];
    expect($original)->toMatchArray(['version' => 1, 'group_name' => 'Grupo Tayka', 'statement' => 'Procesamiento de pagos',
        'requested_at' => null, 'certificate_reference' => null, 'certifier' => null, 'certified_on' => null,
        'valid_until' => null, 'current' => false, 'companies' => $companies]);
    expect(array_keys($original))->toEqualCanonicalizing(['id', 'version', 'group_name', 'statement', 'created_at',
        'companies', 'requested_at', 'certificate_reference', 'certifier', 'certified_on', 'valid_until', 'current']);
    $this->post("$url/$id/solicitar", ['requested_by' => $this->reader->id] + groupCertificate())->assertRedirect()->assertValid();
    $requested = GroupDeclarationQuery::history($this->officer)[0];
    expect($requested['requested_at'])->not->toBeNull()->and($requested['current'])->toBeFalse()->and($requested['certified_on'])->toBeNull();
    $this->post("$url/$id/certificar", groupCertificate() + ['recorded_by' => $this->reader->id])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('sgsi_declarations', ['id' => $id, 'created_by' => $this->officer->id,
        'requested_by' => $this->officer->id, 'recorded_by' => $this->officer->id]);
    $second = DB::table('companies')->insertGetId(['name' => 'Tayka México', 'country' => 'MX']);
    DB::table('companies')->where('id', $this->company)->update(['name' => 'Tayka CL']);
    $first = GroupDeclarationQuery::history($this->officer);
    expect($first)->toHaveCount(1)->and($first[0])->toMatchArray(groupCertificate() + ['current' => true, 'companies' => $companies]);
    $this->post($url, ['previous_id' => (string) $id, 'company_ids' => [(string) $second, (string) $this->company]] + $this->base)->assertValid();
    [$proposal, $active] = GroupDeclarationQuery::history($this->officer);
    expect($active)->toBe($first[0])->and($proposal['version'])->toBe(2)->and($proposal['current'])->toBeFalse()
        ->and($proposal['companies'])->toBe([['id' => $this->company, 'name' => 'Tayka CL', 'country' => 'CL'],
            ['id' => $second, 'name' => 'Tayka México', 'country' => 'MX']]);
    $next = $proposal['id'];
    $this->post("$url/$next/solicitar")->assertValid();
    expect(array_column(GroupDeclarationQuery::history($this->officer), 'current'))->toBe([false, true]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('declarations', 2)
        ->where('declarations.0.version', 2)->where('declarations.0.current', false)
        ->where('declarations.1.current', true)->has('declarations.1.companies', 1));
    $this->post("$url/$next/certificar", groupCertificate())->assertInvalid('certificate_reference');
    $this->post("$url/$next/certificar", ['certified_on' => '2026-05-20'] + groupCertificate('Atrasado'))->assertInvalid('certified_on');
    $this->post("$url/$next/certificar", ['certified_on' => '2026-06-01', 'valid_until' => '2026-06-02'] + groupCertificate('SGSI-02'))->assertValid();
    $this->travelTo('2026-06-02 23:59:00');
    expect(array_column(GroupDeclarationQuery::history($this->officer), 'current'))->toBe([true, false]);
    $this->travelTo('2026-06-03 00:01:00');
    expect(array_column(GroupDeclarationQuery::history($this->officer), 'current'))->toBe([false, false]);
    $this->assertDatabaseCount('sgsi_declarations', 2)->assertDatabaseCount('sgsi_declaration_companies', 3);
    $this->assertDatabaseCount('control_scopes', 0)->assertDatabaseCount('control_decisions', 0);
    expect(DB::table('audit_events')->where('object_type', 'sgsi_declaration')->orderBy('id')->pluck('event')->all())
        ->toBe(['sgsi.declaration.created', 'sgsi.certification.requested', 'sgsi.certification.recorded',
            'sgsi.declaration.created', 'sgsi.certification.requested', 'sgsi.certification.recorded']);
});

it('rechaza bases obsoletas y duplicados y permite corregir una solicitud retirando una sociedad', function () {
    $url = '/controles/declaraciones';
    $second = DB::table('companies')->insertGetId(['name' => 'Tayka México', 'country' => 'MX']);
    $data = ['company_ids' => [$this->company, $second]] + $this->base;
    $this->post($url, $data)->assertValid();
    $first = DB::table('sgsi_declarations')->sole()->id;
    $this->post($url, $data)->assertInvalid('previous_id');
    $this->post($url, ['previous_id' => $first, 'company_ids' => [$second, $this->company]] + $data)->assertInvalid('statement');
    $this->post("$url/$first/solicitar")->assertValid();
    $this->post($url, ['previous_id' => $first] + $this->base)->assertValid();
    $this->post($url, ['previous_id' => $first, 'statement' => 'Cambio desactualizado'] + $this->base)->assertInvalid('previous_id');
    $this->post("$url/$first/solicitar")->assertInvalid('previous_id');
    $this->post("$url/$first/certificar", groupCertificate())->assertInvalid('previous_id');
    [$current, $previous] = GroupDeclarationQuery::history($this->officer);
    expect($current['companies'])->toHaveCount(1)->and($current['requested_at'])->toBeNull()
        ->and($previous['companies'])->toHaveCount(2)->and($previous['requested_at'])->not->toBeNull()
        ->and($previous['certified_on'])->toBeNull();
    $this->assertDatabaseCount('sgsi_declarations', 2);
});

it('exige una declaración y una selección explícita de sociedades existentes sin repetir', function () {
    $url = '/controles/declaraciones';
    foreach ([
        [['group_name' => ' '], 'group_name'], [['statement' => ''], 'statement'],
        [['statement' => str_repeat('a', 4001)], 'statement'], [['company_ids' => []], 'company_ids'],
        [['company_ids' => [$this->company, (string) $this->company]], 'company_ids.0'],
        [['company_ids' => [$this->company, $this->company + 1]], 'company_ids'],
        [['company_ids' => ['clave' => $this->company]], 'company_ids'],
    ] as [$data, $field]) {
        $this->post($url, $data + $this->base)->assertInvalid($field);
    }
    $this->assertDatabaseCount('sgsi_declarations', 0)->assertDatabaseCount('sgsi_declaration_companies', 0);
    $this->assertDatabaseMissing('audit_events', ['object_type' => 'sgsi_declaration']);
});

it('registra una sola solicitud y un certificado externo con datos completos y fechas válidas', function () {
    $url = '/controles/declaraciones';
    $this->post($url, $this->base)->assertValid();
    $id = DB::table('sgsi_declarations')->sole()->id;
    $certify = "$url/$id/certificar";
    $this->post($certify, groupCertificate())->assertInvalid('requested_at');
    $this->post("$url/$id/solicitar")->assertValid();
    $this->post("$url/$id/solicitar")->assertInvalid('requested_at');
    $this->post($certify, ['requested_at' => today()->toDateString()])->assertInvalid(['certificate_reference', 'certifier', 'certified_on', 'valid_until']);
    $this->post($certify, ['certified_on' => '2026-06-02'] + groupCertificate())->assertInvalid('certified_on');
    $this->post($certify, ['valid_until' => '2026-05-24'] + groupCertificate())->assertInvalid('valid_until');
    $this->post($certify, groupCertificate())->assertValid();
    $this->post($certify, groupCertificate('Otro'))->assertInvalid('certificate_reference');
    $this->assertDatabaseHas('sgsi_declarations', groupCertificate());
    expect(DB::table('audit_events')->where('object_type', 'sgsi_declaration')->count())->toBe(3);
});

it('reserva la historia y el registro de cada etapa a quien gestiona los controles del grupo', function () {
    $url = '/controles/declaraciones';
    $this->post($url, $this->base)->assertValid();
    $id = DB::table('sgsi_declarations')->sole()->id;
    foreach (['control' => 'manage', 'evidence' => 'view'] as $resource => $action) {
        DB::table('privilege_requests')->insert(['user_id' => $this->reader->id, 'requested_by' => $this->officer->id,
            'resource' => $resource, 'action' => $action, 'company_id' => $this->company, 'status' => 'granted',
            'starts_at' => now(), 'reason' => 'Seguimiento local']);
    }
    $this->actingAs($this->reader);
    expect(GroupDeclarationQuery::history($this->reader))->toBe([]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('declarations', 0));
    $this->post($url, ['previous_id' => $id, 'statement' => 'Cambio'] + $this->base)->assertForbidden();
    $this->post("$url/$id/solicitar")->assertForbidden();
    $this->post("$url/$id/certificar", groupCertificate())->assertForbidden();
    $this->assertDatabaseHas('sgsi_declarations', ['id' => $id, 'requested_at' => null, 'certified_on' => null]);
    $this->assertDatabaseCount('sgsi_declarations', 1);
});

it('permite renovar el mismo perímetro cuando vence la certificación', function () {
    $url = '/controles/declaraciones';
    $this->post($url, $this->base)->assertValid();
    $id = DB::table('sgsi_declarations')->soleValue('id');
    $this->post("$url/$id/solicitar")->assertValid();
    $this->post("$url/$id/certificar", ['valid_until' => '2026-06-01'] + groupCertificate())->assertValid();
    $data = ['previous_id' => $id] + $this->base;
    $this->post($url, $data)->assertInvalid('statement');
    $this->travelTo('2026-06-02 00:01:00');
    $this->post($url, $data)->assertValid();
    expect(array_column(GroupDeclarationQuery::history($this->officer), 'current'))->toBe([false, false]);
});

it('revierte la versión y las sociedades cuando falla la bitácora', function () {
    DB::statement("ALTER TABLE audit_events ADD CONSTRAINT sgsi_test_rollback CHECK (event <> 'sgsi.declaration.created')");
    $data = GroupDeclarationData::validateAndCreate($this->base);
    expect(fn () => app(ManageGroupDeclaration::class)->create($this->officer, $data))
        ->toThrow(QueryException::class, 'sgsi_test_rollback');
    $this->assertDatabaseCount('sgsi_declarations', 0)->assertDatabaseCount('sgsi_declaration_companies', 0);
});
