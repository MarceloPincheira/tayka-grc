<?php

use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Review\Models\ReviewCut;
use App\Review\Services\ReviewAssistant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::set('private', Storage::fake('review-'.DB::getDatabaseName()));
    $this->travelTo('2026-06-10 10:00:00');
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->reader = User::factory()->create();
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Entidad sintética', 'country' => 'CL']);
    $this->reviewAudit = DB::table('audits')->insertGetId(['company_id' => $this->company, 'name' => 'Revisión', 'starts_on' => '2026-06-01', 'ends_on' => '2026-06-15', 'versions' => '[]']);
    $this->reviewUrl = '/revision-direccion/'.$this->reviewAudit;
    $this->position = DB::table('positions')->insertGetId(['name' => 'Coordinación']);
    $this->reviewControl = DB::table('controls')->insertGetId(['code' => 'T.3', 'name' => 'Plazos']);
    $edition = DB::table('control_editions')->insertGetId(['control_id' => $this->reviewControl, 'framework' => 'annex', 'edition' => '2022']);
    $scope = DB::table('control_scopes')->insertGetId(['company_id' => $this->company, 'service' => 'Portal', 'period_from' => '2026-06-01', 'period_until' => '2026-08-01', 'processes' => 'Prueba', 'stakeholders' => 'Internos', 'needs' => 'Prueba']);
    $this->reviewDecision = DB::table('control_decisions')->insertGetId(['scope_id' => $scope, 'control_id' => $this->reviewControl, 'edition_id' => $edition, 'author_id' => $this->officer->id, 'applicable' => true, 'created_at' => now(), 'justification' => 'Prueba', 'owner_position_id' => $this->position]);
    $this->reviewFilter = ['date' => '2026-06-10', 'framework' => 'annex', 'scope_id' => $scope];
});

function directionEvidence(): int
{
    $period = ['period_from' => '2026-06-01', 'period_until' => '2026-06-10', 'due_on' => '2026-06-10', 'owner_position_id' => test()->position, 'title' => 'Respaldo'];
    $schedule = DB::table('evidence_schedules')->insertGetId($period + ['decision_ids' => json_encode([test()->reviewDecision]), 'interval_days' => 0]);
    $request = DB::table('evidence_requests')->insertGetId($period + ['schedule_id' => $schedule, 'decision_id' => test()->reviewDecision, 'company_id' => test()->company, 'status' => 'approved', 'original_due_on' => '2026-06-10']);
    VersionVault::store(test()->officer, 'Respaldo completo', ['company_id' => test()->company, 'kind' => 'evidence', 'request_id' => $request, 'title' => 'Respaldo'], ['valid_from' => '2026-06-01', 'valid_until' => '2026-06-13', 'reviewed_at' => now()], fn () => 'approved');
    $id = DB::table('document_versions')->max('id');
    DB::table('control_support')->insert(['decision_id' => test()->reviewDecision, 'version_id' => $id, 'created_at' => now()]);
    DB::table('audits')->update(['versions' => json_encode([$id])]);

    return $id;
}

it('diagnostica, conserva resultados y reglas, compara cortes y restringe respaldos', function () {
    $url = $this->reviewUrl;
    $this->getJson("$url/diagnostico?".http_build_query($this->reviewFilter))->assertOk()->assertSee('Sin evidencia');
    $version = directionEvidence();
    $cut = $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated()->json('id');
    DB::table('control_assessments')->insert(['decision_id' => $this->reviewDecision, 'owner_position_id' => $this->position, 'author_id' => $this->officer->id, 'implemented' => true, 'created_at' => now(), 'measure' => 'Revisar', 'justification' => 'Controlado']);
    $next = $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated()->json('id');
    $this->getJson("$url/cortes/$cut")->assertJsonPath('controls.0.coverage', 0)->assertJsonPath('controls.0.files.0.id', $version);
    $this->getJson("$url/cortes/$next")->assertJsonPath('controls.0.coverage', 100);
    DB::table('document_versions')->update(['damaged_at' => now()]);
    $this->getJson("$url/cortes/$cut")->assertJsonPath('partial', true)->assertJsonCount(0, 'controls.0.files');
    $this->actingAs($this->reader)->getJson("$url/cortes/$cut")->assertForbidden();
    $this->postJson("$url/cortes", $this->reviewFilter)->assertForbidden();
});

