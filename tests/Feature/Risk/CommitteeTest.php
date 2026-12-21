<?php

use App\Models\User;
use App\Risk\Models\Topic;
use App\Support\Services\Audit;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->member = User::factory()->create()->assignRole('comite');
    $this->second = User::factory()->create()->assignRole('comite');
    $this->candidate = User::factory()->create();
    $this->terms = [
        'holder_id' => $this->officer->id, 'delegate_id' => $this->candidate->id,
        'permissions' => ['risks', 'actions'],
        'starts_at' => now()->subMinute()->toDateTimeString(),
        'ends_at' => now()->addDay()->toDateTimeString(),
    ];
    $this->voting = ['quorum' => 1, 'majority' => 51, 'deadline' => now()->addHour()->toDateTimeString()];
    $this->actingAs($this->officer);
});

it('carga los votos por lote sin revelar votaciones abiertas ni permitir votar dos veces', function () {
    foreach (range(1, 5) as $number) {
        $resolved = $number <= 3;
        $topic = Topic::create([
            'title' => "Asunto de prueba $number",
            'origin_type' => 'control',
            'origin_id' => $number,
            'status' => $resolved ? 'aprobado' : 'votacion',
            'resolved_at' => $resolved ? now() : null,
            'deadline' => now()->addDay(),
            'electorate' => [$this->member->id, $this->second->id],
        ]);
        DB::table('committee_votes')->insert([
            'topic_id' => $topic->id,
            'user_id' => $number === 5 ? $this->second->id : $this->member->id,
            'vote' => 'si',
            'created_at' => now(),
        ]);
    }

    $voteQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$voteQueries) {
        if (str_contains($query->sql, 'from "committee_votes"')) {
            $voteQueries++;
        }
    });

    $this->actingAs($this->member)->get('/comite')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('topics.0.can_vote', true)
        ->missing('topics.0.votes')
        ->where('topics.1.can_vote', false)
        ->missing('topics.1.votes')
        ->where('topics.2.votes.0.vote', 'si')
        ->where('topics.4.votes.0.vote', 'si'));
    expect($voteQueries)->toBeLessThanOrEqual(2);
});

it('permite solo lo delegado hasta el fin del período y entrega un informe único', function () {
    $this->post('/comite/suplencias', $this->terms + ['emergency' => false])->assertRedirect()->assertValid();
    $this->actingAs($this->candidate)->get('/riesgos')->assertOk();
    $this->get('/incidentes')->assertForbidden();
    $this->travel(2)->days();
    $this->get('/riesgos')->assertForbidden();
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    expect(DB::table('substitutions')->whereNotNull('reported_at')->count())->toBe(1);
    $this->actingAs($this->officer)->get('/comite')->assertInertia(fn (AssertableInertia $page) => $page->has('reports.0.events')->has('reports.0.pending'));
});

it('exige unanimidad de los integrantes habilitados y excluye al oficial impedido', function (string $lastVote) {
    $this->officer->assignRole('comite');
    $this->actingAs($this->member)->post('/comite/suplencias', $this->terms + ['emergency' => true] + $this->voting)->assertRedirect()->assertValid();
    $topic = DB::table('committee_topics')->sole();
    expect($topic->quorum)->toBe(2)->and($topic->majority)->toBe(100);
    $url = "/comite/asuntos/{$topic->id}/votar";
    $this->actingAs($this->officer)->post($url, ['vote' => 'si'])->assertForbidden();
    $this->actingAs($this->member)->post($url, ['vote' => 'si'])->assertRedirect()->assertValid();
    $this->post($url, ['vote' => 'si'])->assertStatus(409);
    expect($this->candidate->allows('manage', 'actions'))->toBeFalse();
    $this->actingAs($this->second)->post($url, ['vote' => $lastVote])->assertRedirect()->assertValid();
    $this->assertDatabaseCount('committee_votes', 2);
    expect($this->candidate->allows('manage', 'actions'))->toBe($lastVote === 'si');
})->with(['si', 'no']);

it('deja pendiente el caso del candidato integrante sin decidir el cómputo', function () {
    $this->candidate->assignRole('comite');
    $this->actingAs($this->member)->post('/comite/suplencias', $this->terms + ['emergency' => true] + $this->voting)->assertRedirect()->assertValid();
    $topic = DB::table('committee_topics')->sole();
    expect($topic->status)->toBe('pendiente_criterio')->and($topic->majority)->toBe(100);
    $this->post("/comite/asuntos/{$topic->id}/votar", ['vote' => 'si'])->assertStatus(409);
    $this->post("/comite/asuntos/{$topic->id}/abrir", $this->voting)->assertStatus(409);
    expect($this->candidate->allows('manage', 'risks'))->toBeFalse();
});

