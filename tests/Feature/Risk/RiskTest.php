<?php

use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Queries\RiskQuery;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Andes', 'country' => 'CL']);
    $asset = DB::table('assets')->insertGetId(['name' => 'Nómina', 'company_id' => $this->company]);
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->risk = ['name' => 'Exposición de nóminas', 'asset_id' => $asset, 'owner_position_id' => $this->position, 'company_id' => $this->company, 'threat' => 'Acceso no autorizado', 'vulnerability' => 'Permisos amplios'];
    $this->audit = ['name' => 'Certificación', 'company_id' => $this->company, 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDay()->toDateString()];
    $this->action = ['name' => 'Limitar accesos', 'company_id' => $this->company, 'owner_position_id' => $this->position, 'due_on' => today()->addMonth()->toDateString()];
});

function riskHolder(int $company, int $position, string $name): User
{
    $person = DB::table('people')->insertGetId(['name' => $name]);
    DB::table('assignments')->insert([
        'company_id' => $company, 'person_id' => $person, 'position_id' => $position,
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Área '.$name]),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Función '.$name]),
        'starts_at' => now()->subDay(),
    ]);

    return User::factory()->create(['person_id' => $person, 'name' => $name]);
}

it('conserva el cargo vacante o con nuevo titular sin otorgarle acceso ni exponer cuentas', function () {
    $this->post('/riesgos', $this->risk)->assertRedirect()->assertValid();
    $this->post('/acciones', $this->action)->assertRedirect()->assertValid();
    $other = DB::table('companies')->insertGetId(['name' => 'Otra', 'country' => 'PE']);
    riskHolder($other, $this->position, 'Titular de otra empresa');
    foreach (['/riesgos', '/acciones'] as $path) {
        $this->get($path)->assertInertia(fn (AssertableInertia $p) => $p
            ->where('records.0.owner', 'OSI')->where('records.0.owner_position_id', $this->position)
            ->missing('records.0.owner_id')->missing('options.users')->where('options.positions.0.name', 'OSI')
            ->missing("options.staffed.$this->company")->where("options.staffed.$other.0", $this->position));
    }
    $first = riskHolder($this->company, $this->position, 'Titular anterior');
    DB::table('assignments')->where('person_id', $first->person_id)->update(['ends_at' => now()]);
    $next = riskHolder($this->company, $this->position, 'Titular nuevo');
    expect(Position::holders($this->company, $this->position))->toBe([$next->id]);
    foreach (['/riesgos' => 'risks', '/acciones' => 'actions'] as $path => $table) {
        $id = DB::table($table)->sole()->id;
        $this->actingAs($next)->get("$path?id=$id")->assertForbidden();
        $this->actingAs($this->officer)->get("$path?id=$id")->assertInertia(fn (AssertableInertia $p) => $p
            ->where('records.0.owner', 'OSI')->where("options.staffed.$this->company.0", $this->position)->missing('options.users'));
        $this->assertDatabaseHas($table, ['id' => $id, 'owner_position_id' => $this->position, 'owner_id' => null]);
    }
});

it('rechaza identificadores de cuenta y cargos ausentes o inexistentes en riesgos y acciones', function () {
    foreach (['/riesgos' => $this->risk, '/acciones' => $this->action] as $path => $data) {
        $this->post($path, $data + ['owner_id' => $this->officer->id])->assertInvalid('owner_id');
        $this->post($path, ['owner_position_id' => $this->position + 1] + $data)->assertInvalid('owner_position_id');
        unset($data['owner_position_id']);
        $this->post($path, $data)->assertInvalid('owner_position_id');
    }
    $this->assertDatabaseCount('risks', 0);
    $this->assertDatabaseCount('actions', 0);
});

it('exige autorización, conserva la autoría y evita sobrescribir el cargo desde una ficha antigua', function () {
    $reader = User::factory()->create();
    $next = DB::table('positions')->insertGetId(['name' => 'CFO']);
    foreach (['risks' => $this->risk, 'actions' => $this->action] as $table => $data) {
        $risk = $table === 'risks';
        unset($data['owner_position_id']);
        $id = DB::table($table)->insertGetId($data + ['owner_id' => $reader->id]);
        $path = $risk ? '/riesgos' : '/acciones';
        $edit = $risk ? "/riesgos/$id/propietario" : "/acciones/$id/avance";
        $fields = ['owner_position_id' => $this->position] + ($risk ? [] : ['due_on' => $data['due_on'], 'progress' => 20]);
        $payload = $fields + ['previous_owner_position_id' => null];
        DB::table('privilege_requests')->insert(['user_id' => $reader->id, 'requested_by' => $this->officer->id, 'resource' => $table,
            'action' => 'view', 'company_id' => $this->company, 'status' => 'granted', 'reason' => 'Consulta', 'starts_at' => now()]);
        $this->actingAs($reader)->get("$path?id=$id")->assertInertia(fn (AssertableInertia $p) => $p
            ->where('records.0.owner', 'Cargo pendiente')->missing('records.0.owner_id')->where('records.0.manage', false)
            ->missing('options.positions')->missing('options.staffed'));
        $this->post($edit, $payload)->assertForbidden();
        $this->actingAs($this->officer)->post($edit, $fields)->assertInvalid('previous_owner_position_id');
        $this->post($edit, $payload + ['owner_id' => $reader->id])->assertInvalid('owner_id');
        $this->post($edit, ['owner_position_id' => $next + 1] + $payload)->assertInvalid('owner_position_id');
        $this->assertDatabaseHas($table, ['id' => $id, 'owner_id' => $reader->id, 'owner_position_id' => null]);
        $this->post($edit, $payload + ['user_id' => $reader->id])->assertRedirect()->assertValid();
        $this->post($edit, ['owner_position_id' => $next] + $payload)->assertInvalid('previous_owner_position_id');
        $this->assertDatabaseHas($table, ['id' => $id, 'owner_id' => null, 'owner_position_id' => $this->position]);
        $event = DB::table('audit_events')->where('event', $risk ? 'riesgo.propietario' : 'accion.avance')->sole();
        $changes = json_decode($event->changes, true);
        expect($event->user_id)->toBe($this->officer->id)
            ->and(array_key_exists('owner_id', $changes))->toBeFalse()
            ->and($changes)->toMatchArray([
                'owner_position_id' => $this->position, 'previous_owner_position_id' => null, 'legacy_owner_removed' => true,
            ]);
    }
});