it('excluye del diagnóstico riesgos, hallazgos, acciones y vínculos posteriores al día de corte', function () {
    $end = '2026-06-10 23:59:59';
    $later = '2026-06-11 00:00:00';
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Activo sintético']);
    $risks = [];
    foreach ([$end, $later] as $created) {
        $risk = DB::table('risks')->insertGetId([
            'company_id' => $this->company, 'asset_id' => $asset, 'owner_position_id' => $this->position,
            'name' => 'Escenario '.$created, 'threat' => 'Falla', 'vulnerability' => 'Interrupción', 'created_at' => $created,
        ]);
        DB::table('risk_controls')->insert(['risk_id' => $risk, 'control_id' => $this->reviewControl]);
        $risks[] = $risk;
    }
    $finding = DB::table('findings')->insertGetId(['audit_id' => $this->reviewAudit, 'company_id' => $this->company, 'name' => 'Hallazgo posterior', 'kind' => 'hallazgo', 'versions' => '[]', 'created_at' => $later]);
    foreach ([
        ['risk', $risks[0], $end, $end],
        ['risk', $risks[0], $later, $end],
        ['risk', $risks[0], $end, $later],
        ['finding', $finding, $end, $end],
    ] as $index => [$type, $origin, $created, $linked]) {
        $action = DB::table('actions')->insertGetId(['name' => 'Acción '.$index, 'company_id' => $this->company, 'owner_position_id' => $this->position, 'due_on' => '2026-06-15', 'created_at' => $created]);
        DB::table('action_origins')->insert(['action_id' => $action, 'origin_type' => $type, 'origin_id' => $origin, 'created_at' => $linked]);
    }
    $this->travelTo($later);
    $url = $this->reviewUrl.'/diagnostico?';
    $this->getJson($url.http_build_query($this->reviewFilter))->assertOk()
        ->assertJsonCount(1, 'risks')->assertJsonCount(1, 'actions')->assertJsonPath('actions.0.name', 'Acción 0')
        ->assertJsonPath('measurements.risks.1', 1)->assertJsonPath('measurements.pending.1', 1);
    $this->getJson($url.http_build_query(['date' => '2026-06-11'] + $this->reviewFilter))->assertOk()
        ->assertJsonCount(2, 'risks')->assertJsonCount(4, 'actions');
});

it('limita el expediente por lector, autorización, plazo y respaldo vigente', function () {
    $version = directionEvidence();
    $url = $this->reviewUrl;
    DB::table('audit_readers')->insert(['user_id' => $this->reader->id, 'audit_id' => $this->reviewAudit]);
    $input = ['reader_id' => $this->reader->id, 'versions' => [$version]];
    $id = $this->postJson("$url/expedientes", $input)->assertCreated()->json('id');
    $this->actingAs($this->reader)->getJson("$url/expedientes/$id")->assertOk()->assertJsonPath('index.0.code', 'T.3');
    $this->get("$url/expedientes/$id/descarga")->assertDownload();
    $this->postJson("$url/expedientes", $input)->assertForbidden();
    $this->travelTo('2026-06-14');
    $this->get("$url/expedientes/$id/descarga")->assertForbidden()->assertDontSee('Respaldo');
    $this->actingAs($this->officer)->postJson("$url/expedientes", $input)->assertForbidden();
    $this->assertDatabaseHas('audit_events', ['event' => 'expedientes.denied']);
});

