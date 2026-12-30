<?php

use App\Mcp\Queries\ConsultationQuery;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    $this->travelTo('2026-08-10 10:00:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Sociedad de prueba', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Otra filial', 'country' => 'PE']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->risk = [
        'company_id' => $this->company, 'owner_position_id' => $this->position,
        'asset_id' => DB::table('assets')->insertGetId(['name' => 'Activo reservado', 'company_id' => $this->company]),
        'threat' => 'Amenaza confidencial', 'vulnerability' => 'Detalle confidencial',
    ];
});

function consultationGrant(string $resource, ?int $id = null, string $action = 'view'): int
{
    return DB::table('privilege_requests')->insertGetId([
        'user_id' => test()->reader->id, 'requested_by' => test()->officer->id, 'resource' => $resource,
        'action' => $action, 'company_id' => test()->company, 'resource_id' => $id, 'status' => 'granted',
        'starts_at' => now(), 'granted_at' => now(), 'reason' => 'Consulta de prueba',
    ]);
}

it('aplica el permiso individual antes de paginar y no revela filas ocultas en el cursor', function () {
    $ids = [];
    foreach (range(1, 5) as $n) {
        $ids[$n] = DB::table('risks')->insertGetId(['name' => "Escenario $n"] + $this->risk);
    }
    consultationGrant('risks', $ids[2]);
    $grant = consultationGrant('risks', $ids[4]);
    $query = app(ConsultationQuery::class);
    $page = $query->read($this->reader, 'risks', limit: 1);
    expect($page['next_after'])->toBe($ids[2])
        ->and(array_column($page['items'], 'id'))->toBe([$ids[2]]);
    $last = $query->read($this->reader, 'risks', after: $page['next_after'], limit: 1);
    expect($last['next_after'])->toBeNull()
        ->and(array_column($last['items'], 'id'))->toBe([$ids[4]]);
    DB::table('privilege_requests')->where('id', $grant)->update(['ends_at' => now()]);
    $empty = ['items' => [], 'next_after' => null];
    expect($query->read($this->reader, 'risks', after: $ids[2]))->toBe($empty)
        ->and($query->read($this->reader, 'risks', $this->other))->toBe($empty)
        ->and($query->read(User::factory()->create()->assignRole('tecnico'), 'risks'))->toBe($empty);
});

it('respeta la empresa y el tamaño de página incluso con una suplencia de alcance global', function () {
    DB::table('risks')->insert(array_map(fn ($n) => ['name' => "Riesgo $n"] + $this->risk, range(1, 51)));
    $other = DB::table('risks')->insertGetId([
        'name' => 'Otro riesgo', 'company_id' => $this->other,
        'asset_id' => DB::table('assets')->insertGetId(['name' => 'Otro activo', 'company_id' => $this->other]),
    ] + $this->risk);
    DB::table('substitutions')->insert([
        'holder_id' => $this->officer->id, 'delegate_id' => $this->reader->id, 'permissions' => '["risks"]',
        'approved_at' => now(), 'starts_at' => now(), 'ends_at' => now()->addHour(),
    ]);
    $query = app(ConsultationQuery::class);
    expect($query->read($this->reader, 'risks')['items'])->toHaveCount(20);
    DB::enableQueryLog();
    $page = $query->read($this->reader, 'risks', limit: 50);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($page['items'])->toHaveCount(50)
        ->and($queries)->toBeLessThan(15)
        ->and(array_column($query->read($this->reader, 'risks', $this->other)['items'], 'id'))->toBe([$other]);
    $this->travel(1)->hour();
    expect($query->read($this->reader, 'risks'))->toBe(['items' => [], 'next_after' => null]);
});

it('separa la verificación de la implementación y distingue el cero de una madurez sin evaluar', function () {
    [$control] = RiskEvidence::create($this->company, $this->officer);
    $decision = DB::table('control_decisions')->sole();
    DB::table('control_editions')->update(['guidance' => 'Texto de referencia privado']);
    $query = app(ConsultationQuery::class);
    expect($query->read($this->reader, 'controls')['items'])->toBeEmpty()
        ->and($query->read($this->reader, 'maturity')['items'])->toBeEmpty();
    consultationGrant('control', $control, 'update');
    $base = [
        'id' => $decision->id, 'company_id' => $this->company, 'control_id' => $control,
        'scope_id' => $decision->scope_id, 'code' => 'TEST', 'name' => 'Verificar accesos',
    ];
    expect($query->read($this->reader, 'controls')['items'])->toEqual([$base + [
        'framework' => 'iso', 'edition' => '2022', 'applicable' => true, 'implemented' => true, 'verified' => true,
    ]])->and($query->read($this->reader, 'maturity')['items'])->toEqual([$base + [
        'current_level' => null, 'projected_level' => null, 'target_level' => null, 'gap' => null,
    ]]);
    DB::table('control_assessments')->update(['current_level' => 0, 'projected_level' => 2, 'target_level' => 4]);
    $this->travel(2)->days();
    $cell = $query->read($this->reader, 'controls')['items'][0];
    expect($cell['verified'])->toBeFalse()->and($cell['implemented'])->toBeTrue()
        ->and($query->read($this->reader, 'maturity')['items'])->toEqual([$base + [
            'current_level' => 0, 'projected_level' => 2, 'target_level' => 4, 'gap' => 4,
        ]]);
    $this->travel(1)->month();
    expect($query->read($this->reader, 'controls')['items'])->toBeEmpty()
        ->and($query->read($this->reader, 'maturity')['items'])->toBeEmpty();
});