it('mantiene la evaluación y las versiones históricas al vencer el respaldo y aísla las proyecciones', function () {
    [$control, $version] = RiskEvidence::create($this->company, $this->officer);
    $this->post('/riesgos', $this->risk + ['controls' => [$control]])->assertRedirect()->assertValid();
    $id = DB::table('risks')->sole()->id;
    $day = today()->toDateString();
    $assessment = ['scale' => 5, 'impact' => 5, 'assessed_on' => $day, 'justification' => 'Revisión del activo', 'controls' => [$control]];
    $this->post("/riesgos/$id/evaluaciones", ['kind' => 'inherente', 'likelihood' => 4] + $assessment)->assertRedirect()->assertValid();
    $this->post("/riesgos/$id/evaluaciones", ['kind' => 'residual', 'likelihood' => 3] + $assessment)->assertRedirect()->assertValid();
    $this->post("/riesgos/$id/evaluaciones", ['kind' => 'simulacion', 'likelihood' => 2, 'controls' => []] + $assessment)->assertRedirect()->assertValid();
    $this->assertDatabaseCount('actions', 0);
    $this->assertDatabaseCount('committee_topics', 0);
    $this->travel(3)->days();
    $this->get('/riesgos')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('records.0.inherent.score', 20)
        ->where('records.0.projected.score', 10)
        ->where('records.0.residual.score', 15)
        ->where('records.0.residual.assessed_on', $day)
        ->where("records.0.residual.support.$control.0", $version)
        ->where('records.0.pending', true)
        ->has('records.0.history', 3));
    $this->post("/riesgos/$id/evaluaciones", ['kind' => 'residual', 'likelihood' => 2, 'assessed_on' => today()->toDateString()] + $assessment)->assertInvalid('controls');
});

it('explica la verificación pendiente solo con las brechas del último residual y conserva el corte', function () {
    [$expired] = RiskEvidence::create($this->company, $this->officer);
    $scope = DB::table('control_scopes')->sole()->id;
    [$valid, $version] = RiskEvidence::create($this->company, $this->officer, 'VIGENTE', 'Archivo');
    [$prior] = RiskEvidence::create($this->company, $this->officer, 'ANTERIOR', 'Consulta');
    DB::table('document_versions')->where('id', $version)->update(['valid_until' => today()->addWeek()]);
    $this->post('/riesgos', $this->risk)->assertValid();
    $id = DB::table('risks')->sole()->id;
    $day = today()->toDateString();
    $score = ['likelihood' => 3, 'impact' => 5, 'scale' => 5, 'assessed_on' => $day, 'justification' => 'Revisión'];
    foreach ([[$prior], [$expired, $valid]] as $controls) {
        $this->post("/riesgos/$id/evaluaciones", ['kind' => 'residual', 'controls' => $controls] + $score)->assertValid();
    }
    $this->post("/riesgos/$id/evaluaciones", ['kind' => 'simulacion', 'controls' => [$prior]] + $score)->assertValid();
    $this->get("/riesgos?id=$id")->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.pending', false)->where('records.0.pending_controls', []));

    $this->travel(3)->days();
    $this->get("/riesgos?id=$id")->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.pending', true)->where('records.0.verification_partial', false)
        ->where('records.0.residual.score', 15)->where('records.0.residual.assessed_on', $day)
        ->where('records.0.pending_controls', [
            ['id' => $expired, 'code' => 'TEST', 'name' => 'Verificar accesos', 'scope_id' => $scope, 'as_of' => null],
        ]));
    expect(RiskQuery::snapshot($id))->not->toHaveKey('pending_controls');

    $this->travel(2)->months();
    $this->get("/riesgos?id=$id")->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.pending', true)->has('records.0.pending_controls', 2)
        ->where('records.0.pending_controls.0.scope_id', null)->where('records.0.pending_controls.0.as_of', $day));
});

it('explica la verificación pendiente sin identificar controles ni respaldos restringidos', function () {
    [$local] = RiskEvidence::create($this->company, $this->officer);
    [$restricted] = RiskEvidence::create($this->company, $this->officer, 'INTERNO', 'Archivo');
    DB::table('controls')->where('id', $restricted)->update(['name' => 'Control reservado']);
    $this->post('/riesgos', $this->risk)->assertValid();
    $risk = DB::table('risks')->sole()->id;
    $this->post("/riesgos/$risk/evaluaciones", ['kind' => 'residual', 'scale' => 5, 'impact' => 3, 'likelihood' => 4,
        'assessed_on' => today()->toDateString(), 'justification' => 'Revisión', 'controls' => [$local, $restricted]])->assertValid();
    $this->travel(3)->days();
    $reader = User::factory()->create();
    $grant = ['user_id' => $reader->id, 'requested_by' => $this->officer->id, 'action' => 'view',
        'status' => 'granted', 'reason' => 'Consulta', 'starts_at' => now()];
    $other = DB::table('companies')->insertGetId(['name' => 'Sociedad B', 'country' => 'CL']);
    DB::table('privilege_requests')->insert($grant + ['resource' => 'risks', 'resource_id' => $risk, 'company_id' => $this->company]);
    DB::table('privilege_requests')->insert($grant + ['resource' => 'control', 'resource_id' => $restricted, 'company_id' => $other]);
    DB::table('privilege_requests')->insert($grant + ['resource' => 'control', 'resource_id' => $local,
        'company_id' => $this->company, 'ends_at' => now()->addHour()]);

    $this->actingAs($reader)->get("/riesgos?id=$risk")->assertDontSee('Control reservado')->assertDontSee('INTERNO')
        ->assertInertia(fn (AssertableInertia $p) => $p
            ->where('records.0.pending', true)->where('records.0.verification_partial', true)
            ->has('records.0.pending_controls', 1)->where('records.0.pending_controls.0.id', $local)
            ->missing("records.0.residual.support.$restricted")->missing('records.0.pending_controls.0.versions')
            ->has("records.0.residual.support.$local", 0)->has('files', 0));
    $this->travel(1)->hour();
    $this->get("/riesgos?id=$risk")->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.pending', true)->where('records.0.verification_partial', true)
        ->where('records.0.pending_controls', [])->where('records.0.residual.score', 12)
        ->has('records.0.controls', 0)->has('records.0.residual.support', 0));
});

