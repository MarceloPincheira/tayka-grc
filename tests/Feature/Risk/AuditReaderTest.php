<?php

use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->travelTo('2026-06-10 09:00:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Sociedad de ensayo', 'country' => 'CL']);
    $this->audit = ['company_id' => $this->company, 'name' => 'Control anual', 'starts_on' => '2026-06-10', 'ends_on' => '2026-06-11'];
    $this->reviewAudit = DB::table('audits')->insertGetId($this->audit + ['versions' => '[]']);
    $this->auditGrant = [
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id,
        'company_id' => $this->company, 'resource_id' => $this->reviewAudit, 'status' => 'granted',
        'resource' => 'auditor', 'action' => 'grant', 'reason' => 'Encargo de ensayo',
        'starts_at' => now(), 'ends_at' => today()->addDays(2), 'granted_at' => now(),
    ];
});

it('omite la identidad y la custodia del grupo en una sesión de auditoría restringida', function () {
    $this->put('/organizacion/grupo', [
        'name' => 'Consorcio de ensayo', 'revision' => 0, 'shared_sgsi' => true,
        'registration_company_id' => $this->company,
    ])->assertValid();
    DB::table('privilege_requests')->insert($this->auditGrant + ['scope_kind' => 'R', 'scope_type' => 'audits']);
    $this->actingAs($this->reader)->get('/auditorias')->assertInertia(fn (AssertableInertia $p) => $p
        ->where('auth.corporateName', null)->where('auth.sgsiGroup', null)->missing('auth.registration_company_id'));
});

it('aísla también la sesión de certificación externa de los módulos internos y de los asistentes', function () {
    DB::table('audit_readers')->insert(['audit_id' => $this->reviewAudit, 'user_id' => $this->reader->id]);
    $this->post("/auditorias/$this->reviewAudit/hallazgos", ['name' => 'Borrador sin publicar', 'kind' => 'hallazgo'])->assertValid();
    $this->actingAs($this->reader)->get('/')->assertRedirect('/auditorias');
    $this->get('/auditorias')->assertInertia(fn (AssertableInertia $p) => $p->has('records.0.findings', 0));
    $this->get('/mi-trabajo')->assertForbidden();
    $this->get('/bandeja/resumen')->assertExactJson(['unread' => 0, 'messages' => []]);
    $this->get('/asistencia-local')->assertForbidden();
    $this->get('/perfil')->assertOk();
});

it('limita P06 a un registro y al contenido expresamente publicado por el OSI', function () {
    $other = DB::table('audits')->insertGetId(['name' => 'Revisión privada', 'versions' => '[]'] + $this->audit);
    $data = ['kind' => 'hallazgo', 'source' => 'Reunión de apertura'];
    $this->post("/auditorias/$this->reviewAudit/hallazgos", ['name' => 'Consulta autorizada', 'released' => true] + $data)->assertValid();
    $id = DB::table('findings')->sole()->id;
    $this->post("/auditorias/$this->reviewAudit/hallazgos", ['name' => 'Borrador reservado', 'released' => false] + $data)->assertValid();
    $request = DB::table('privilege_requests')->insertGetId($this->auditGrant + ['scope_kind' => 'R', 'scope_type' => 'audits']);
    $this->actingAs($this->reader)->get("/auditorias?id=$this->reviewAudit")->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
        ->has('records', 1)->where('records.0.id', $this->reviewAudit)->where('records.0.manage', false)
        ->has('records.0.findings', 1)->where('records.0.findings.0.name', 'Consulta autorizada')
        ->missing('records.0.findings.0.source')->has('records.0.findings.0.versions', 0)
        ->has('options', 0)->has('files', 0)->missing('records.0.readers'));
    $this->get("/auditorias?id=$other")->assertForbidden();
    foreach (['/mi-trabajo', '/asistencia-local', '/controles', '/evidencias', '/riesgos', "/revision-direccion/$this->reviewAudit/catalogo"] as $path) {
        $this->get($path)->assertForbidden();
    }
    foreach (['/auditorias', "/auditorias/$this->reviewAudit/hallazgos", "/hallazgos/$id/seguimiento", "/hallazgos/$id/publicacion", '/acciones', '/incidentes'] as $path) {
        $this->post($path, $data)->assertForbidden();
    }
    $this->assertDatabaseCount('findings', 2);
    $this->assertDatabaseHas('findings', ['id' => $id, 'source' => $data['source']]);
    $this->assertDatabaseHas('audit_events', ['event' => 'hallazgo.registrado', 'user_id' => $this->officer->id]);
    $this->assertDatabaseHas('audit_events', ['event' => 'registro.consulta', 'object_id' => (string) $this->reviewAudit, 'user_id' => $this->reader->id]);
    $this->actingAs($this->officer)->post("/hallazgos/$id/publicacion", ['released' => false])->assertValid();
    $this->actingAs($this->reader)->get('/auditorias')->assertInertia(fn (AssertableInertia $p) => $p->has('records.0.findings', 0));
    $this->travelTo('2026-06-11 23:59:59');
    $this->get('/auditorias')->assertOk();
    $this->travel(1)->second();
    $this->get('/auditorias')->assertForbidden();
    $this->travelBack();
    DB::table('privilege_requests')->where('id', $request)->update(['status' => 'revoked']);
    $this->get('/auditorias')->assertForbidden();
});

