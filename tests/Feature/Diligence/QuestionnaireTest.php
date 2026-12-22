<?php

use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Models\User;
use App\Support\Queries\NoticeVisibility;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->company = DB::table('companies')->insertGetId(['name' => 'Norte', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
    $this->actingAs($this->officer);
    Storage::fake('private');
});

function diligenceHolder(User $user, int $company, int $position, ?int $area = null): int
{
    $person = DB::table('people')->insertGetId(['name' => $user->name]);
    $user->forceFill(['person_id' => $person])->save();
    $area ??= DB::table('areas')->insertGetId(['name' => 'Área '.$person]);
    DB::table('assignments')->insert([
        'company_id' => $company, 'person_id' => $person, 'area_id' => $area, 'position_id' => $position, 'starts_at' => now(),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisión '.$person]),
    ]);

    return $area;
}

function diligencePermissions(User $user, User $officer, int $company): void
{
    foreach (['view', 'update'] as $permission) {
        DB::table('privilege_requests')->insert(['company_id' => $company, 'user_id' => $user->id, 'requested_by' => $officer->id,
            'resource' => 'diligence', 'action' => $permission, 'status' => 'granted', 'reason' => 'Revisar', 'starts_at' => now()]);
    }
}

/**
 * @return array{
 *     company_id: int, recipient: string, title: string, direction: string,
 *     scope: string, period_from: string, period_until: string, questions: string
 * }
 */
function questionnaireFixture(int $company): array
{
    return ['company_id' => $company, 'recipient' => 'Banco', 'title' => 'Renovación', 'direction' => 'recibido',
        'scope' => 'Pagos', 'period_from' => today()->startOfMonth()->toDateString(), 'period_until' => today()->endOfMonth()->toDateString(),
        'questions' => 'A01 | ¿Hay autenticación?'];
}

function sharedPolicy(int $company, User $user, string $body): int
{
    $doc = DB::table('documents')->insertGetId(['company_id' => $company, 'title' => 'Política de pagos', 'kind' => 'policy']);
    Storage::disk('private')->put('compliance/pagos', Crypt::encryptString(base64_encode($body)));

    return DB::table('document_versions')->insertGetId([
        'company_id' => $company, 'document_id' => $doc, 'author_id' => $user->id, 'title' => 'Pagos', 'number' => 1, 'status' => 'published',
        'object_key' => 'compliance/pagos', 'sha256' => hash('sha256', $body), 'bytes' => strlen($body), 'mime' => 'text/plain',
        'valid_from' => today(), 'valid_until' => today()->addDays(2), 'created_at' => now(), 'confirmed_at' => now(), 'published_at' => now(),
    ]);
}

it('distingue la dirección y los cambios y solo recupera como borrador las respuestas iguales', function () {
    $data = questionnaireFixture($this->company);
    $this->post('/terceros', ['questions' => "A01 | ¿Hay autenticación?\nA02 | ¿Hay respaldo?"] + $data)->assertRedirect()->assertValid();
    $parent = Questionnaire::sole();
    foreach (Answer::all() as $row) {
        $this->post("/terceros/preguntas/$row->id/responder", ['answer' => 'Sí', 'metric' => 'Cobertura', 'value' => '96 %'])->assertRedirect()->assertValid();
    }
    $this->post("/terceros/$parent->id/revisar")->assertRedirect()->assertValid();
    $this->post('/terceros', ['questions' => "A01 | ¿Hay autenticación?\nA02 | ¿Se prueba el respaldo?\nA03 | ¿Hay plan?", 'previous_id' => $parent->id] + $data)->assertRedirect()->assertValid();
    $id = Questionnaire::latest('id')->firstOrFail()->id;
    $this->get("/terceros?id=$id")->assertInertia(fn (AssertableInertia $page) => $page->where('answers.0.comparison', 'igual')->where('answers.0.answer', 'Sí')
        ->where('answers.0.metric', 'Cobertura')->where('answers.0.value', '96 %')->where('answers.1.value', null)
        ->where('answers.0.answered_at', null)->where('answers.1.comparison', 'modificada')->where('answers.1.answer', null)->where('answers.2.comparison', 'nueva'));
    $this->post("/terceros/$id/revisar")->assertInvalid('answer');
    $this->post('/terceros', ['previous_id' => $parent->id, 'direction' => 'solicitado'] + $data)->assertForbidden();
    $this->post('/terceros', ['direction' => 'solicitado'] + $data)->assertValid();
    $this->assertDatabaseHas('diligence_questionnaires', ['direction' => 'solicitado']);
    $this->actingAs(User::factory()->create())->get('/terceros')->assertForbidden();
});

it('compara solo métricas de períodos y alcances equivalentes y exige aclaración del oficial', function () {
    $data = questionnaireFixture($this->company);
    foreach ([['Pagos', '31'], ['Infraestructura', '10'], ['Pagos', '22']] as [$scope,$number]) {
        $this->post('/terceros', ['scope' => $scope] + $data)->assertValid();
        $a = Answer::latest('id')->firstOrFail();
        $this->post("/terceros/preguntas/$a->id/responder", ['answer' => 'Personas', 'metric' => 'plantilla', 'value' => $number])->assertValid();
        if ($number === '22') {
            $this->get("/terceros?id=$a->questionnaire_id")->assertInertia(fn (AssertableInertia $p) => $p->has('discrepancies', 1)->has('discrepancies.0', 2));
            $this->post("/terceros/$a->questionnaire_id/revisar")->assertInvalid('clarification');
            $this->post("/terceros/$a->questionnaire_id/revisar", ['clarification' => 'Se excluye personal externo.'])->assertValid();
        } else {
            $this->post("/terceros/$a->questionnaire_id/revisar")->assertValid();
        }
        $this->post("/terceros/preguntas/$a->id/responder", ['answer' => 'Cambio'])->assertStatus(409);
    }
});