it('reutiliza la versión elegida de una lista sin heredar respuestas', function () {
    $url = $this->reviewUrl;
    $list = ['name' => 'Lista', 'questions' => [['question' => '¿Está vigente?', 'criterion' => 'Anual', 'expected' => 'Acta']]] + array_diff_key($this->reviewFilter, ['date' => null]);
    $template = $this->postJson("$url/plantillas", $list)->assertCreated()->json('id');
    $id = $this->postJson("$url/listas", compact('template'))->assertCreated()->json('id');
    $this->postJson("$url/respuestas", ['list' => $id, 'point' => 0, 'result' => 'cumple', 'text' => 'Comprobado'])->assertCreated();
    $list['questions'][0]['question'] = '¿Hay registros?';
    $this->postJson("$url/plantillas", $list)->assertCreated()->assertJsonPath('revision', 2);
    $this->getJson("$url/listas/$id")->assertJsonPath('questions.0.question', '¿Está vigente?')->assertJsonPath('answers.0.text', 'Comprobado');
    $audit = DB::table('audits')->insertGetId(['company_id' => $this->company, 'name' => 'Otra', 'starts_on' => '2026-06-16', 'ends_on' => '2026-06-30', 'versions' => '[]']);
    $url = "/revision-direccion/$audit";
    $next = $this->postJson("$url/listas", compact('template'))->assertCreated()->json('id');
    $this->getJson("$url/listas/$next")->assertJsonCount(0, 'answers');
    $this->actingAs($this->reader)->getJson("$url/listas/$next")->assertForbidden();
});

it('formaliza un acta, conserva enmiendas y arrastra acuerdos sin duplicar acciones', function () {
    $url = $this->reviewUrl;
    $cut = $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated()->json('id');
    $input = compact('cut') + ['participants' => 'Dirección', 'changes' => 'Reorganización', 'risks' => 'Sin cambios', 'objectives' => 'Cobertura', 'results' => 'Auditoría', 'performance' => 'Parcial', 'opportunities' => 'Revisar', 'decisions' => 'Programar', 'resources' => 'Equipo'];
    $minute = $this->postJson("$url/actas", $input)->assertCreated()->json('id');
    $this->postJson("$url/enmiendas", compact('minute') + ['text' => 'Aclaración'])->assertCreated();
    $action = DB::table('actions')->insertGetId(['name' => 'Corregir', 'company_id' => $this->company, 'owner_position_id' => $this->position, 'due_on' => '2026-06-09', 'progress' => 40]);
    $id = $this->postJson("$url/acuerdos", compact('minute', 'action') + ['text' => 'Acuerdo'])->assertCreated()->json('id');
    $this->postJson("$url/cerrar", compact('id'))->assertUnprocessable();
    $this->getJson("$url/seguimiento")->assertJsonPath('pending.0.progress', 40)->assertJsonPath('pending.0.late', true)->assertJsonPath('minutes.0.amendments.0.text', 'Aclaración')->assertSee('Programar');
    $this->assertDatabaseCount('actions', 1);
});

it('emite desde el mismo corte y plantilla, personaliza indicadores y revoca la descarga', function () {
    $url = $this->reviewUrl;
    directionEvidence();
    $cut = $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated()->json('id');
    $this->postJson("$url/indicadores", ['metrics' => [['key' => 'coverage', 'goal' => 85, 'threshold' => 60]]])->assertCreated();
    $this->getJson("$url/cortes/$cut")->assertJsonPath('metrics.0.goal', 85)->assertJsonPath('metrics.0.met', false);
    foreach (['docx' => 'PK', 'pdf' => '%PDF'] as $format => $prefix) {
        $id = $this->postJson("$url/informes", compact('cut', 'format') + ['template' => 'direccion-v1'])->assertCreated()->json('id');
        expect($this->get("$url/informes/$id")->assertDownload()->getContent())->toStartWith($prefix);
    }
    $this->assertDatabaseCount('review_reports', 2);
    DB::table('document_versions')->update(['damaged_at' => now()]);
    $this->get("$url/informes/$id")->assertForbidden();
    $this->postJson("$url/informes", compact('cut', 'format') + ['template' => 'direccion-v1'])->assertForbidden();
    $this->assertDatabaseHas('audit_events', ['event' => 'informes.denied']);
});

