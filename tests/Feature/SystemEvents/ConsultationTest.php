<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;

const SYSTEM_EVENT_PATH = '/bitacora/sistema';

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->member = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Empresa de pruebas', 'country' => 'CL']);
});

/** @param array<string, mixed> $details */
function consultationEvent(string $event, string $type, string $object, ?string $reason = null, array $details = [], string $result = 'ok'): void
{
    DB::selectOne('select tayka_append_event(?, ?, ?, ?, ?, ?::jsonb)', [
        $event, $type, $object, $result, $reason, json_encode((object) $details, JSON_THROW_ON_ERROR),
    ]);
}

it('exige sesión y autoriza al OSI antes de validar los filtros', function () {
    $this->get(SYSTEM_EVENT_PATH)->assertRedirect('/login');
    $this->actingAs($this->member)->get(SYSTEM_EVENT_PATH.'?request_id=incorrecta')->assertForbidden();
    $this->actingAs($this->officer)->get(SYSTEM_EVENT_PATH)->assertOk()->assertInertia(fn (Page $page) => $page
        ->component('Workspace/SystemEvents')->where('canInspect', true)->has('rows.data'));
    $this->assertDatabaseHas('audit_events', ['event' => 'system_events.read', 'user_id' => $this->officer->id]);
});

it('rechaza por URL directa los perfiles y roles sin lectura corporativa', function (string $identity) {
    if ($identity === 'P06') {
        $audit = DB::table('audits')->insertGetId([
            'name' => 'Comprobación independiente', 'company_id' => $this->company, 'starts_on' => today(),
            'ends_on' => today()->addMonth(), 'versions' => '[]',
        ]);
        DB::table('audit_readers')->insert(['audit_id' => $audit, 'user_id' => $this->member->id]);
    } elseif (str_starts_with($identity, 'P0')) {
        rbacGrant($this->member, $identity, $this->company);
    } elseif ($identity === 'local') {
        DB::table('privilege_requests')->insert([
            'user_id' => $this->member->id, 'requested_by' => $this->officer->id, 'resource' => 'audit_events',
            'company_id' => $this->company, 'action' => 'view', 'status' => 'granted',
            'starts_at' => now(), 'reason' => 'Consulta limitada a una empresa',
        ]);
    } else {
        $this->member->assignRole($identity);
    }
    $this->actingAs($this->member)->get(SYSTEM_EVENT_PATH.'?details=1')->assertForbidden();
})->with(['P02', 'P03', 'P04', 'P05', 'P06', 'tecnico', 'comite', 'local']);

it('entrega solo metadatos a la lectura corporativa y aplica la revocación inmediatamente', function (bool $profile) {
    $grant = ['user_id' => $this->member->id, 'requested_by' => $this->officer->id, 'action' => 'grant',
        'scope_kind' => 'G', 'status' => 'granted', 'starts_at' => now(), 'reason' => 'Consulta de actividad'];
    if ($profile) {
        $id = DB::table('permission_profiles')->insertGetId(['normalized_name' => 'consulta', 'created_at' => now()]);
        $version = DB::table('permission_profile_versions')->insertGetId([
            'profile_id' => $id, 'number' => 1, 'name' => 'Consulta', 'description' => 'Lectura de actividad',
            'edition' => 1, 'status' => 'published', 'created_at' => now(), 'published_at' => now(),
        ]);
        DB::table('permission_profile_items')->insert(['profile_version_id' => $version, 'code' => 'audit_events.view']);
        $grant += ['resource' => 'profile', 'profile_version_id' => $version];
    } else {
        $grant += ['resource' => 'permission', 'permission_code' => 'audit_events.view'];
    }
    $grantId = DB::table('privilege_requests')->insertGetId($grant);
    consultationEvent('data.update', 'example', '42', 'privilege_change', [
        'changes' => ['confidential_column' => ['redacted' => true], 'progress' => ['before' => 41, 'after' => 73]],
    ]);

    $url = SYSTEM_EVENT_PATH.'?type=example&object=42&details=1&canInspect=1';
    $this->actingAs($this->member)->get($url)->assertOk()->assertDontSee('confidential_column')->assertInertia(fn (Page $page) => $page
        ->where('canInspect', false)->where('rows.data.0.event', 'data.update')->where('rows.data.0.reason', 'privilege_change')
        ->missing('rows.data.0.details')->missing('rows.data.0.db_role')->missing('rows.data.0.prev_hash')->missing('rows.data.0.event_hash'));
    DB::table('privilege_requests')->where('id', $grantId)->update(['ends_at' => now()]);
    $this->get($url)->assertForbidden();
})->with([true, false]);