it('conserva una acción desde una no conformidad con efectos separados y fecha externa', function () {
    [$control,$version] = RiskEvidence::create($this->company, $this->officer);
    $this->post('/auditorias', $this->audit)->assertRedirect()->assertValid();
    $audit = DB::table('audits')->sole()->id;
    $this->post("/auditorias/$audit/hallazgos", ['name' => 'Acceso excesivo', 'kind' => 'no_conformidad', 'versions' => [$version]])->assertRedirect()->assertValid();
    $finding = DB::table('findings')->sole()->id;
    $url = "/auditorias?id=$audit#hallazgo-$finding";
    $this->get('/buscar?q=Acceso%20excesivo')->assertOk()->assertInertia(
        fn (AssertableInertia $page) => $page->where('results.0.url', $url)
    );
    $this->get('/')->assertOk()->assertInertia(
        fn (AssertableInertia $page) => $page->where('records.findings.0.url', $url)
    );
    $this->post('/acciones', $this->action + ['origin_type' => 'finding', 'origin_id' => $finding])->assertRedirect()->assertValid();
    $action = DB::table('actions')->sole()->id;
    foreach (['Menor exposición', 'Contención parcial'] as $effect) {
        $this->post('/riesgos', ['name' => $effect, 'controls' => [$control]] + $this->risk)->assertRedirect()->assertValid();
        $risk = DB::table('risks')->max('id');
        $this->post("/acciones/$action/vinculos", ['origin_type' => 'risk', 'origin_id' => $risk, 'effect' => $effect])->assertRedirect()->assertValid();
    }
    $this->assertDatabaseCount('action_origins', 3);
    $this->assertDatabaseHas('action_origins', ['origin_type' => 'finding', 'origin_id' => $finding]);
    $this->assertDatabaseHas('action_origins', ['action_id' => $action, 'effect' => 'Menor exposición']);
    $this->assertDatabaseHas('action_origins', ['action_id' => $action, 'effect' => 'Contención parcial']);
    $date = $this->action['due_on'];
    DB::table('action_commitments')->insert(['action_id' => $action, 'recipient' => 'Banco', 'due_on' => $date]);
    $advance = ['owner_position_id' => $this->position, 'previous_owner_position_id' => $this->position];
    $this->post("/acciones/$action/avance", ['progress' => 50, 'due_on' => today()->addMonths(2)->toDateString()] + $advance)->assertRedirect()->assertValid();
    $this->assertDatabaseHas('action_commitments', ['due_on' => $date]);
    $this->assertDatabaseCount('actions', 1);
    $this->get("/riesgos?control=$control")->assertInertia(fn (AssertableInertia $page) => $page->has('records', 2)->where('records.0.actions.0.id', $action)->where('records.1.actions.0.id', $action));
    $this->get("/auditorias?id=$audit")->assertInertia(fn (AssertableInertia $page) => $page->where('records.0.findings.0.actions.0.id', $action));
    $this->post("/acciones/$action/avance", ['progress' => 100] + $advance + $this->action)->assertInvalid('versions');
    $this->post("/acciones/$action/avance", ['progress' => 100, 'versions' => [$version]] + $advance + $this->action)->assertRedirect()->assertValid();
});

it('limita la lectura de certificación al registro, al período y al auditor individual', function () {
    [$auditor,$other] = User::factory()->count(2)->create();
    $this->post('/auditorias', $this->audit + ['reader_id' => $auditor->id])->assertRedirect()->assertValid();
    $id = DB::table('audits')->sole()->id;
    $this->post('/auditorias', ['name' => 'Fuera de alcance'] + $this->audit)->assertRedirect()->assertValid();
    $another = DB::table('audits')->max('id');
    $this->actingAs($auditor)->get('/auditorias')->assertInertia(fn (AssertableInertia $page) => $page->has('records', 1)->where('records.0.id', $id)->where('records.0.manage', false));
    $this->get("/auditorias?id=$another")->assertForbidden();
    $this->post("/auditorias/$id/hallazgos", ['name' => 'Edición', 'kind' => 'hallazgo'])->assertForbidden();
    $this->actingAs($other)->get('/auditorias')->assertForbidden();
    $this->travel(2)->days();
    $this->actingAs($auditor)->get('/auditorias')->assertForbidden();
});

/**
 * @return array{
 *     company_id: int, name: string, severity: string, service_id: int,
 *     occurred_at: string, measures: string, duty_id: int, contacts: string
 * }
 */