it('mantiene la afirmación sin fuentes como pendiente sin emitir ni formalizar', function () {
    $cut = $this->postJson($this->reviewUrl.'/cortes', $this->reviewFilter)->assertCreated()->json('id');
    $proposal = app(ReviewAssistant::class)->propose($this->officer, 'corte', $cut, [], 'Revisar conclusión');
    $this->getJson($this->reviewUrl."/cortes/$cut")->assertJsonPath('suggestions.0.unsupported', true);
    $this->postJson($this->reviewUrl.'/dictamen', $proposal + ['accept' => true, 'text' => 'Afirmación'])->assertUnprocessable();
    $this->assertDatabaseCount('review_reports', 0);
    $this->assertDatabaseCount('review_minutes', 0);
});

it('enlaza controles, obligaciones y riesgos afectados sin volver a atribuir el resultado previo', function () {
    $doc = ['title' => 'Procedimiento', 'kind' => 'procedure', 'company_id' => $this->company, 'valid_from' => '2026-06-01', 'valid_until' => '2027-01-01'];
    $this->post('/evidencias/documentos', $doc + ['markdown' => 'Plazo anterior'])->assertValid();
    $v = DB::table('document_versions')->sole();
    DB::table('control_assessments')->insert(['decision_id' => $this->reviewDecision, 'document_version_id' => $v->id, 'owner_position_id' => $this->position, 'author_id' => $this->officer->id, 'implemented' => true, 'created_at' => now(), 'measure' => 'Cotejo', 'justification' => 'Vigente']);
    DB::table('legal_obligations')->insert(['decision_id' => $this->reviewDecision, 'regulation' => 'Regla ficticia', 'article' => '1', 'duty' => 'Comprobar', 'owner_position_id' => $this->position, 'author_id' => $this->officer->id, 'valid_from' => '2026-01-01', 'valid_until' => '2027-01-01', 'version_id' => $v->id, 'status' => 'vigente']);
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Servicio']);
    $risk = DB::table('risks')->insertGetId(['company_id' => $this->company, 'asset_id' => $asset, 'name' => 'Interrupción', 'owner_position_id' => $this->position, 'threat' => 'Pérdida', 'vulnerability' => 'Plazo']);
    DB::table('risk_controls')->insert(['risk_id' => $risk, 'control_id' => $this->reviewControl]);
    $this->post('/evidencias/documentos', $doc + ['markdown' => 'Plazo nuevo', 'document_id' => $v->document_id, 'base_version_id' => $v->id])->assertValid();
    $next = DB::table('document_versions')->max('id');
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$next/transicion", compact('action'))->assertValid();
    }
    $url = "/revision-documental/$next";
    $links = $this->getJson($url)->assertJsonCount(3, 'references')->json('references');
    foreach ($links as $ref => $link) {
        expect($link['version'])->toBe($v->id);
        $this->postJson("$url/impacto", compact('ref') + ['owner_id' => $this->officer->id, 'text' => 'Revisar plazo', 'required' => true])->assertCreated();
    }
    $this->getJson($url)->assertJsonCount(3, 'impacts');
    $this->assertDatabaseHas('control_assessments', ['document_version_id' => $v->id, 'implemented' => true]);
    $this->assertDatabaseMissing('control_assessments', ['document_version_id' => $next]);
});