it('asigna preguntas y plazos al área sin ampliar permisos de otra empresa', function () {
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $a = Answer::sole();
    $person = DB::table('people')->insertGetId(['name' => 'Eva']);
    $user = User::factory()->create(['person_id' => $person]);
    $area = DB::table('areas')->insertGetId(['name' => 'Seguridad']);
    DB::table('assignments')->insert([
        'company_id' => $this->company, 'person_id' => $person, 'area_id' => $area, 'starts_at' => now(),
        'position_id' => $this->position,
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Revisión']),
    ]);
    $task = ['owner_position_id' => $this->position, 'area_id' => $area, 'due_on' => today()->addDay()->toDateString()];
    $this->post("/terceros/preguntas/$a->id/asignar", $task)->assertInvalid('owner_position_id');
    $this->post("/terceros/preguntas/$a->id/asignar", $task + ['owner_id' => $user->id])->assertInvalid('owner_id');
    diligencePermissions($user, $this->officer, $this->company);
    $this->post("/terceros/preguntas/$a->id/asignar", $task)->assertValid();
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $user->id, 'url' => "/terceros?id=$a->questionnaire_id#pregunta-$a->id"]);
    $company = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'AR']);
    $this->post('/terceros', questionnaireFixture($company))->assertValid();
    $this->actingAs($user)->get('/terceros')->assertInertia(fn (AssertableInertia $p) => $p->has('records', 1));
    $this->post("/terceros/preguntas/$a->id/responder", ['answer' => 'Sí'])->assertValid();
    $this->post("/terceros/$a->questionnaire_id/revisar")->assertForbidden();
    $this->get('/terceros?id='.Questionnaire::max('id'))->assertForbidden();
    DB::table('assignments')->where('person_id', $person)->update(['ends_at' => now()]);
    $this->get("/terceros?id=$a->questionnaire_id")->assertInertia(fn (AssertableInertia $p) => $p->where('answers.0.editable', false));
    $this->post("/terceros/preguntas/$a->id/responder", ['answer' => 'Otro valor'])->assertForbidden();
    expect($a->refresh()->answer)->toBe('Sí');
});

it('traspasa la pregunta pendiente solo a titulares con cargo, empresa, área y permisos coincidentes', function () {
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $answer = Answer::sole();
    $url = "/terceros/preguntas/$answer->id";
    [$first, $partner, $replacement, $otherArea, $otherPosition, $otherCompany, $noGrant] = User::factory()->count(7)->create();
    $area = diligenceHolder($first, $this->company, $this->position);
    diligenceHolder($partner, $this->company, $this->position, $area);
    diligenceHolder($noGrant, $this->company, $this->position, $area);
    foreach ([$first, $partner, $replacement, $otherArea, $otherPosition, $otherCompany] as $user) {
        diligencePermissions($user, $this->officer, $this->company);
    }
    $this->get("/terceros?id=$answer->questionnaire_id")->assertInertia(fn (AssertableInertia $p) => $p
        ->has('assignments', 1)->where('assignments.0.name', 'OSI')->where('assignments.0.id', $this->position)->has('users', 0));
    $other = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'AR']);
    diligenceHolder($otherCompany, $other, $this->position, $area);
    diligenceHolder($otherArea, $this->company, $this->position);
    diligenceHolder($otherPosition, $this->company, DB::table('positions')->insertGetId(['name' => 'CTO']), $area);
    $due = today()->addDay()->toDateString();
    $this->post("$url/asignar", ['owner_position_id' => $this->position, 'area_id' => $area, 'due_on' => $due])->assertValid();
    $this->get('/terceros?id='.$answer->questionnaire_id)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('answers.0.area_id', $area)->where('answers.0.owner_position_id', $this->position)->where('answers.0.due_on', $due));
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $first->id]);
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $partner->id]);
    foreach ([$otherCompany, $otherArea, $otherPosition, $noGrant] as $unauthorized) {
        $this->actingAs($unauthorized)->post("$url/responder", ['answer' => 'Cambio fuera de alcance'])->assertForbidden();
    }
    DB::table('assignments')->where('person_id', $first->person_id)->update(['ends_at' => now()]);
    diligenceHolder($replacement, $this->company, $this->position, $area);
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    $this->assertDatabaseCount('notice_outbox', 3);
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $replacement->id, 'key' => "pregunta.$answer->id.$replacement->id.$due"]);
    expect(NoticeVisibility::filter($first, collect(["pregunta.$answer->id.$first->id.$due"])))->toBeEmpty();
    $this->actingAs($first)->post("$url/responder", ['answer' => 'Cambio tras el relevo'])->assertForbidden();
    $this->actingAs($replacement)->get("/terceros?id=$answer->questionnaire_id")->assertInertia(fn (AssertableInertia $p) => $p
        ->where('answers.0.owner', 'OSI')->missing('answers.0.owner_id')->where('answers.0.editable', true)->has('assignments', 0));
    $this->post("$url/responder", ['answer' => 'Sí'])->assertValid();
    $this->assertDatabaseHas('diligence_answers', ['id' => $answer->id, 'author_id' => $replacement->id, 'owner_id' => null, 'owner_position_id' => $this->position]);
    $this->actingAs($this->officer)->post("/terceros/$answer->questionnaire_id/revisar")->assertValid();
    $this->post("$url/biblioteca", ['scope' => 'empresa'])->assertValid();
    $this->assertDatabaseHas('diligence_library', ['answer_id' => $answer->id, 'owner_position_id' => $this->position, 'owner_id' => null, 'approved_by' => $this->officer->id]);
});