function legacyIncident(int $company): array
{
    $service = DB::table('services')->insertGetId(['name' => 'Pagos', 'company_id' => $company]);
    $contact = User::factory()->create(['name' => 'Contacto histórico']);
    $duty = DB::table('duties')->insertGetId([
        'service_id' => $service, 'severity' => 'alta', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subHour(),
        'primary_id' => $contact->id, 'substitute_id' => User::factory()->create()->id, 'escalation_id' => User::factory()->create()->id,
    ]);

    return [
        'company_id' => $company, 'name' => 'Acceso', 'severity' => 'alta', 'service_id' => $service,
        'occurred_at' => now()->subDay()->toDateTimeString(), 'measures' => 'Retirar permiso', 'duty_id' => $duty,
        'contacts' => json_encode(['primary_id' => $contact->only('id', 'name')], JSON_THROW_ON_ERROR),
    ];
}

it('registra medidas, evidencias, riesgos y acciones sin consultar ni asignar una guardia coincidente', function () {
    $incident = legacyIncident($this->company);
    [, $version] = RiskEvidence::create($this->company, $this->officer);
    $this->post('/riesgos', $this->risk)->assertRedirect()->assertValid();
    $risk = DB::table('risks')->sole()->id;
    DB::enableQueryLog();
    $this->post('/incidentes', $incident + ['risks' => [$risk], 'versions' => [$version]])->assertRedirect()->assertValid();
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->implode(' '))->not->toContain('duties');
    $id = DB::table('incidents')->sole()->id;
    $this->assertDatabaseHas('incidents', ['id' => $id, 'duty_id' => null, 'contacts' => null]);
    $changes = DB::table('audit_events')->where('event', 'incidente.registrado')->sole()->changes;
    $audit = json_decode($changes, true, flags: JSON_THROW_ON_ERROR);
    expect($audit)->not->toHaveKey('duty_id');
    expect($audit)->not->toHaveKey('contacts');
    $this->post('/acciones', $this->action + ['origin_type' => 'incident', 'origin_id' => $id])->assertRedirect()->assertValid();
    $this->get('/incidentes')->assertInertia(fn (AssertableInertia $page) => $page
        ->missing('records.0.duty_id')->missing('records.0.contacts')
        ->where('records.0.service', 'Pagos')->where('records.0.severity', 'alta')->where('records.0.measures', 'Retirar permiso')
        ->where('records.0.risks.0.id', $risk)->has('records.0.actions', 1)->where('records.0.versions.0', $version));
});

it('permite seguir incidentes históricos sin exponer ni modificar sus antiguos contactos', function () {
    $incident = legacyIncident($this->company);
    $id = DB::table('incidents')->insertGetId($incident + ['versions' => '[]']);
    $this->post("/incidentes/$id/seguimiento", [
        'status' => 'cerrado', 'measures' => 'Permiso retirado', 'duty_id' => null, 'contacts' => '[]',
    ])->assertRedirect()->assertValid();

    foreach (['/incidentes', "/incidentes?id=$id"] as $path) {
        $this->get($path)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('records.0.id', $id)->where('records.0.status', 'cerrado')->where('records.0.measures', 'Permiso retirado')
            ->missing('records.0.duty_id')->missing('records.0.contacts'));
    }
    $stored = DB::table('incidents')->sole();
    expect($stored->duty_id)->toBe($incident['duty_id'])
        ->and(json_decode($stored->contacts, true))->toBe(json_decode($incident['contacts'], true));
});

it('somete las excepciones al comité y nunca renueva al vencer', function (string $vote, string $status) {
    $member = User::factory()->create()->assignRole('comite');
    $this->post('/riesgos', $this->risk)->assertRedirect()->assertValid();
    $risk = DB::table('risks')->sole()->id;
    $data = ['conditions' => 'Acceso temporal', 'limits' => 'Solo consultas', 'compensation' => 'Registro diario', 'review_on' => today()->addDay()->toDateString(), 'expires_on' => today()->addDays(2)->toDateString()];
    $this->post("/riesgos/$risk/decisiones", ['kind' => 'aceptacion'] + $data)->assertRedirect()->assertValid();
    $this->post("/riesgos/$risk/decisiones", ['kind' => 'excepcion'] + $data)->assertRedirect()->assertValid();
    $topic = DB::table('committee_topics')->sole()->id;
    $this->assertDatabaseHas('risk_decisions', ['kind' => 'excepcion', 'status' => 'pendiente']);
    $this->post("/comite/asuntos/$topic/abrir", ['quorum' => 1, 'majority' => 51, 'deadline' => now()->addHour()->toDateTimeString()])->assertRedirect()->assertValid();
    $this->actingAs($member)->post("/comite/asuntos/$topic/votar", ['vote' => $vote])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('risk_decisions', ['kind' => 'excepcion', 'status' => $status, 'topic_id' => $topic]);
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    $this->travel(3)->days();
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    $this->assertDatabaseHas('risk_decisions', ['kind' => 'aceptacion', 'status' => 'vencida', 'expires_on' => $data['expires_on']]);
    $this->assertDatabaseMissing('risk_decisions', ['status' => 'vigente']);
})->with([['si', 'vigente'], ['no', 'rechazada']]);