it('conserva la puntuación residual sin divulgar simulaciones, controles ni versiones de respaldo', function () {
    [$control, $version] = RiskEvidence::create($this->company, $this->officer);
    $risk = DB::table('risks')->insertGetId(['name' => 'Disponibilidad'] + $this->risk);
    foreach (['inherente' => 4, 'residual' => 3, 'simulacion' => 1] as $kind => $likelihood) {
        DB::table('risk_assessments')->insert([
            'risk_id' => $risk, 'user_id' => $this->officer->id, 'assessed_on' => today(),
            'kind' => $kind, 'likelihood' => $likelihood, 'impact' => 5, 'scale' => 5, 'score' => $likelihood * 5,
            'support' => json_encode([$control => [$version]]), 'justification' => 'Justificación restringida',
        ]);
    }
    consultationGrant('risks', $risk);
    $query = app(ConsultationQuery::class);
    $expected = [
        'id' => $risk, 'company_id' => $this->company, 'name' => 'Disponibilidad', 'method' => 'simple',
        'inherent' => ['score' => 20, 'scale' => 5, 'assessed_on' => '2026-08-10'],
        'residual' => ['score' => 15, 'scale' => 5, 'assessed_on' => '2026-08-10'],
    ];
    expect($query->read($this->reader, 'risks')['items'])->toEqual([$expected + ['pending' => false]]);
    $this->travel(2)->days();
    expect($query->read($this->reader, 'risks')['items'])->toEqual([$expected + ['pending' => true]]);
});

it('solo muestra metadatos de versiones vigentes y revalida el permiso individual de lectura', function (?string $end) {
    $document = DB::table('documents')->insertGetId(['company_id' => $this->company, 'title' => 'Política', 'kind' => 'policy']);
    foreach (['published', 'draft', 'published'] as $i => $status) {
        $ids[$i] = DB::table('document_versions')->insertGetId([
            'company_id' => $this->company, 'document_id' => $document, 'title' => "Política $i", 'number' => $i + 1,
            'status' => $status, 'author_id' => $this->officer->id, 'created_at' => now(), 'confirmed_at' => now(),
            'published_at' => now(), 'valid_from' => $i === 2 ? today()->addDay() : today(), 'valid_until' => $end,
            'object_key' => "privado/$i", 'mime' => 'text/plain', 'bytes' => 1, 'sha256' => hash('sha256', 'x'),
            'comment' => 'Comentario privado', 'source_note' => 'Referencia interna',
        ]);
    }
    $query = app(ConsultationQuery::class);
    expect($query->read($this->reader, 'documents')['items'])->toBeEmpty();
    DB::table('document_readers')->insert(['document_id' => $document, 'user_id' => $this->reader->id, 'granted_at' => now()]);
    expect($query->read($this->reader, 'documents'))->toEqual(['items' => [[
        'id' => $ids[0], 'company_id' => $this->company, 'document_id' => $document, 'title' => 'Política 0',
        'kind' => 'policy', 'number' => 1, 'valid_from' => '2026-08-10', 'valid_until' => $end,
    ]], 'next_after' => null]);
    DB::table('document_readers')->update(['revoked_at' => now()]);
    expect($query->read($this->reader, 'documents')['items'])->toBeEmpty();
})->with(['con vencimiento' => ['2026-09-10'], 'sin vencimiento' => [null]]);

it('limita las evidencias al estado de las solicitudes visibles por cargo vigente en la empresa', function () {
    RiskEvidence::create($this->company, $this->officer);
    $id = DB::table('evidence_requests')->sole()->id;
    $person = DB::table('people')->insertGetId(['name' => 'Titular de prueba']);
    $this->reader->update(['person_id' => $person]);
    DB::table('assignments')->insert([
        'person_id' => $person, 'company_id' => $this->other, 'position_id' => $this->position,
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Seguridad']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisión']),
        'starts_at' => now(), 'ends_at' => now()->addDay(),
    ]);
    $query = app(ConsultationQuery::class);
    expect($query->read($this->reader, 'evidence')['items'])->toBeEmpty();
    DB::table('assignments')->update(['company_id' => $this->company]);
    expect($query->read($this->reader, 'evidence')['items'])->toEqual([[
        'id' => $id, 'company_id' => $this->company, 'title' => 'Registro de accesos', 'status' => 'open',
        'period_from' => '2026-08-10', 'period_until' => '2026-09-10', 'due_on' => '2026-08-10',
    ]])->and($query->read($this->reader, 'documents')['items'])->toBeEmpty();
    $this->travel(1)->day();
    expect($query->read($this->reader, 'evidence')['items'])->toBeEmpty();
});

it('reconoce la aprobación, la carga y las prórrogas pendientes sin conceder consulta por crear solicitudes', function () {
    RiskEvidence::create($this->company, $this->officer);
    $item = DB::table('evidence_requests')->sole();
    $query = app(ConsultationQuery::class);
    consultationGrant('evidence', null, 'create');
    consultationGrant('evidence', $item->id, 'extend');
    expect($query->read($this->reader, 'evidence')['items'])->toBeEmpty();
    DB::table('evidence_events')->insert([
        'request_id' => $item->id, 'kind' => 'extension', 'author_id' => $this->officer->id,
        'note' => 'Explicación interna', 'created_at' => now(),
    ]);
    expect($query->read($this->reader, 'evidence')['items'])->toHaveCount(1);
    DB::table('evidence_events')->update(['approved' => false]);
    expect($query->read($this->reader, 'evidence')['items'])->toBeEmpty();
    foreach (['upload', 'approve', 'view'] as $action) {
        $grant = consultationGrant('evidence', $item->id, $action);
        expect($query->read($this->reader, 'evidence')['items'])->toHaveCount(1);
        DB::table('privilege_requests')->where('id', $grant)->update(['ends_at' => now()]);
    }
    expect($query->read($this->reader, 'evidence')['items'])->toBeEmpty();
});