it('requiere un cargo elegible para la biblioteca y entrega el aviso de revalidación al relevo una sola vez', function () {
    $version = sharedPolicy($this->company, $this->officer, 'Política con vigencia temporal');
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $answer = Answer::sole();
    $url = "/terceros/preguntas/$answer->id";
    $this->post("$url/responder", ['answer' => 'Sí', 'versions' => [$version]])->assertValid();
    $this->post("/terceros/$answer->questionnaire_id/revisar")->assertValid();
    $this->post("$url/biblioteca", ['scope' => 'empresa'])->assertInvalid('owner_position_id');
    $input = ['scope' => 'empresa', 'owner_position_id' => $this->position];
    $this->post("$url/biblioteca", $input)->assertInvalid('owner_position_id');
    [$first, $next] = User::factory()->count(2)->create();
    $area = diligenceHolder($first, $this->company, $this->position);
    $this->post("$url/biblioteca", $input)->assertInvalid('owner_position_id');
    diligencePermissions($first, $this->officer, $this->company);
    $this->post("$url/biblioteca", $input + ['owner_id' => $first->id])->assertInvalid('owner_id');
    $this->post("$url/biblioteca", $input)->assertValid();
    $library = DB::table('diligence_library')->sole();
    $this->get("/terceros?id=$answer->questionnaire_id")->assertInertia(fn (AssertableInertia $p) => $p
        ->where('answers.0.libraryOwners.empresa', 'OSI')->where('libraryPositions.0.name', 'OSI'));
    $this->travel(3)->days();
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    $target = "/terceros?id=$answer->questionnaire_id#pregunta-$answer->id";
    $this->assertDatabaseHas('notice_outbox', ['key' => "biblioteca.$library->id", 'user_id' => $first->id, 'url' => $target]);
    $notice = DB::table('inbox_messages')->where(['key' => "biblioteca.$library->id", 'user_id' => $first->id])->sole();
    expect($notice->url)->toBe($target);
    DB::table('inbox_messages')->where('id', $notice->id)->update(['url' => "/terceros?id=$answer->questionnaire_id"]);
    $this->actingAs($first)->post("/bandeja/$notice->id/abrir")->assertRedirect($target);
    DB::table('assignments')->where('person_id', $first->person_id)->update(['ends_at' => now()]);
    $this->post("/bandeja/$notice->id/abrir")->assertNotFound();
    $this->actingAs($this->officer);
    diligenceHolder($next, $this->company, $this->position, $area);
    diligencePermissions($next, $this->officer, $this->company);
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    $this->assertDatabaseCount('notice_outbox', 2);
    $this->assertDatabaseHas('notice_outbox', ['key' => "biblioteca.$library->id", 'user_id' => $next->id]);
    expect(NoticeVisibility::filter($first, collect(["biblioteca.$library->id"])))->toBeEmpty();
    expect(NoticeVisibility::filter($next, collect(["biblioteca.$library->id"])))->toHaveCount(1);
});

it('completa un cargo pendiente de biblioteca sin republicar, modificar la aprobación ni reemplazar otro cargo', function () {
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $answer = Answer::sole();
    $url = "/terceros/preguntas/$answer->id";
    $this->post("$url/responder", ['answer' => 'Versión histórica'])->assertValid();
    $this->post("/terceros/$answer->questionnaire_id/revisar")->assertValid();
    $old = User::factory()->create();
    $library = DB::table('diligence_library')->insertGetId([
        'answer_id' => $answer->id, 'scope' => 'empresa', 'owner_id' => $old->id,
        'approved_by' => $old->id, 'created_at' => now()->subDay(), 'invalidated_at' => now(),
    ]);
    diligenceHolder($this->officer, $this->company, $this->position);
    $data = ['scope' => 'empresa', 'owner_position_id' => $this->position, 'assign_pending' => '1'];
    $this->actingAs($old)->post("$url/biblioteca", $data)->assertForbidden();
    $this->actingAs($this->officer)->post("$url/biblioteca", $data)->assertValid()->assertRedirect();
    $this->post("$url/biblioteca", $data)->assertInvalid('scope');
    $this->post("$url/biblioteca", ['scope' => 'corporativo'] + $data)->assertInvalid('scope');
    $this->assertDatabaseHas('diligence_library', ['id' => $library, 'owner_id' => null, 'owner_position_id' => $this->position, 'approved_by' => $old->id]);
    expect(DB::table('diligence_library')->sole()->invalidated_at)->toBeString();
    $this->assertDatabaseHas('audit_events', ['event' => 'biblioteca.responsable', 'user_id' => $this->officer->id, 'object_id' => (string) $library]);
});