it('aplica la regla del comité y vincula una acción al acuerdo y al riesgo con el residual histórico', function () {
    $member = User::factory()->create()->assignRole('comite');
    $this->post('/riesgos', $this->risk)->assertRedirect()->assertValid();
    $id = DB::table('risks')->sole()->id;
    $evaluation = ['kind' => 'residual', 'scale' => '5', 'impact' => '5', 'assessed_on' => today()->toDateString(), 'justification' => 'Exposición observada'];
    $this->post("/riesgos/$id/evaluaciones", ['likelihood' => '3'] + $evaluation)->assertRedirect()->assertValid();
    $this->post('/comite/asuntos', ['title' => 'Limitar permisos', 'origin_type' => 'risk', 'origin_id' => $id])->assertRedirect()->assertValid();
    $topic = DB::table('committee_topics')->sole()->id;
    $this->actingAs($member)->post('/comite/reglas', ['origin_type' => 'risk', 'quorum' => 1, 'majority' => 100])->assertRedirect()->assertValid();
    $this->actingAs($this->officer)->post("/comite/asuntos/$topic/abrir", ['deadline' => now()->addHour()->toDateTimeString(), 'majority' => 51, 'quorum' => 1])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('committee_topics', ['id' => $topic, 'majority' => 100]);
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $member->id, 'key' => "voto.$topic"]);
    $this->actingAs($member)->post("/comite/asuntos/$topic/votar", ['vote' => 'si'])->assertRedirect()->assertValid();
    $this->actingAs($this->officer)->post('/acciones', $this->action + ['origin_type' => 'topic', 'origin_id' => $topic])->assertRedirect()->assertValid();
    $this->assertDatabaseCount('action_origins', 2);
    $this->post("/riesgos/$id/evaluaciones", ['likelihood' => 2] + $evaluation)->assertRedirect()->assertValid();
    $next = DB::table('positions')->insertGetId(['name' => 'CFO']);
    $this->post("/riesgos/$id/propietario", ['previous_owner_position_id' => $this->position, 'owner_position_id' => $next])->assertValid();
    $this->get('/comite')->assertInertia(fn (AssertableInertia $page) => $page->where('topics.0.snapshot.residual.score', 15)
        ->where('topics.0.snapshot.owner', 'OSI')->where('topics.0.current.owner', 'CFO')->where('topics.0.actions.0.owner', 'OSI')
        ->where('topics.0.current.residual.score', 10)->where('topics.0.actions.0.progress', 0));
    $this->get("/riesgos?id=$id")->assertInertia(fn (AssertableInertia $page) => $page->where('records.0.topics.0.status', 'aprobado')
        ->where('records.0.owner', 'CFO')->where('records.0.topics.0.snapshot.owner', 'OSI')
        ->has('records.0.actions', 1)->where('records.0.actions.0.owner', 'OSI'));
});

it('avisa una sola vez por vencimiento y por cambio de condiciones sin exponer proyecciones privadas', function () {
    $this->post('/riesgos', $this->risk)->assertRedirect()->assertValid();
    $id = DB::table('risks')->sole()->id;
    $this->post("/riesgos/$id/decisiones", ['kind' => 'aceptacion', 'limits' => 'Lectura', 'conditions' => 'Con registro', 'expires_on' => today()->addDays(4)->toDateString()])->assertRedirect()->assertValid();
    $evaluation = ['scale' => 5, 'impact' => 5, 'likelihood' => 3, 'assessed_on' => today()->toDateString(), 'justification' => 'Control observado'];
    $this->post("/riesgos/$id/evaluaciones", ['kind' => 'simulacion'] + $evaluation)->assertRedirect()->assertValid();
    $this->assertDatabaseCount('notice_outbox', 0);
    $this->post("/riesgos/$id/evaluaciones", ['kind' => 'residual'] + $evaluation)->assertRedirect()->assertValid();
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    expect(DB::table('notice_outbox')->where('user_id', $this->officer->id)->count())->toBe(2);
    $this->actingAs(User::factory()->create()->assignRole('oficial'))->get('/riesgos')
        ->assertInertia(fn (AssertableInertia $page) => $page->has('records.0.history', 1)->where('records.0.projected', null));
});

it('revoca un lector individual y rechaza cuentas internas y evidencias de otra empresa', function () {
    $reader = User::factory()->create();
    $another = DB::table('companies')->insertGetId(['name' => 'Otra', 'country' => 'MX']);
    [, $version] = RiskEvidence::create($another, $this->officer);
    $this->post('/auditorias', $this->audit + ['reader_id' => $this->officer->id])->assertInvalid('reader_id');
    $this->post('/auditorias', $this->audit + ['versions' => [$version]])->assertInvalid('versions');
    $this->assertDatabaseCount('audits', 0);
    $this->post('/auditorias', $this->audit + ['reader_id' => $reader->id])->assertRedirect()->assertValid();
    $id = DB::table('audits')->sole()->id;
    $this->post("/auditorias/$id/lectores", ['reader_id' => $reader->id, 'revoke' => true])->assertRedirect()->assertValid();
    $this->actingAs($reader)->get("/auditorias?id=$id")->assertForbidden();
});