it('traslada el origen postergado, registra votos urgentes y exige firmas sobre el acta exacta', function () {
    $company = DB::table('companies')->insertGetId(['name' => 'Grupo', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'CTO']);
    $action = DB::table('actions')->insertGetId(['name' => 'Revisión', 'owner_position_id' => $position, 'company_id' => $company, 'due_on' => today()->subDay()]);
    $this->post('/comite/asuntos', ['origin_type' => 'action', 'origin_id' => $action, 'title' => 'Plazo de revisión'])->assertRedirect()->assertValid();
    $id = DB::table('committee_topics')->sole()->id;
    $this->post("/comite/asuntos/$id/postergar")->assertRedirect()->assertValid();
    $this->post('/comite/sesiones', ['name' => 'Sesión 2', 'starts_at' => now()->addDay()->toDateTimeString()])->assertRedirect()->assertValid();
    $meeting = DB::table('committee_meetings')->sole()->id;
    $this->assertDatabaseHas('committee_topics', ['meeting_id' => $meeting, 'origin_type' => 'action', 'origin_id' => $action]);
    $this->post("/comite/asuntos/$id/editar", ['title' => 'Revisión del contrato'])->assertRedirect()->assertValid();
    $this->post("/comite/asuntos/$id/abrir", $this->voting)->assertRedirect()->assertValid();
    $this->actingAs($this->member)->post("/comite/asuntos/$id/votar", ['vote' => 'si'])->assertRedirect()->assertValid();
    $this->travel(2)->hours();
    $this->actingAs($this->second)->post("/comite/asuntos/$id/votar", ['vote' => 'no'])->assertStatus(409);
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    $this->assertDatabaseHas('committee_topics', ['status' => 'aprobado']);
    $this->travel(1)->day();
    $minutes = ['attendees' => [$this->member->id], 'signers' => [$this->member->id], 'deliberations' => 'Se revisó el contrato.'];
    $this->actingAs($this->officer)->post("/comite/sesiones/$meeting/actas", $minutes)->assertRedirect()->assertValid();
    $version = DB::table('committee_minutes')->sole();
    expect($version->agreements)->toContain('aprobado', 'Revisión del contrato');
    $this->post("/comite/actas/{$version->id}/oficializar")->assertStatus(409);
    $this->actingAs($this->member)->post("/comite/actas/{$version->id}/firmar")->assertStatus(409);
    $this->post("/comite/actas/{$version->id}/revisar")->assertRedirect()->assertValid();
    $this->post("/comite/actas/{$version->id}/firmar")->assertRedirect()->assertValid();
    $this->actingAs($this->officer)->post("/comite/actas/{$version->id}/oficializar")->assertRedirect()->assertValid();
    $this->post("/comite/sesiones/$meeting/actas", $minutes)->assertStatus(409);
    $this->post("/comite/actas/{$version->id}/enmiendas", ['correction' => 'El contrato se revisó el martes.'])->assertRedirect()->assertValid();
    expect(DB::table('committee_minutes')->sole()->agreements)->toBe($version->agreements);
    $this->assertDatabaseCount('minute_amendments', 1);
});

it('revalida las cuentas y conserva los votos si cambia la elegibilidad antes de activar la emergencia', function (string $change) {
    $this->actingAs($this->member)->post('/comite/suplencias', $this->terms + ['emergency' => true] + $this->voting)->assertValid();
    $id = DB::table('committee_topics')->sole()->id;
    $url = "/comite/asuntos/$id/votar";
    $this->post($url, ['vote' => 'si'])->assertValid();
    match ($change) {
        'vencimiento' => $this->candidate->forceFill(['expires_at' => now()->subMinute()])->save(),
        'titular' => $this->officer->removeRole('oficial'),
        default => $this->candidate->assignRole($change),
    };
    $this->actingAs($this->second)->post($url, ['vote' => 'si'])->assertValid()->assertRedirect();
    $this->assertDatabaseCount('committee_votes', 2);
    $this->assertDatabaseHas('committee_topics', ['id' => $id, 'status' => $change === 'comite' ? 'pendiente_criterio' : 'no_activada']);
    $this->assertDatabaseHas('substitutions', ['topic_id' => $id, 'approved_at' => null]);
    expect($this->candidate->allows('manage', 'actions'))->toBeFalse();
})->with(['comite', 'tecnico', 'titular', 'vencimiento']);

it('limita el informe al período y a los permisos delegados e incluye las decisiones sobre evidencia', function () {
    $this->post('/comite/suplencias', ['emergency' => false, 'permissions' => ['evidence']] + $this->terms)->assertValid();
    $this->actingAs($this->candidate);
    Audit::record('evidence.approved', 'document_version', 15);
    Audit::record('evidence.extension.decide', 'evidence_event', 16);
    Audit::record('accion.avance', 'actions', 17);
    $this->travel(1)->day();
    Audit::record('evidence.promise', 'evidence_request', 18);
    $this->artisan('grc:revisar-riesgos')->assertSuccessful();
    $this->actingAs($this->officer)->get('/comite')->assertInertia(fn (AssertableInertia $p) => $p
        ->has('reports.0.events', 2)->where('reports.0.events.0.event', 'evidence.approved')
        ->where('reports.0.events.1.object_id', '16')->has('reports.0.pending', 0));
});