it('conserva la evidencia original, filtra el ZIP y difiere la confirmación, los avisos y la repetición', function () {
    $original = 'Política con identificador PRIVADO';
    $version = sharedPolicy($this->company, $this->officer, $original);
    $data = questionnaireFixture($this->company);
    $this->post('/terceros', ['questions' => "A01 | ¿Hay autenticación?\nA02 | ¿Quién dirige?"] + $data)->assertValid();
    $item = Questionnaire::sole();
    $a = Answer::where('code', 'A01')->sole();
    $b = Answer::where('code', 'A02')->sole();
    $profile = ['name' => 'Solo control de acceso', 'fields' => ['answer', 'files'], 'redactions' => "priv\nPRIVADO\nDATO-UNO\nUNO-DOS", 'exclude_codes' => ['A02']];
    $this->post("/terceros/$item->id/perfiles", $profile)->assertValid();
    $pack = ['profile_id' => DB::table('diligence_profiles')->sole()->id, 'sender_id' => $this->officer->id];
    $this->post("/terceros/$item->id/paquetes", $pack)->assertStatus(409);
    $this->post("/terceros/preguntas/$a->id/responder", ['answer' => 'Acceso PRIVADO DATO-UNO-DOS', 'versions' => [$version]])->assertValid();
    $this->post("/terceros/preguntas/$b->id/responder", ['answer' => 'NOMBRE SENSIBLE'])->assertValid();
    $this->post("/terceros/$item->id/revisar")->assertValid();
    diligenceHolder($this->officer, $this->company, $this->position);
    $this->post("/terceros/preguntas/$a->id/biblioteca", ['scope' => 'empresa', 'owner_position_id' => $this->position])->assertValid();
    $this->post("/terceros/$item->id/paquetes", $pack)->assertRedirect()->assertValid();
    $package = DB::table('diligence_packages')->sole();
    expect($package->sent_at)->toBeNull();
    $destination = "/terceros?id=$item->id&tab=entregas#entrega-$package->id";
    $this->assertDatabaseHas('notice_outbox', ['key' => "paquete.$package->id", 'url' => $destination]);
    DB::table('inbox_messages')->where('key', "paquete.$package->id")->update(['url' => "/terceros?id=$item->id"]);
    $notice = DB::table('inbox_messages')->where('key', "paquete.$package->id")->sole();
    $this->post("/bandeja/$notice->id/abrir")->assertRedirect($destination);
    $url = "/terceros/paquetes/$package->id";
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $response = $this->actingAs($this->officer)->get($url)->assertOk()->assertHeader('Content-Type', 'application/zip');
    $path = tempnam(sys_get_temp_dir(), 'prueba');
    file_put_contents($path, $response->getContent());
    $zip = new ZipArchive;
    try {
        expect($zip->open($path))->toBeTrue();
        $index = (string) $zip->getFromName('indice.json');
        expect($index)->toContain('Acceso [oculto] [oculto]');
        foreach (['PRIVADO', 'NOMBRE SENSIBLE', 'autenticación', 'ADO', 'DOS'] as $field) {
            expect(str_contains($index, $field))->toBeFalse();
        }
        expect($zip->getFromName("respaldos/version-$version.txt"))->toBe('Política con identificador [oculto]');
        $zip->close();
    } finally {
        unlink($path);
    }
    expect(DB::table('diligence_packages')->sole()->sent_at)->toBeNull();
    expect(base64_decode(Crypt::decryptString(Storage::disk('private')->get('compliance/pagos'))))->toBe($original);
    $this->post("$url/confirmar", ['sent_at' => now()->toDateTimeString(), 'confirmed' => true])->assertRedirect()->assertValid();
    $this->assertDatabaseHas('diligence_packages', ['recipient' => 'Banco', 'authorized_by' => $this->officer->id, 'confirmed_by' => $this->officer->id]);
    $this->post('/terceros', ['previous_id' => $item->id, 'questions' => null] + $data)->assertValid();
    $next = Questionnaire::max('id');
    $this->get("/terceros?id=$next")->assertInertia(fn (AssertableInertia $p) => $p->has('answers.0.suggestions', 1)->where('answers.0.answer', 'Acceso PRIVADO DATO-UNO-DOS'));
    $this->travel(3)->days();
    $this->get($url)->assertForbidden();
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    $this->get("/terceros?id=$next")->assertInertia(fn (AssertableInertia $p) => $p->has('answers.0.suggestions', 0)->has('answers.0.stale', 1)->where('alerts.0.recipient', 'Banco'));
    $this->assertDatabaseCount('diligence_alerts', 1);
    expect(DB::table('diligence_library')->sole()->invalidated_at)->toBeString();
    $this->assertDatabaseHas('notice_outbox', ['key' => "entrega.$package->id.$version", 'url' => $destination]);
    $notice = DB::table('inbox_messages')->where('key', "entrega.$package->id.$version")->sole();
    expect($notice->url)->toBe($destination);
    DB::table('inbox_messages')->where('id', $notice->id)->update(['url' => "/terceros?id=$item->id"]);
    $this->post("/bandeja/$notice->id/abrir")->assertRedirect($destination);
});