it('limita la certificación al expediente y hallazgos, incluso con la sesión abierta', function () {
    $reader = User::factory()->create();
    [, $version] = RiskEvidence::create($this->company, $this->officer);
    $this->post('/auditorias', [
        'reader_id' => $reader->id, 'versions' => [$version],
        'starts_on' => today()->addDay()->toDateString(), 'ends_on' => today()->addDays(2)->toDateString(),
    ] + $this->audit)->assertRedirect()->assertValid();
    $audit = DB::table('audits')->sole()->id;
    $this->post("/auditorias/$audit/hallazgos", ['name' => 'Hallazgo visible', 'kind' => 'hallazgo', 'released' => true, 'versions' => [$version]])->assertValid();
    $finding = DB::table('findings')->sole()->id;
    $member = User::factory()->create()->assignRole('comite');
    $this->post('/comite/asuntos', ['origin_type' => 'finding', 'origin_id' => $finding, 'title' => 'Acuerdo interno'])->assertValid();
    $topic = DB::table('committee_topics')->sole()->id;
    $this->post("/comite/asuntos/$topic/abrir", ['quorum' => 1, 'majority' => 51, 'deadline' => now()->addHour()->toDateTimeString()])->assertValid();
    $this->actingAs($member)->post("/comite/asuntos/$topic/votar", ['vote' => 'si'])->assertValid();
    $this->actingAs($this->officer)->post('/acciones', $this->action + ['origin_type' => 'finding', 'origin_id' => $finding])->assertValid();
    $this->post('/comite/suplencias', ['emergency' => false, 'holder_id' => $this->officer->id, 'delegate_id' => $reader->id,
        'permissions' => ['audits'], 'starts_at' => now()->toDateTimeString(), 'ends_at' => now()->addDay()->toDateTimeString()])->assertForbidden();
    $this->get("/auditorias?id=$audit")->assertInertia(fn (AssertableInertia $p) => $p->where('records.0.findings.0.topics.0.title', 'Acuerdo interno')
        ->has('records.0.findings.0.actions', 1)->has('records.0.versions', 1));
    $this->actingAs($reader)->get("/auditorias?id=$audit")->assertForbidden();
    $this->travel(1)->day();
    $this->get("/auditorias?id=$audit")->assertInertia(fn (AssertableInertia $p) => $p->where('records.0.certification', true)
        ->where('records.0.findings.0.name', 'Hallazgo visible')->has('records.0.findings.0.topics', 0)
        ->has('records.0.findings.0.actions', 0)->has('records.0.findings.0.versions', 0)->has('records.0.versions', 0)
        ->has('options', 0)->has('files', 0)->missing('records.0.readers'));
    $this->get("/evidencias/versiones/$version")->assertForbidden();
    $this->get('/terceros')->assertForbidden();
    $this->get('/comite')->assertForbidden();
    $this->post("/hallazgos/$finding/seguimiento", ['status' => 'cerrado'])->assertForbidden();
    $this->travel(2)->days();
    $this->get("/auditorias?id=$audit")->assertForbidden();
});

it('revalida compromisos, controles y versiones en la ficha, el historial y los acuerdos', function () {
    [$control, $version] = RiskEvidence::create($this->company, $this->officer);
    $member = User::factory()->create()->assignRole('comite');
    $this->post('/riesgos', $this->risk + ['controls' => [$control]])->assertValid();
    $risk = DB::table('risks')->sole()->id;
    $this->post("/riesgos/$risk/evaluaciones", ['kind' => 'residual', 'scale' => 5, 'impact' => 3, 'likelihood' => 4,
        'assessed_on' => today()->toDateString(), 'justification' => 'Revisión', 'controls' => [$control]])->assertValid();
    $this->post('/comite/asuntos', ['origin_type' => 'risk', 'origin_id' => $risk, 'title' => 'Continuidad'])->assertValid();
    $topic = DB::table('committee_topics')->sole()->id;
    $this->post("/comite/asuntos/$topic/abrir", ['deadline' => now()->addHour()->toDateTimeString(), 'majority' => 51, 'quorum' => 1])->assertValid();
    $this->actingAs($member)->post("/comite/asuntos/$topic/votar", ['vote' => 'si'])->assertValid();
    $this->get('/comite')->assertInertia(fn (AssertableInertia $p) => $p->where('topics.0.snapshot.residual.score', 12)
        ->missing('topics.0.snapshot.residual.support')->missing('topics.0.current.residual.support'));
    $this->actingAs($this->officer)->post('/auditorias', $this->audit + ['versions' => [$version]])->assertValid();
    $audit = DB::table('audits')->sole()->id;
    $this->post("/auditorias/$audit/hallazgos", ['name' => 'Pendiente', 'kind' => 'hallazgo', 'versions' => [$version]])->assertValid();
    $action = DB::table('actions')->insertGetId($this->action + ['versions' => json_encode([$version])]);
    DB::table('action_commitments')->insert(['action_id' => $action, 'recipient' => 'Banco', 'due_on' => today()]);
    foreach (['risks', 'actions', 'audits', 'evidence', 'control', 'diligence'] as $resource) {
        DB::table('privilege_requests')->insert(['user_id' => $member->id, 'requested_by' => $this->officer->id, 'resource' => $resource,
            'action' => 'view', 'company_id' => $this->company, 'status' => 'granted', 'reason' => 'Revisión', 'starts_at' => now()]);
    }
    $this->actingAs($member)->get('/acciones')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.commitments.0.recipient', 'Banco')->where('records.0.versions.0', $version));
    $this->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p->where("records.0.residual.support.$control.0", $version));
    DB::table('privilege_requests')->whereIn('resource', ['diligence', 'evidence'])->update(['status' => 'revoked']);
    $this->get('/acciones')->assertInertia(fn (AssertableInertia $p) => $p->has('records.0.commitments', 0)->has('records.0.versions', 0)->has('files', 0));
    $this->get('/auditorias')->assertInertia(fn (AssertableInertia $p) => $p->has('records.0.versions', 0)->has('records.0.findings.0.versions', 0));
    $this->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p->where('records.0.residual.score', 12)
        ->has("records.0.residual.support.$control", 0)->has("records.0.history.0.support.$control", 0)->has('files', 0)
        ->missing('records.0.topics.0.snapshot.residual.support')->missing('records.0.asset_id'));
    DB::table('privilege_requests')->where('resource', 'control')->update(['status' => 'revoked']);
    $this->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p->has('records.0.residual.support', 0)->has('records.0.history.0.support', 0));
    $this->get("/riesgos?control=$control")->assertForbidden();
    $this->get("/riesgos?id=$risk&control=$control")->assertForbidden();
    $this->get("/acciones?control=$control")->assertInertia(fn (AssertableInertia $p) => $p->missing('filters.control'));
    $this->actingAs($this->officer)->post('/comite/sesiones', ['name' => 'Sesión posterior', 'starts_at' => now()->toDateTimeString()])->assertValid();
    $meeting = DB::table('committee_meetings')->sole()->id;
    $this->post("/comite/sesiones/$meeting/actas", ['attendees' => [$member->id], 'signers' => [$member->id], 'deliberations' => 'Se revisó.'])->assertValid();
    $this->actingAs($member)->get('/comite')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('minutes.0.agreements.0.snapshot.residual.score', 12)
        ->missing('minutes.0.agreements.0.snapshot.residual.support'));
    expect(json_decode(DB::table('committee_topics')->sole()->snapshot, true)['residual']['support'][$control])->toBe([$version]);
});