it('reconstruye el cambio por cuenta, señal, objeto y operación y recupera la solicitud correlacionada', function () {
    $request = (string) Str::uuid();
    DB::selectOne("select set_config('tayka.request_id', ?, true), set_config('tayka.actor_id', ?, true), set_config('tayka.source', 'web', true)", [$request, (string) $this->member->id]);
    consultationEvent('data.update', 'example', '42', 'privilege_change', [
        'changes' => ['progress' => ['before' => 0, 'after' => 73], 'notes' => ['redacted' => true]],
        'unexpected' => 'texto interno de prueba',
    ]);
    consultationEvent('request.completed', 'route', 'ejemplos/{id}', null, ['method' => 'POST', 'status' => 302]);
    DB::selectOne("select set_config('tayka.request_id', '', true), set_config('tayka.actor_id', '', true), set_config('tayka.source', '', true)");
    consultationEvent('data.update', 'example', '42', 'unattributed_change');
    consultationEvent('data.update', 'example', '43', 'privilege_change');
    consultationEvent('request.completed', 'route', 'ejemplos/{id}', 'access_denied', ['method' => 'DELETE', 'status' => 403], 'denied');

    $this->actingAs($this->officer)->get(SYSTEM_EVENT_PATH.'?type=example&object=42&event=data.update&reason=review&actor='.$this->member->id)
        ->assertOk()->assertDontSee('texto interno de prueba')->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 1)->where('rows.data.0.actor_id', $this->member->id)->where('rows.data.0.source', 'web')
        ->where('rows.data.0.reason', 'privilege_change')->where('rows.data.0.request_id', $request)
        ->where('rows.data.0.details.changes.progress.before', 0)->where('rows.data.0.details.changes.progress.after', 73)
        ->where('rows.data.0.details.changes.notes.redacted', true)->missing('rows.data.0.details.unexpected'));
    $this->get(SYSTEM_EVENT_PATH.'?request_id='.$request)->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 2)->where('rows.data.0.event', 'request.completed')->where('rows.data.0.details.method', 'POST')
        ->where('rows.data.0.details.status', 302)->where('rows.data.1.event', 'data.update'));
    $this->get(SYSTEM_EVENT_PATH.'?reason=unattributed_change&type=example')->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 1)->where('rows.data.0.actor_id', null)->where('rows.data.0.source', 'database')->has('rows.data.0.db_role'));
    $this->get(SYSTEM_EVENT_PATH.'?reason=access_denied&result=denied&object=ejemplos%2F%7Bid%7D')->assertInertia(fn (Page $page) => $page
        ->has('rows.data', 1)->where('rows.data.0.result', 'denied')->where('rows.data.0.details.status', 403));
});

it('ordena antes de paginar, conserva el corte y valida los filtros', function () {
    foreach (range(1, 42) as $number) {
        consultationEvent('data.insert', 'examples', (string) $number);
    }
    $url = SYSTEM_EVENT_PATH.'?type=examples&sort=object&direction=asc';
    $first = $this->actingAs($this->officer)->get($url)->assertOk()->inertiaProps('rows');
    expect($first['data'])->toHaveCount(40)->and($first['data'][1]['object_id'])->toBe('2')
        ->and($first['next_page_url'])->toContain('snapshot=', 'sort=object', 'type=examples');
    consultationEvent('data.insert', 'examples', '0');
    $second = $this->get($first['next_page_url'])->assertOk()->inertiaProps('rows');
    expect(array_column($second['data'], 'object_id'))->toBe(['41', '42']);
    $this->get(SYSTEM_EVENT_PATH.'?type=examples&sort=object&direction=desc')->assertInertia(fn (Page $page) => $page->where('rows.data.0.object_id', '42'));
    $this->get(SYSTEM_EVENT_PATH.'?sort=details&direction=no&actor=-1&request_id=abc&result=other&page=0&snapshot=-1')
        ->assertInvalid(['sort', 'direction', 'actor', 'request_id', 'result', 'page', 'snapshot']);
});

it('muestra al OSI la operación funcional y el ID de tarea, sin extender el detalle a datos sin formato seguro', function () {
    $job = (string) Str::uuid();
    consultationEvent('job.completed', 'job', 'TareaPrueba', 'job_failed', ['job_id' => $job], 'failed');
    consultationEvent('data.insert', 'audit_events', '584', null, [
        'operation' => 'accion.avance',
        'changes' => [
            'notes' => ['redacted' => true, 'before' => 'Contenido no proyectable'],
            'fields' => ['before' => null, 'after' => ['content' => 'Contenido no proyectable']],
        ],
        'method' => ['content' => 'Contenido no proyectable'],
        'job_id' => 'Contenido no proyectable',
    ]);
    $this->actingAs($this->officer)->get(SYSTEM_EVENT_PATH.'?reason=job_failed&object=TareaPrueba')->assertInertia(fn (Page $page) => $page
        ->where('rows.data.0.details.job_id', $job));
    $this->get(SYSTEM_EVENT_PATH.'?type=audit_events&object=584')->assertDontSee('Contenido no proyectable')
        ->assertInertia(fn (Page $page) => $page->where('rows.data.0.details.operation', 'accion.avance')
            ->where('rows.data.0.details.changes.notes.redacted', true)->where('rows.data.0.details.changes.fields.redacted', true)
            ->missing('rows.data.0.details.method')->missing('rows.data.0.details.job_id'));
});