it('detecta prueba no conforme, respaldo vencido y variación de cobertura de tres a cuatro de cinco', function () {
    $version = directionEvidence();
    $measure = DB::table('control_measures')->insertGetId(['name' => 'Prueba', 'procedure' => 'Probar', 'steps' => '["Verificar"]', 'owner_position_id' => $this->position, 'interval_days' => 30, 'first_due_on' => '2026-06-01', 'created_at' => now()]);
    DB::table('control_measure_decisions')->insert(['measure_id' => $measure, 'decision_id' => $this->reviewDecision]);
    DB::table('control_measure_runs')->insert(['measure_id' => $measure, 'decision_id' => $this->reviewDecision, 'version_id' => $version, 'performed_on' => '2026-06-09', 'results' => '["fail"]', 'notes' => 'Hallazgo', 'author_id' => $this->officer->id, 'created_at' => now()]);
    $this->travelTo('2026-06-14 10:00:00');
    $filters = ['date' => '2026-06-14'] + $this->reviewFilter;
    foreach (range(1, 4) as $number) {
        $company = DB::table('companies')->insertGetId(['name' => 'Empresa sintética '.$number, 'country' => 'CL']);
        $scope = DB::table('control_scopes')->insertGetId(['company_id' => $company, 'service' => 'Portal', 'period_from' => '2026-06-01', 'period_until' => '2026-08-01', 'processes' => 'Prueba', 'stakeholders' => 'Internos', 'needs' => 'Prueba']);
        $decision = DB::table('control_decisions')->insertGetId(['scope_id' => $scope, 'control_id' => $this->reviewControl, 'edition_id' => DB::table('control_editions')->value('id'), 'author_id' => $this->officer->id, 'applicable' => true, 'created_at' => now(), 'justification' => 'Prueba', 'owner_position_id' => $this->position]);
        if ($number < 4) {
            DB::table('control_assessments')->insert(['decision_id' => $decision, 'owner_position_id' => $this->position, 'author_id' => $this->officer->id, 'implemented' => true, 'created_at' => now(), 'measure' => 'Revisar', 'justification' => 'Controlado']);
        }
    }
    $url = $this->reviewUrl;
    $cut = $this->postJson("$url/cortes", $filters)->assertCreated()->json('id');
    DB::table('control_assessments')->insert(['decision_id' => $this->reviewDecision, 'owner_position_id' => $this->position, 'author_id' => $this->officer->id, 'implemented' => true, 'created_at' => now(), 'measure' => 'Revisar', 'justification' => 'Controlado']);
    $second = $this->postJson("$url/cortes", $filters)->assertCreated()->json('id');
    $first = $this->getJson("$url/cortes/$cut")->assertJsonPath('controls.0.coverage', 60)->assertJsonPath('controls.0.company_count', 5)->json();
    expect($first['controls'][0]['gaps'])->toContain('Evidencia vencida', 'Prueba no conforme');
    $this->getJson("$url/cortes/$second")->assertJsonPath('controls.0.coverage', 80);
    $this->getJson("$url/diagnostico?".http_build_query($filters))->assertJsonPath('controls.0.tests.0.measure_id', $measure);
});

it('incluye acciones correctivas abiertas de la prueba y descarta simulaciones privadas', function () {
    $version = directionEvidence();
    $measure = DB::table('control_measures')->insertGetId(['name' => 'Muestreo', 'procedure' => 'Inspeccionar', 'steps' => '["Verificar"]', 'owner_position_id' => $this->position, 'interval_days' => 30, 'first_due_on' => '2026-06-01', 'created_at' => now()]);
    DB::table('control_measure_decisions')->insert(['measure_id' => $measure, 'decision_id' => $this->reviewDecision]);
    $run = DB::table('control_measure_runs')->insertGetId(['measure_id' => $measure, 'decision_id' => $this->reviewDecision, 'version_id' => $version, 'performed_on' => '2026-06-09', 'results' => '["fail"]', 'notes' => 'Revisar', 'author_id' => $this->officer->id, 'created_at' => now()]);
    $action = DB::table('actions')->insertGetId(['name' => 'Ajustar plazo', 'company_id' => $this->company, 'owner_position_id' => $this->position, 'due_on' => '2026-06-09', 'progress' => 40]);
    DB::table('corrective_runs')->insert(['action_id' => $action, 'run_id' => $run, 'created_by' => $this->officer->id, 'created_at' => now()]);
    $asset = DB::table('assets')->insertGetId(['company_id' => $this->company, 'name' => 'Servicio']);
    $risk = DB::table('risks')->insertGetId(['company_id' => $this->company, 'asset_id' => $asset, 'name' => 'Interrupción', 'owner_position_id' => $this->position, 'threat' => 'Pérdida', 'vulnerability' => 'Plazo']);
    DB::table('risk_controls')->insert(['risk_id' => $risk, 'control_id' => $this->reviewControl]);
    foreach (['inherente', 'simulacion'] as $kind) {
        DB::table('risk_assessments')->insert(['risk_id' => $risk, 'user_id' => $this->reader->id, 'kind' => $kind, 'score' => 4, 'scale' => 3, 'likelihood' => 2, 'impact' => 2, 'assessed_on' => '2026-06-09', 'support' => '[]', 'justification' => 'Evaluación']);
    }
    $this->getJson($this->reviewUrl.'/diagnostico?'.http_build_query($this->reviewFilter))->assertOk()->assertJsonPath('risks.0.kind', 'inherente')->assertJsonPath('actions.0.id', $action)->assertJsonPath('controls.0.tests.0.action', $action);
});