it('rechaza expedientes y plazos incompatibles y cruces futuros de P06 aun en trámite', function () {
    $start = now()->toImmutable();
    $end = today()->addDays(2)->toImmutable();
    $check = fn ($from, $until, $audit) => AuditReaderPolicy::validateAssignment($this->reader, $this->company, $audit, $from, $until);
    $check($start, $end, $this->reviewAudit);
    expect(fn () => $check($start, null, $this->reviewAudit))->toThrow(ValidationException::class)
        ->and(fn () => $check($start, $end->addSecond(), $this->reviewAudit))->toThrow(ValidationException::class)
        ->and(fn () => $check($start->subDay(), $end, $this->reviewAudit))->toThrow(ValidationException::class)
        ->and(fn () => $check($start, $end, $this->reviewAudit + 1))->toThrow(ValidationException::class);
    DB::table('privilege_requests')->insert(['resource' => 'actions', 'action' => 'manage', 'status' => 'pending', 'starts_at' => $end->subHour()] + $this->auditGrant);
    $check($start, $end->subHour(), $this->reviewAudit);
    expect(fn () => $check($start, $end, $this->reviewAudit))->toThrow(ValidationException::class);
});

it('impide la suplencia durante el encargo y el encargo durante la suplencia', function () {
    $input = ['holder_id' => $this->officer->id, 'delegate_id' => $this->reader->id, 'emergency' => false,
        'permissions' => ['actions'], 'starts_at' => now()->addHour()->toDateTimeString(), 'ends_at' => now()->addDay()->toDateTimeString()];
    $request = DB::table('privilege_requests')->insertGetId(['status' => 'pending', 'scope_kind' => 'R', 'scope_type' => 'audits'] + $this->auditGrant);
    $this->post('/comite/suplencias', $input)->assertForbidden();
    DB::table('privilege_requests')->where('id', $request)->update(['status' => 'rejected']);
    $this->post('/comite/suplencias', $input)->assertValid();
    expect(fn () => AuditReaderPolicy::validateAssignment($this->reader, $this->company, $this->reviewAudit, now()->toImmutable(), now()->addDay()->toImmutable()))
        ->toThrow(ValidationException::class);
});

it('reserva el cierre anticipado, conserva el período y corta cada autorización de lectura de ese encargo', function () {
    $id = $this->reviewAudit;
    $external = User::factory()->create();
    $editor = User::factory()->create();
    DB::table('audit_readers')->insert(['audit_id' => $id, 'user_id' => $external->id]);
    DB::table('privilege_requests')->insert($this->auditGrant + ['scope_kind' => 'R', 'scope_type' => 'audits']);
    $permit = fn (string $operation) => DB::table('privilege_requests')->insert(['user_id' => $editor->id,
        'scope_kind' => 'R', 'scope_type' => 'audits', 'resource' => 'permission', 'permission_code' => "audits.$operation"] + $this->auditGrant);
    $permit('view');
    $permit('finding');
    $this->actingAs($this->reader)->get("/auditorias?id=$id")->assertOk();
    $this->actingAs($external)->get("/auditorias?id=$id")->assertOk();
    $this->actingAs($editor)->post("/auditorias/$id/cerrar")->assertForbidden();
    $permit('close');
    $this->post("/auditorias/$id/cerrar")->assertRedirect();
    $this->assertDatabaseHas('audits', ['id' => $id, 'closed_by' => $editor->id, 'closed_at' => now()] + $this->audit);
    $this->assertDatabaseHas('audit_events', ['event' => 'auditoria.cerrada', 'object_id' => (string) $id, 'user_id' => $editor->id]);
    $this->post("/auditorias/$id/cerrar")->assertConflict();
    $this->get("/auditorias?id=$id")->assertInertia(fn (AssertableInertia $p) => $p->where('records.0.manage', false)->where('records.0.can.close', false));
    $this->actingAs($this->officer)->post("/auditorias/$id/hallazgos", ['kind' => 'hallazgo', 'name' => 'Hallazgo tardío'])->assertConflict();
    $this->assertDatabaseCount('findings', 0);
    foreach ([$this->reader, $external] as $reader) {
        $this->actingAs($reader)->get("/auditorias?id=$id")->assertForbidden();
        $this->getJson("/revision-direccion/$id/expedientes/1")->assertForbidden();
    }
    expect(fn () => AuditReaderPolicy::validateAssignment($this->reader, $this->company, $id, now()->toImmutable(), now()->addHour()->toImmutable()))->toThrow(ValidationException::class);
});

it('reserva a P06 su única vía contextual sin concederle operaciones internas', function () {
    $id = DB::table('privilege_requests')->insertGetId($this->auditGrant + ['scope_kind' => 'R', 'scope_type' => 'audits']);
    expect(AuditReaderPolicy::grant($this->reader->id, $this->reviewAudit))->toBe($id);
    expect(AuditReaderPolicy::grant($this->reader->id, $this->reviewAudit + 1))->toBeNull();
    foreach (Catalog::operations() as $code => $definition) {
        expect(Permissions::allows($this->reader, $code, $this->reviewAudit, $this->company))->toBeFalse($code);
    }
});