it('crea o vincula una acción común y conserva los compromisos de cada destinatario', function () {
    $payload = ['owner_position_id' => $this->position, 'due_on' => today()->addDays(30)->toDateString(), 'name' => 'Activar segundo factor'];
    foreach (['Banco', 'Socio'] as $recipient) {
        $this->post('/terceros', ['recipient' => $recipient] + questionnaireFixture($this->company))->assertValid();
        $id = Answer::max('id');
        $this->post("/terceros/preguntas/$id/responder", ['answer' => 'En curso'])->assertValid();
        $this->post("/terceros/preguntas/$id/compromisos", $payload + ['external_due' => today()->addDays(10)->toDateString()])->assertValid();
        $payload = ['action_id' => DB::table('actions')->sole()->id];
    }
    $this->assertDatabaseCount('actions', 1);
    $this->assertDatabaseCount('action_origins', 2);
    $this->assertDatabaseCount('action_commitments', 2);
    expect(DB::table('notice_outbox')->where('key', 'like', 'compromiso.%')->count())->toBe(2);
    $this->get('/acciones')->assertInertia(fn (AssertableInertia $p) => $p->has('records.0.origins', 2)->has('records.0.commitments', 2));
});

it('limita la biblioteca empresarial, reconoce el reemplazo y conserva la anterior como borrador pendiente de revalidación', function () {
    $version = sharedPolicy($this->company, $this->officer, 'Versión uno');
    $questionnaire = questionnaireFixture($this->company);
    $this->post('/terceros', $questionnaire)->assertValid();
    $item = Questionnaire::sole();
    $a = Answer::sole();
    $this->post("/terceros/preguntas/$a->id/responder", ['answer' => 'Versión aprobada', 'versions' => [$version]])->assertValid();
    $this->post("/terceros/$item->id/revisar")->assertValid();
    diligenceHolder($this->officer, $this->company, $this->position);
    $this->post("/terceros/preguntas/$a->id/biblioteca", ['scope' => 'empresa', 'owner_position_id' => $this->position])->assertValid();
    $other = DB::table('companies')->insertGetId(['name' => 'Otra', 'country' => 'AR']);
    $this->post('/terceros', questionnaireFixture($other))->assertValid();
    $second = Questionnaire::max('id');
    $this->get("/terceros?id=$second")->assertInertia(fn (AssertableInertia $p) => $p->has('answers.0.suggestions', 0));
    $this->post("/terceros/preguntas/$a->id/biblioteca", ['scope' => 'corporativo', 'owner_position_id' => $this->position])->assertValid();
    $this->get("/terceros?id=$second")->assertInertia(fn (AssertableInertia $p) => $p->has('answers.0.suggestions', 1)->has('answers.0.suggestions.0.versions', 0));
    $copy = (array) DB::table('document_versions')->where('id', $version)->firstOrFail();
    unset($copy['id']);
    $replacement = DB::table('document_versions')->insertGetId(['number' => 2, 'object_key' => 'compliance/nueva'] + $copy);
    $this->post('/terceros', ['previous_id' => $item->id] + $questionnaire)->assertValid();
    $next = Questionnaire::max('id');
    $this->get("/terceros?id=$next")->assertInertia(fn (AssertableInertia $p) => $p->has('answers.0.suggestions', 0)
        ->where('answers.0.stale.0', $version)->where('answers.0.replacements.0.to', $replacement));
    $latest = Answer::max('id');
    $this->post("/terceros/preguntas/$latest/responder", ['answer' => 'Versión anterior', 'versions' => [$version]])->assertInvalid('versions');
    $this->artisan('grc:revisar-entregas')->assertSuccessful();
    expect(DB::table('diligence_library')->whereNotNull('invalidated_at')->count())->toBe(2);
});

it('revalida la autorización temporal del encargado de descarga y confirmación', function () {
    $sender = User::factory()->create();
    $reader = User::factory()->create();
    DB::table('privilege_requests')->insert(['company_id' => $this->company, 'user_id' => $reader->id, 'requested_by' => $this->officer->id,
        'resource' => 'diligence', 'action' => 'view', 'status' => 'granted', 'reason' => 'Consulta', 'starts_at' => now()]);
    DB::table('privilege_requests')->insert(['company_id' => $this->company, 'user_id' => $sender->id, 'requested_by' => $this->officer->id,
        'resource' => 'diligence', 'action' => 'manage', 'status' => 'granted', 'reason' => 'Entrega', 'starts_at' => now(), 'ends_at' => now()->addHour()]);
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $item = Questionnaire::sole();
    $answer = Answer::sole();
    $this->post("/terceros/preguntas/$answer->id/responder", ['answer' => 'Consulta'])->assertValid();
    $this->post("/terceros/$item->id/revisar")->assertValid();
    $this->get("/terceros?id=$item->id")->assertInertia(fn (AssertableInertia $page) => $page
        ->has('users', 2)->where('users', fn ($users) => $users->pluck('id')->contains($sender->id) && ! $users->pluck('id')->contains($reader->id)));
    $this->post("/terceros/$item->id/perfiles", ['name' => 'Mínimo', 'fields' => ['answer']])->assertValid();
    $this->post("/terceros/$item->id/paquetes", ['sender_id' => $sender->id, 'profile_id' => DB::table('diligence_profiles')->sole()->id])->assertValid();
    $url = '/terceros/paquetes/'.DB::table('diligence_packages')->sole()->id;
    $this->actingAs($sender)->get($url)->assertOk();
    $this->travel(2)->hours();
    $this->get($url)->assertForbidden();
    $this->post("$url/confirmar", ['sent_at' => now()->toDateTimeString(), 'confirmed' => true])->assertForbidden();
    expect(DB::table('diligence_packages')->sole()->sent_at)->toBeNull();
    $this->actingAs($this->officer)->get("/terceros?id=$item->id")->assertInertia(fn (AssertableInertia $page) => $page
        ->has('users', 1)->where('users.0.id', $this->officer->id)->missing('users.0.roles'));
});