it('vincula solo conclusiones revisadas de un corte a su informe y conserva su fuente', function () {
    $url = $this->reviewUrl;
    $cut = $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated()->json('id');
    $assistant = app(ReviewAssistant::class);
    $source = $assistant->share($this->officer, 'corte', $cut);
    $suggestion = $assistant->propose($this->officer, 'corte', $cut, [['id' => $cut, 'type' => 'corte', 'fragment' => 'Plazos'] + $source], 'Revisar cumplimiento');
    $input = compact('cut') + ['format' => 'docx', 'template' => 'direccion-v1', 'conclusions' => [$suggestion['id']]];
    $this->postJson("$url/informes", $input)->assertForbidden();
    $this->postJson("$url/dictamen", $suggestion + ['accept' => true, 'text' => 'Comprobar los plazos anuales'])->assertCreated();
    $id = $this->postJson("$url/informes", $input)->assertCreated()->json('id');
    $file = $this->get("$url/informes/$id")->assertDownload()->getContent();
    $tmp = tmpfile();
    fwrite($tmp, $file);
    $zip = new ZipArchive;
    $zip->open(stream_get_meta_data($tmp)['uri']);
    $xml = (string) $zip->getFromName('word/document.xml');
    expect($xml)->toContain('Comprobar los plazos anuales', 'Plazos');
    expect(str_contains($xml, 'Revisar cumplimiento'))->toBeFalse();
    $zip->close();
    fclose($tmp);
});

it('exige acceso al corte para acuerdos de un acta al consultar y al cerrar', function () {
    $url = $this->reviewUrl;
    $version = directionEvidence();
    $cut = $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated()->json('id');
    $input = compact('cut') + ['participants' => 'Dirección', 'changes' => 'Reorganización', 'risks' => 'Sin cambios', 'objectives' => 'Cobertura', 'results' => 'Auditoría', 'performance' => 'Parcial', 'opportunities' => 'Revisar', 'decisions' => 'Programar', 'resources' => 'Equipo'];
    $minute = $this->postJson("$url/actas", $input)->assertCreated()->json('id');
    $action = DB::table('actions')->insertGetId(['name' => 'Corregir', 'company_id' => $this->company, 'owner_position_id' => $this->position, 'due_on' => '2026-06-09', 'progress' => 100, 'versions' => json_encode([$version])]);
    $id = $this->postJson("$url/acuerdos", compact('minute', 'action') + ['text' => 'Acuerdo privado'])->assertCreated()->json('id');
    DB::table('document_versions')->where('id', $version)->update(['damaged_at' => now()]);
    $this->getJson("$url/seguimiento")->assertJsonCount(0, 'minutes')->assertJsonCount(0, 'pending')->assertDontSee('Acuerdo privado');
    $this->postJson("$url/cerrar", ['id' => $id, 'version_id' => $version])->assertForbidden();
    DB::table('document_versions')->where('id', $version)->update(['damaged_at' => null]);
    $this->postJson("$url/cerrar", ['id' => $id, 'version_id' => $version])->assertCreated();
    $this->getJson("$url/seguimiento")->assertJsonCount(0, 'pending')->assertJsonPath('closed.0.version_id', $version);
});