it('solo exige respaldo vigente a los controles del último residual y avisa al perderlo', function () {
    [$control] = RiskEvidence::create($this->company, $this->officer);
    $this->post('/riesgos', $this->risk)->assertValid();
    $risk = DB::table('risks')->sole()->id;
    $score = ['likelihood' => 3, 'impact' => 5, 'scale' => 5, 'assessed_on' => today()->toDateString(), 'justification' => 'Revisión'];
    $this->post("/riesgos/$risk/evaluaciones", ['kind' => 'inherente', 'controls' => [$control]] + $score)->assertValid();
    $this->post("/riesgos/$risk/evaluaciones", ['kind' => 'residual', 'controls' => [$control]] + $score)->assertValid();
    $this->post("/riesgos/$risk/decisiones", ['kind' => 'aceptacion', 'limits' => 'Lectura', 'conditions' => 'Registro activo'])->assertValid();
    $this->travel(3)->days();
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    expect(DB::table('notice_outbox')->where('key', 'like', 'decision.respaldo.%')->count())->toBe(1);
    $this->get("/riesgos?id=$risk")->assertInertia(fn (AssertableInertia $p) => $p->where('records.0.pending', true)->where('records.0.residual.score', 15));
    $this->post("/riesgos/$risk/evaluaciones", ['kind' => 'residual', 'controls' => [], 'assessed_on' => today()->toDateString()] + $score)->assertValid();
    $this->get("/riesgos?id=$risk")->assertInertia(fn (AssertableInertia $p) => $p->where('records.0.pending', false));
});

it('separa los permisos de activo y servicio al consultar y declarar un incidente', function () {
    $user = User::factory()->create();
    $shared = $this->risk['asset_id'];
    DB::table('services')->insert(['id' => $shared, 'name' => 'Atención sensible', 'company_id' => $this->company]);
    $inc = ['name' => 'Corte', 'company_id' => $this->company, 'severity' => 'alta', 'service_id' => $shared,
        'occurred_at' => now()->subHour()->toDateTimeString(), 'measures' => 'Restaurar'];
    $this->post('/incidentes', $inc)->assertValid();
    $grant = ['user_id' => $user->id, 'requested_by' => $this->officer->id, 'action' => 'view', 'company_id' => $this->company,
        'status' => 'granted', 'reason' => 'Seguimiento', 'starts_at' => now()];
    DB::table('privilege_requests')->insert(['resource' => 'incidents', 'action' => 'manage'] + $grant);
    DB::table('privilege_requests')->insert(['resource' => 'inventory', 'resource_id' => $shared, 'inventory_type' => 'assets'] + $grant);
    $this->actingAs($user)->get('/incidentes')->assertInertia(fn (AssertableInertia $p) => $p->missing('records.0.service_id')
        ->where('records.0.service', null)->has('options.services', 0));
    $this->post('/incidentes', $inc)->assertForbidden();
    DB::table('privilege_requests')->insert(['resource' => 'inventory', 'resource_id' => $shared, 'inventory_type' => 'services'] + $grant);
    $this->get('/incidentes')->assertInertia(fn (AssertableInertia $p) => $p->where('records.0.service_id', $shared)->has('options.services', 1));
    $this->post('/incidentes', $inc)->assertValid()->assertRedirect();
});

it('excluye de certificación a quien tiene una programación activa de evidencias', function () {
    $reader = User::factory()->create();
    $schedule = DB::table('evidence_schedules')->insertGetId(['owner_id' => $reader->id, 'title' => 'Próxima solicitud',
        'period_from' => today(), 'period_until' => today()->addDay(), 'due_on' => today()->addDays(3),
        'decision_ids' => '[]', 'interval_days' => 30, 'next_start' => today()->addMonth()]);
    $this->post('/auditorias', $this->audit + ['reader_id' => $reader->id])->assertInvalid('reader_id');
    $this->assertDatabaseCount('audits', 0);
    DB::table('evidence_schedules')->where('id', $schedule)->update(['next_start' => null]);
    $this->post('/auditorias', $this->audit + ['reader_id' => $reader->id])->assertValid()->assertRedirect();
});

it('excluye de certificación al titular vigente de evidencias solo en su empresa y durante su asignación', function () {
    RiskEvidence::create($this->company, $this->officer);
    $other = DB::table('companies')->insertGetId(['name' => 'Filial', 'country' => 'PE']);
    $titular = riskHolder($this->company, $this->position, 'Titular vigente');
    $another = riskHolder($other, $this->position, 'Titular de la filial');
    $this->post('/auditorias', $this->audit + ['reader_id' => $titular->id])->assertInvalid('reader_id');
    $this->post('/auditorias', $this->audit + ['reader_id' => $another->id])->assertValid()->assertRedirect();
    $next = DB::table('positions')->insertGetId(['name' => 'CFO']);
    DB::table('evidence_requests')->update(['owner_position_id' => $next]);
    DB::table('evidence_schedules')->update(['next_start' => today()->addDay()]);
    $this->post('/auditorias', $this->audit + ['reader_id' => $titular->id])->assertInvalid('reader_id');
    DB::table('assignments')->where('person_id', $titular->person_id)->update(['ends_at' => now()]);
    $this->post('/auditorias', $this->audit + ['reader_id' => $titular->id])->assertValid()->assertRedirect();
});