it('separa la consulta de una versión de la lectura de preguntas anteriores y la descarga de entregas', function () {
    $reader = User::factory()->create();
    $data = questionnaireFixture($this->company);
    $this->post('/terceros', $data)->assertValid();
    $old = Questionnaire::sole()->id;
    $this->post('/terceros', ['previous_id' => $old, 'questions' => 'A01 | ¿Hay indicadores?'] + $data)->assertValid();
    $new = Questionnaire::max('id');
    $answer = Answer::max('id');
    $this->post("/terceros/preguntas/$answer/responder", ['answer' => 'Sí'])->assertValid();
    $this->post("/terceros/$new/revisar")->assertValid();
    $this->post("/terceros/$new/perfiles", ['name' => 'Respuestas', 'fields' => ['answer']])->assertValid();
    foreach (['view', 'update'] as $permission) {
        DB::table('privilege_requests')->insert(['company_id' => $this->company, 'user_id' => $reader->id, 'requested_by' => $this->officer->id,
            'resource' => 'diligence', 'resource_id' => $new, 'action' => $permission, 'status' => 'granted', 'reason' => 'Entrega',
            'starts_at' => now(), 'ends_at' => $permission === 'view' ? null : now()->addHour()]);
    }
    $this->post("/terceros/$new/paquetes", ['sender_id' => $reader->id, 'profile_id' => DB::table('diligence_profiles')->sole()->id])->assertValid();
    $url = '/terceros/paquetes/'.DB::table('diligence_packages')->sole()->id;
    $this->actingAs($reader)->get($url)->assertOk();
    $this->get("/terceros?id=$old")->assertForbidden();
    $this->get("/terceros?id=$new")->assertInertia(fn (AssertableInertia $p) => $p->has('records', 1)
        ->has('packages', 1)->where('records.0.previous_id', null)->missing('answers.0.previous_id')->where('answers.0.previous_question', null));
    $this->travel(2)->hours();
    $this->get("/terceros?id=$new")->assertInertia(fn (AssertableInertia $p) => $p->has('packages', 0)->has('answers', 1));
    $this->get($url)->assertForbidden();
    $this->post("$url/confirmar", ['sent_at' => now()->toDateTimeString(), 'confirmed' => true])->assertForbidden();
});

it('bloquea descargas de respuestas con respaldo vencido aunque el perfil no lleve adjuntos', function () {
    $version = sharedPolicy($this->company, $this->officer, 'Texto');
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $item = Questionnaire::sole();
    $answer = Answer::sole();
    $this->post("/terceros/preguntas/$answer->id/responder", ['answer' => 'Sí', 'versions' => [$version]])->assertValid();
    $this->post("/terceros/$item->id/revisar")->assertValid();
    $this->post("/terceros/$item->id/perfiles", ['name' => 'Solo respuestas', 'fields' => ['answer']])->assertValid();
    $this->post("/terceros/$item->id/paquetes", ['sender_id' => $this->officer->id, 'profile_id' => DB::table('diligence_profiles')->sole()->id])->assertValid();
    $package = DB::table('diligence_packages')->sole();
    expect(json_decode($package->versions, true))->toBe([]);
    $url = '/terceros/paquetes/'.$package->id;
    $this->get($url)->assertOk();
    $this->travel(3)->days();
    $this->get("/terceros?id=$item->id")->assertInertia(fn (AssertableInertia $p) => $p->where('packages.0.stale.0', $version));
    $this->get($url)->assertForbidden();
    $this->post("$url/confirmar", ['sent_at' => now()->toDateTimeString(), 'confirmed' => true])->assertForbidden();
    expect(DB::table('diligence_packages')->sole()->sent_at)->toBeNull();
});

it('audita una descarga denegada y bloquea la confirmación de un archivo que falló en la comprobación de integridad', function () {
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $item = Questionnaire::sole();
    $answer = Answer::sole();
    $this->post("/terceros/preguntas/$answer->id/responder", ['answer' => 'En revisión'])->assertValid();
    $this->post("/terceros/$item->id/revisar")->assertValid();
    $this->post("/terceros/$item->id/perfiles", ['name' => 'Solo respuestas', 'fields' => ['answer']])->assertValid();
    $this->post("/terceros/$item->id/paquetes", ['sender_id' => $this->officer->id, 'profile_id' => DB::table('diligence_profiles')->sole()->id])->assertValid();
    $package = DB::table('diligence_packages')->sole();
    $url = '/terceros/paquetes/'.$package->id;
    $unauthorized = User::factory()->create();
    $this->actingAs($unauthorized)->get($url)->assertForbidden();
    $this->assertDatabaseHas('audit_events', ['event' => 'entrega.descarga.denied', 'object_id' => (string) $package->id, 'user_id' => $unauthorized->id]);
    Storage::disk('private')->put($package->object_key, Crypt::encryptString(base64_encode('Contenido no coincidente')));
    $this->actingAs($this->officer)->get($url)->assertStatus(409);
    $this->post("$url/confirmar", ['sent_at' => now()->toDateTimeString(), 'confirmed' => true])->assertStatus(409);
    $this->assertDatabaseHas('audit_events', ['event' => 'entrega.descarga.damaged', 'object_id' => (string) $package->id, 'user_id' => $this->officer->id]);
    $this->assertDatabaseHas('diligence_packages', ['id' => $package->id, 'downloaded_at' => null, 'sent_at' => null]);
});

