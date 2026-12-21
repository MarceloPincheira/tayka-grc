<?php

use App\Compliance\Services\IsoCatalog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

function referenceEntry(int $control, string $edition = IsoCatalog::EDITION): int
{
    $id = DB::table('control_editions')->insertGetId([
        'control_id' => $control, 'framework' => 'annex', 'edition' => $edition, 'guidance' => 'Propósito sintético',
    ]);
    DB::table('iso_references')->insert([
        'edition_id' => $id, 'section' => 'Familia sintética', 'statement' => 'Texto limitado de prueba',
        'page' => 19, 'end_page' => 19, 'guide_title' => 'Título del ejercicio', 'purpose' => 'Propósito sintético',
        'guidance' => 'Guía limitada de prueba', 'additional' => 'Nota limitada de prueba', 'guide_page' => 21,
        'guide_end_page' => 24, 'sha27001' => str_repeat('a', 64), 'sha27002' => str_repeat('b', 64),
    ]);

    return $id;
}

beforeEach(function () {
    $this->travelTo('2026-06-01 10:00:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['country' => 'CL', 'name' => 'Prueba']);
});

it('permite al gestor consultar una edición puntual sin enviar el texto completo en el catálogo ni guardarlo en bitácora', function () {
    $control = DB::table('controls')->insertGetId(['code' => 'A.5.1', 'name' => 'Ejercicio']);
    $id = referenceEntry($control);
    $manual = DB::table('control_editions')->insertGetId(['control_id' => $control, 'edition' => 'Manual', 'framework' => 'annex']);
    $this->actingAs($this->officer)->get('/controles?catalog=iso')->assertOk()
        ->assertDontSee('limitada de prueba')->assertDontSee('limitado de prueba')
        ->assertInertia(fn (Page $page) => $page->has('matrix', 0)->has('editions', 2)
            ->where('editions.0.iso', true)->where('editions.0.section', 'Familia sintética')
            ->where('editions.1.iso', false)->missing('editions.0.statement')->missing('editions.0.additional'));
    $this->getJson("/controles/referencias/$manual")->assertNotFound();
    $response = $this->getJson("/controles/referencias/$id")->assertOk()->assertExactJson([
        'code' => 'A.5.1', 'name' => 'Ejercicio', 'edition' => IsoCatalog::EDITION, 'framework' => 'annex',
        'section' => 'Familia sintética', 'statement' => 'Texto limitado de prueba', 'page' => 19, 'end_page' => 19,
        'guide_title' => 'Título del ejercicio', 'purpose' => 'Propósito sintético', 'guidance' => 'Guía limitada de prueba',
        'additional' => 'Nota limitada de prueba', 'guide_page' => 21, 'guide_end_page' => 24,
    ]);
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $log = DB::table('audit_events')->where('event', 'iso.reference.view')->sole();
    expect($log->user_id)->toBe($this->officer->id)->and($log->object_id)->toBe((string) $id)
        ->and(json_decode($log->changes, true))->toBe(['date' => '2026-06-01']);
    $this->assertDatabaseCount('control_decisions', 0)->assertDatabaseCount('control_assessments', 0);
});

it('comprueba empresa, control, edición, período y permiso actual al consultar una celda', function (string $action) {
    $control = DB::table('controls')->insertGetId(['code' => 'A.5.1', 'name' => 'Ejercicio']);
    $other = DB::table('controls')->insertGetId(['code' => 'A.5.2', 'name' => 'Segundo ejercicio']);
    $id = referenceEntry($control);
    $unused = referenceEntry($control, 'Otra edición');
    $otherId = referenceEntry($other);
    $scope = DB::table('control_scopes')->insertGetId([
        'company_id' => $this->company, 'service' => 'Producto', 'period_from' => '2026-05-01', 'period_until' => '2026-06-30',
        'processes' => 'Proceso', 'stakeholders' => 'Cliente', 'needs' => 'Necesidad',
    ]);
    foreach ([$control => $id, $other => $otherId] as $key => $edition) {
        DB::table('control_decisions')->insert([
            'scope_id' => $scope, 'control_id' => $key, 'edition_id' => $edition, 'author_id' => $this->officer->id,
            'applicable' => true, 'justification' => 'Ejemplo', 'created_at' => now(),
        ]);
    }
    $url = "/controles/referencias/$id";
    $this->getJson($url)->assertUnauthorized();
    $this->actingAs($this->reader)->getJson($url.'?user_id='.$this->officer->id)->assertForbidden()->assertDontSee('limitado');
    $company = DB::table('companies')->insertGetId(['country' => 'PE', 'name' => 'Otra empresa']);
    $grant = DB::table('privilege_requests')->insertGetId([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'control', 'action' => $action,
        'resource_id' => $control, 'company_id' => $company, 'status' => 'granted', 'starts_at' => now(),
        'ends_at' => now()->addMonths(2), 'reason' => 'Revisión',
    ]);
    $this->getJson($url.'?company_id='.$this->company)->assertForbidden();
    DB::table('privilege_requests')->where('id', $grant)->update(['company_id' => $this->company]);
    $this->get('/controles')->assertInertia(fn (Page $page) => $page->has('editions', 0)->has('matrix', 1)
        ->where('matrix.0.cells.0.iso', true)->where('matrix.0.cells.0.edition_id', $id)
        ->where('matrix.0.cells.0.guidance', 'Propósito sintético')->missing('matrix.0.cells.0.statement'));
    $this->getJson($url)->assertOk()->assertJsonPath('statement', 'Texto limitado de prueba');
    $this->getJson("/controles/referencias/$unused")->assertForbidden();
    $this->getJson("/controles/referencias/$otherId")->assertForbidden();
    $this->getJson($url.'?date=ayer')->assertUnprocessable();
    $this->getJson($url.'?date=2026-05-31')->assertForbidden();
    $this->travelTo('2026-07-01 10:00:00');
    $this->getJson($url)->assertForbidden();
    $this->getJson($url.'?date=2026-06-01')->assertOk();
    $this->travelTo('2026-08-01 10:00:00');
    $this->getJson($url.'?date=2026-06-01')->assertForbidden()->assertDontSee('limitada');
    $this->assertDatabaseHas('audit_events', ['event' => 'iso.reference.denied', 'user_id' => $this->reader->id, 'result' => 'denied']);
})->with(['view', 'update']);