it('muestra la prueba de origen en dos riesgos con efectos separados y permisos independientes', function () {
    [$control, $version] = RiskEvidence::create($this->company, $this->officer, 'AC-1', 'Portal');
    $decision = DB::table('control_decisions')->soleValue('id');
    $measure = DB::table('control_measures')->insertGetId([
        'name' => 'Cotejo de accesos', 'procedure' => 'Contrastar perfiles y cuentas',
        'steps' => json_encode(['Listar cuentas', 'Comprobar bajas']), 'owner_position_id' => $this->position,
        'interval_days' => 30, 'first_due_on' => today(), 'created_at' => now(),
    ]);
    DB::table('control_measure_decisions')->insert(['measure_id' => $measure, 'decision_id' => $decision]);
    $run = DB::table('control_measure_runs')->insertGetId([
        'measure_id' => $measure, 'decision_id' => $decision, 'version_id' => $version, 'performed_on' => today(),
        'author_id' => $this->officer->id, 'results' => json_encode(['pass', 'fail']), 'notes' => 'Cuenta activa',
        'created_at' => now(), 'approved' => true, 'reviewed_at' => now(), 'reviewer_id' => User::factory()->create()->id,
    ]);
    $due = $this->action['due_on'];
    $action = $this->postJson("/operaciones/corregir/$run", [
        'name' => 'Corregir altas y bajas', 'position' => $this->position, 'due' => $due,
    ])->assertOk()->json('id');
    foreach (['Disminuye la exposición', 'Acorta el tiempo de detección'] as $effect) {
        $this->post('/riesgos', ['name' => $effect, 'controls' => [$control]] + $this->risk)->assertRedirect()->assertValid();
        $risk = DB::table('risks')->max('id');
        $this->post("/acciones/$action/vinculos", ['origin_type' => 'risk', 'origin_id' => $risk, 'effect' => $effect])->assertRedirect()->assertValid();
        $this->get("/riesgos?id=$risk")->assertInertia(fn (AssertableInertia $p) => $p
            ->has('records.0.actions', 1)->where('records.0.actions.0.id', $action)
            ->where('records.0.actions.0.owner', 'OSI')->where('records.0.actions.0.due_on', $due)
            ->where('records.0.actions.0.effect', $effect)
            ->has('records.0.actions.0.runs', 1)->where('records.0.actions.0.runs.0.id', $run)
            ->where('records.0.actions.0.runs.0.control', 'AC-1')->where('records.0.actions.0.runs.0.service', 'Portal')
            ->where('records.0.actions.0.runs.0.period_from', today()->toDateString())
            ->where('records.0.actions.0.runs.0.period_until', today()->addMonth()->toDateString())
            ->where('records.0.actions.0.runs.0.steps', ['Comprobar bajas'])
            ->where('records.0.actions.0.runs.0.version_id', $version));
    }

    $this->travel(2)->months();
    $this->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.actions.0.effect', 'Acorta el tiempo de detección')
        ->where('records.1.actions.0.effect', 'Disminuye la exposición')
        ->where('records.0.actions.0.runs.0.id', $run)->where('records.1.actions.0.runs.0.id', $run));
    $reader = User::factory()->create();
    foreach (['risks', 'actions', 'control'] as $resource) {
        DB::table('privilege_requests')->insert(['user_id' => $reader->id, 'requested_by' => $this->officer->id,
            'resource' => $resource, 'action' => 'view', 'company_id' => $this->company,
            'status' => 'granted', 'reason' => 'Consulta', 'starts_at' => now()]);
    }
    $this->actingAs($reader)->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('records.0.actions.0.runs.0.version_id', null)->where('records.1.actions.0.runs.0.id', $run));
    DB::table('privilege_requests')->where('resource', 'control')->update(['status' => 'revoked']);
    $this->get('/riesgos')->assertInertia(fn (AssertableInertia $p) => $p
        ->has('records.0.actions.0.runs', 0)->has('records.1.actions.0.runs', 0))->assertDontSee('Comprobar bajas');
});

it('sigue el acuerdo y las tareas desde el control sin ampliar su alcance por empresa', function () {
    [$control] = RiskEvidence::create($this->company, $this->officer);
    $member = User::factory()->create()->assignRole('comite');
    $this->post('/comite/asuntos', ['origin_type' => 'control', 'origin_id' => $control, 'title' => 'Revisar accesos'])->assertValid();
    $topic = DB::table('committee_topics')->sole()->id;
    $this->post("/comite/asuntos/$topic/abrir", ['deadline' => now()->addHour()->toDateTimeString(), 'majority' => 51, 'quorum' => 1])->assertValid();
    $this->actingAs($member)->post("/comite/asuntos/$topic/votar", ['vote' => 'si'])->assertValid();
    $this->actingAs($this->officer)->post('/acciones', $this->action + ['origin_type' => 'topic', 'origin_id' => $topic])->assertValid();
    $this->get('/controles')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('matrix.0.cells.0.topics.0.status', 'aprobado')->where('matrix.0.cells.0.topics.0.actions.0.progress', 0));
    $this->actingAs($member)->get('/comite')->assertInertia(fn (AssertableInertia $p) => $p->has('topics.0.actions', 0));
    expect(RiskQuery::controlTopics($member, $control, $this->company))->toBeEmpty();
    DB::table('privilege_requests')->insert(['user_id' => $member->id, 'requested_by' => $this->officer->id, 'resource' => 'control',
        'action' => 'view', 'company_id' => $this->company, 'status' => 'granted', 'reason' => 'Consulta', 'starts_at' => now()]);
    $this->get('/controles')->assertInertia(fn (AssertableInertia $p) => $p->where('matrix.0.cells.0.topics.0.status', 'aprobado')
        ->has('matrix.0.cells.0.topics.0.actions', 0));
});