it('filtra referencias documentales y controles en respuestas, biblioteca y entregas tras una revocación', function () {
    $reader = User::factory()->create();
    $version = sharedPolicy($this->company, $this->officer, 'Política vigente');
    $control = DB::table('controls')->insertGetId(['code' => 'C01', 'name' => 'Autenticación']);
    foreach (['diligence' => 'manage', 'document' => 'view', 'control' => 'view'] as $resource => $action) {
        DB::table('privilege_requests')->insert(['company_id' => $this->company, 'user_id' => $reader->id, 'requested_by' => $this->officer->id,
            'resource' => $resource, 'action' => $action, 'status' => 'granted', 'reason' => 'Revisión', 'starts_at' => now()]);
    }
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $id = Questionnaire::sole()->id;
    $answer = Answer::sole()->id;
    $this->post("/terceros/preguntas/$answer/responder", ['answer' => 'Sí', 'versions' => [$version], 'controls' => [$control]])->assertValid();
    $this->post("/terceros/$id/revisar")->assertValid();
    diligenceHolder($this->officer, $this->company, $this->position);
    $this->post("/terceros/preguntas/$answer/biblioteca", ['scope' => 'empresa', 'owner_position_id' => $this->position])->assertValid();
    $this->post("/terceros/$id/perfiles", ['name' => 'Revisión', 'fields' => ['files', 'controls']])->assertValid();
    $this->post("/terceros/$id/paquetes", ['sender_id' => $reader->id, 'profile_id' => DB::table('diligence_profiles')->sole()->id])->assertValid();
    $package = DB::table('diligence_packages')->sole();
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $next = Questionnaire::max('id');
    $this->actingAs($reader)->get("/terceros?id=$id")->assertInertia(fn (AssertableInertia $p) => $p
        ->where('answers.0.versions.0', $version)->where('answers.0.controls.0', $control)->where('packages.0.versions.0', $version));
    $this->get("/terceros?id=$next")->assertInertia(fn (AssertableInertia $p) => $p->where('answers.0.suggestions.0.versions.0', $version));
    $this->get('/bandeja')->assertInertia(fn (AssertableInertia $p) => $p->has('messages.data', 1));
    DB::table('privilege_requests')->whereIn('resource', ['document', 'control'])->update(['status' => 'revoked']);
    $this->get('/bandeja')->assertInertia(fn (AssertableInertia $p) => $p->has('messages.data', 0));
    $this->get("/terceros?id=$id")->assertInertia(fn (AssertableInertia $p) => $p->has('answers.0.versions', 0)
        ->has('answers.0.stale', 0)->has('answers.0.controls', 0)->has('packages.0.versions', 0)->where('packages.0.available', false)->has('versions', 0)->has('controls', 0));
    $this->get("/terceros?id=$next")->assertInertia(fn (AssertableInertia $p) => $p->has('answers.0.suggestions.0.versions', 0)
        ->has('answers.0.suggestions.0.controls', 0)->where('answers.0.suggestions.0.answer', 'Sí'));
    $this->get("/terceros/paquetes/$package->id")->assertForbidden();
    $this->post('/terceros', ['previous_id' => $id] + questionnaireFixture($this->company))->assertValid()->assertRedirect();
    $copy = Answer::latest('id')->firstOrFail();
    expect($copy->answer)->toBe('Sí')->and($copy->versions)->toBe([])->and($copy->controls)->toBe([]);
    expect(Answer::findOrFail($answer)->versions)->toBe([$version]);
});

it('revalida la integridad al confirmar y rechaza una fecha anterior a la descarga del encargado', function () {
    $this->post('/terceros', questionnaireFixture($this->company))->assertValid();
    $id = Questionnaire::sole()->id;
    $answer = Answer::sole()->id;
    $this->post("/terceros/preguntas/$answer/responder", ['answer' => 'Sí'])->assertValid();
    $this->post("/terceros/$id/revisar")->assertValid();
    $this->post("/terceros/$id/perfiles", ['name' => 'Respuestas', 'fields' => ['answer']])->assertValid();
    $this->post("/terceros/$id/paquetes", ['sender_id' => $this->officer->id, 'profile_id' => DB::table('diligence_profiles')->sole()->id])->assertValid();
    $package = DB::table('diligence_packages')->sole();
    $url = '/terceros/paquetes/'.$package->id;
    $this->travel(5)->minutes();
    $this->get($url)->assertOk();
    $this->post("$url/confirmar", ['sent_at' => $package->created_at, 'confirmed' => true])->assertInvalid('sent_at');
    Storage::disk('private')->put($package->object_key, Crypt::encryptString(base64_encode('Contenido no coincidente')));
    $this->post("$url/confirmar", ['sent_at' => now()->toDateTimeString(), 'confirmed' => true])->assertStatus(409);
    $this->assertDatabaseHas('audit_events', ['event' => 'entrega.confirmacion.damaged', 'object_id' => (string) $package->id]);
    expect(DB::table('diligence_packages')->sole()->sent_at)->toBeNull();
});