it('congela fórmulas y cifras, detecta sustituciones del respaldo y protege el informe', function () {
    $version = directionEvidence();
    $url = $this->reviewUrl;
    $cut = $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated()->json('id');
    $snapshot = ReviewCut::query()->findOrFail($cut)->snapshot;
    expect($snapshot['measurements']['coverage'][1])->toEqual(0)
        ->and($snapshot['measurements']['coverage'][3])->toContain('corporativas');
    DB::table('document_versions')->where('id', $version)->update(['sha256' => str_repeat('0', 64)]);
    $this->getJson("$url/cortes/$cut")->assertJsonPath('partial', true)->assertJsonCount(0, 'controls.0.files');
    $this->postJson("$url/informes", compact('cut') + ['format' => 'pdf', 'template' => 'auditoria-v1'])->assertForbidden();
});

it('publica para P06 solo la selección de su encargo sin descarga de originales y revalida cada respaldo', function () {
    $version = directionEvidence();
    $grant = [
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'decided_by' => $this->officer->id,
        'resource' => 'auditor', 'action' => 'grant', 'status' => 'granted', 'scope_kind' => 'R', 'scope_type' => 'audits',
        'company_id' => $this->company, 'resource_id' => $this->reviewAudit, 'reason' => 'Lectura interna',
        'starts_at' => now(), 'ends_at' => now()->addDay(), 'granted_at' => now(),
    ];
    $request = DB::table('privilege_requests')->insertGetId($grant);
    $url = $this->reviewUrl;
    $this->getJson("$url/catalogo")->assertJsonPath('readers.0.id', $this->reader->id);
    $id = $this->postJson("$url/expedientes", ['reader_id' => $this->reader->id, 'versions' => [$version]])->assertCreated()->json('id');
    $path = "$url/expedientes/$id";
    $this->actingAs($this->reader)->getJson($path)->assertOk()->assertJsonPath('index.0.code', 'T.3')->assertJsonPath('downloadable', false);
    $this->get("$path/descarga")->assertForbidden();
    $this->get("/evidencias/versiones/$version")->assertForbidden();
    DB::table('audits')->update(['versions' => '[]']);
    $this->getJson($path)->assertForbidden();
    DB::table('audits')->update(['versions' => json_encode([$version])]);
    DB::table('privilege_requests')->where('id', $request)->update(['status' => 'revoked']);
    $this->getJson($path)->assertForbidden();
    DB::table('privilege_requests')->insert($grant);
    $this->getJson($path)->assertForbidden();
});

it('separa la lectura de auditoría, el diagnóstico, la conservación del corte y la configuración de plantillas', function () {
    $url = $this->reviewUrl;
    $permit = fn (string $code) => DB::table('privilege_requests')->insert([
        'user_id' => $this->reader->id, 'requested_by' => $this->officer->id, 'resource' => 'permission',
        'action' => 'grant', 'permission_code' => $code, 'company_id' => $this->company, 'resource_id' => $this->reviewAudit,
        'scope_kind' => 'R', 'scope_type' => 'audits', 'starts_at' => now(), 'reason' => 'Revisión', 'status' => 'granted',
    ]);
    $permit('audits.view');
    $this->actingAs($this->reader)->getJson("$url/catalogo")->assertForbidden();
    $permit('direction.view');
    $this->getJson("$url/catalogo")->assertOk();
    $this->postJson("$url/cortes", $this->reviewFilter)->assertForbidden();
    $permit('direction.snapshot');
    $this->postJson("$url/cortes", $this->reviewFilter)->assertCreated();
    $this->postJson("$url/plantillas", ['name' => 'Lista', 'questions' => [['question' => '¿Está vigente?', 'criterion' => 'Anual', 'expected' => 'Acta']]] + array_diff_key($this->reviewFilter, ['date' => null]))->assertForbidden();
});