it('prepara un borrador desde una entrega confirmada con sus exclusiones, ocultaciones y respaldo histórico', function () {
    $sender = User::factory()->create();
    $other = User::factory()->create();
    foreach ([$sender, $other] as $account) {
        foreach (['diligence' => 'manage', 'document' => 'view'] as $resource => $permission) {
            DB::table('privilege_requests')->insert(['user_id' => $account->id, 'requested_by' => $this->officer->id,
                'company_id' => $this->company, 'resource' => $resource, 'action' => $permission, 'status' => 'granted',
                'reason' => 'Preparar entregas', 'starts_at' => now()]);
        }
    }
    $version = sharedPolicy($this->company, $this->officer, 'Respaldo vigente');
    $copy = (array) DB::table('document_versions')->where('id', $version)->firstOrFail();
    unset($copy['id']);
    $omittedDoc = DB::table('documents')->insertGetId(['company_id' => $this->company, 'title' => 'No compartir', 'kind' => 'policy']);
    $omitted = DB::table('document_versions')->insertGetId(['document_id' => $omittedDoc, 'object_key' => 'compliance/interno'] + $copy);
    $control = DB::table('controls')->insertGetId(['code' => 'C04', 'name' => 'Control interno']);
    $base = questionnaireFixture($this->company);
    $this->post('/terceros', ['questions' => "A01 | ¿Hay autenticación?\nA02 | Solo interno"] + $base)->assertValid();
    $id = Questionnaire::sole()->id;
    foreach (Answer::all() as $answer) {
        $this->post("/terceros/preguntas/$answer->id/responder", ['answer' => 'Equipo interno', 'metric' => 'Cobertura', 'value' => '80 %',
            'controls' => [$control], 'versions' => [$version, $omitted]])->assertValid();
    }
    $this->post("/terceros/$id/revisar")->assertValid();
    $this->post("/terceros/$id/perfiles", ['name' => 'Reducido', 'fields' => ['answer', 'files'],
        'exclude_codes' => ['A02'], 'exclude_versions' => [$omitted], 'redactions' => 'interno'])->assertValid();
    $this->post("/terceros/$id/paquetes", ['sender_id' => $sender->id, 'profile_id' => DB::table('diligence_profiles')->sole()->id])->assertValid();
    $package = DB::table('diligence_packages')->sole();
    $repeat = ['package_id' => $package->id, 'previous_id' => $id, 'questions' => null] + $base;
    $url = '/terceros/paquetes/'.$package->id;
    $this->actingAs($sender)->get($url)->assertOk();
    $this->post('/terceros', $repeat)->assertForbidden();
    $this->post("$url/confirmar", ['sent_at' => now()->toDateTimeString(), 'confirmed' => true])->assertValid();
    $this->actingAs($other)->post('/terceros', $repeat)->assertForbidden();
    $this->actingAs($sender)->post('/terceros', ['scope' => 'Nóminas'] + $repeat)->assertForbidden();
    $this->post('/terceros', ['recipient' => 'Socio'] + $repeat)->assertForbidden();
    $this->post('/terceros', ['questions' => 'B | Otra pregunta'] + $repeat)->assertInvalid('questions');
    $this->post('/terceros', ['previous_id' => null] + $repeat)->assertInvalid('previous_id');
    DB::table('privilege_requests')->where(['user_id' => $sender->id, 'resource' => 'document'])->update(['status' => 'revoked']);
    $this->post('/terceros', $repeat)->assertForbidden();
    $this->assertDatabaseCount('diligence_questionnaires', 1);
    $current = DB::table('document_versions')->insertGetId(['number' => 2, 'object_key' => 'compliance/v2'] + $copy);
    $this->actingAs($this->officer)->get("/terceros?id=$id")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('packages.0.available', false)->where('packages.0.repeatable', true));
    $this->post('/terceros', $repeat)->assertValid()->assertRedirect();
    $next = Questionnaire::latest('id')->firstOrFail();
    expect($next->reviewed_at)->toBeNull();
    $this->get("/terceros?id=$next->id")->assertInertia(fn (AssertableInertia $p) => $p->has('answers', 1)
        ->where('answers.0.code', 'A01')->where('answers.0.answer', 'Equipo [oculto]')->where('answers.0.answered_at', null)
        ->where('answers.0.metric', null)->has('answers.0.controls', 0)->has('answers.0.versions', 1)
        ->where('answers.0.stale.0', $version)->where('answers.0.replacements.0.to', $current)->has('packages', 0));
    $this->post("/terceros/$next->id/revisar")->assertInvalid('answer');
    $this->post('/terceros', ['previous_id' => $next->id] + $repeat)->assertForbidden();
    Storage::disk('private')->put($package->object_key, Crypt::encryptString(base64_encode('Copia dañada')));
    $this->post('/terceros', $repeat)->assertInvalid('package_id');
    $this->assertDatabaseCount('diligence_packages', 1);
    $this->assertDatabaseCount('diligence_questionnaires', 2);
    expect(Answer::where('questionnaire_id', $id)->firstOrFail()->answer)->toBe('Equipo interno');
});
