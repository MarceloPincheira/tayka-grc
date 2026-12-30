<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

function trainingCertificateProof(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('registro.txt', 'Evidencia privada del ejercicio.');
}

beforeEach(function () {
    Storage::set('private', Storage::fake('certificate_test'));
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $company = DB::table('companies')->insertGetId(['name' => 'Taller de prácticas', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'Analista']);
    $area = DB::table('areas')->insertGetId(['name' => 'Operaciones']);
    $function = DB::table('functions')->insertGetId(['name' => 'Análisis']);
    $users = [];
    foreach (['Participante Uno', 'Participante Dos'] as $name) {
        $person = DB::table('people')->insertGetId(['name' => $name]);
        DB::table('assignments')->insert(['person_id' => $person, 'company_id' => $company, 'position_id' => $position,
            'area_id' => $area, 'function_id' => $function, 'starts_at' => now()->subDay()]);
        $users[] = User::factory()->create(['person_id' => $person]);
    }
    [$this->student, $this->second] = $users;
    $this->course = ['name' => 'Protección de la información', 'company_id' => $company, 'owner_position_id' => $position,
        'starts_on' => today()->toDateString(), 'due_on' => today()->addWeek()->toDateString(),
        'objective' => 'Aprender a proteger datos', 'material' => 'Material reservado'];
    $this->assignTraining = function (bool $attendance, ?int $minimum) {
        $this->post('/capacitacion', $this->course + ['attendance_required' => $attendance, 'minimum_score' => $minimum])
            ->assertValid()->assertRedirect();
        $this->id = DB::table('training_campaigns')->max('id');
        $this->trainingAssignmentId = DB::table('training_assignments')->where('campaign_id', $this->id)
            ->where('person_id', $this->student->person_id)->sole()->id;

        return "/capacitacion/{$this->id}/asignaciones/{$this->trainingAssignmentId}";
    };
});

it('entrega al titular un PDF privado de una página con la fecha original y deja constancia de la emisión', function () {
    $url = ($this->assignTraining)(true, 80);
    $this->post("$url/asistencia", ['evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    $this->post("$url/intentos", ['version' => 1, 'score' => 80, 'evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    $date = today()->format('d/m/Y');
    $this->travel(1)->day();
    $this->post("/capacitacion/{$this->id}/material", ['version' => 1, 'material' => 'Revisión posterior'])->assertValid()->assertRedirect();
    $reference = "CAP-{$this->id}-{$this->trainingAssignmentId}";
    $response = $this->actingAs($this->student)->get("$url/certificado.pdf")
        ->assertOk()->assertDownload("certificado-$reference.pdf")->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $text = (new Process(['pdftotext', '-', '-']))->setInput($response->getContent())->mustRun()->getOutput();
    expect(substr_count($text, "\f"))->toBe(1);
    expect($text)->toContain('Participante Uno', 'Taller de prácticas', 'Protección de la información', $date, $reference);
    expect($text)->toMatch('/SHA-256.*[0-9a-f]{64}/s');
    expect($text)->not->toContain('Participante Dos', 'Material reservado', 'Revisión posterior', 'Evidencia privada');
    $this->assertDatabaseHas('audit_events', ['event' => 'training.certificate', 'object_id' => (string) $this->trainingAssignmentId,
        'user_id' => $this->student->id, 'changes->format' => 'pdf']);
});

it('rechaza estados de aprobación sin evidencia suficiente en ambos formatos', function () {
    $url = ($this->assignTraining)(true, 80);
    $this->post("$url/intentos", ['version' => 1, 'score' => 79, 'evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    DB::table('training_assignments')->where('id', $this->trainingAssignmentId)->update(['passed_at' => now()]);
    $this->get("$url/certificado")->assertForbidden();
    $this->post("$url/asistencia", ['evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    $this->get("$url/certificado")->assertForbidden();
    $this->get("$url/certificado.pdf")->assertForbidden();
    DB::table('training_attempts')->where('assignment_id', $this->trainingAssignmentId)->update(['passed' => true]);
    $this->get("$url/certificado.pdf")->assertForbidden();
    $item = $this->trainingAssignmentId;
    ($this->assignTraining)(true, 80);
    $foreignMaterial = DB::table('training_materials')->where('record_id', $this->id)->value('id');
    DB::table('training_attempts')->where('assignment_id', $item)->update(['score' => 90, 'material_id' => $foreignMaterial]);
    $this->get("$url/certificado.pdf")->assertForbidden();
    $this->postJson("$url/certificado/verificar")->assertForbidden();
    $this->assertDatabaseMissing('audit_events', ['event' => 'training.certificate']);
});

it('imprime la huella del logro y registra la de cada archivo completo sin crear emisiones al consultar', function () {
    $url = ($this->assignTraining)(true, null);
    $this->post("$url/asistencia", ['evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    $reference = "CAP-{$this->id}-{$this->trainingAssignmentId}";
    $content = hash('sha256', json_encode([
        'version' => 1, 'reference' => $reference, 'participant' => 'Participante Uno',
        'company' => 'Taller de prácticas', 'campaign' => $this->course['name'], 'approved_on' => today()->toDateString(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $check = "$url/certificado/verificar";
    $result = $this->postJson($check)->assertOk()->assertExactJson(['content_sha256' => $content, 'matches' => null]);
    expect($result->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->assertDatabaseMissing('audit_events', ['event' => 'training.certificate']);

    $html = $this->get("$url/certificado")->assertDownload()->assertSee($reference)->assertSee($content)->getContent();
    $pdf = $this->actingAs($this->student)->get("$url/certificado.pdf")->assertDownload()->getContent();
    $text = (new Process(['pdftotext', '-', '-']))->setInput($pdf)->mustRun()->getOutput();
    expect($text)->toContain('SHA-256', $content, $reference);
    foreach (['pdf' => $pdf, 'html' => $html] as $format => $bytes) {
        $this->assertDatabaseHas('audit_events', ['event' => 'training.certificate', 'object_type' => 'training_assignment',
            'object_id' => (string) $this->trainingAssignmentId, 'changes->format' => $format,
            'changes->content_sha256' => $content, 'changes->file_sha256' => hash('sha256', $bytes)]);
    }
    foreach ([$pdf.'x', $html, 'copia anterior al registro de huellas'] as $unknown) {
        $this->postJson($check, ['file_sha256' => hash('sha256', $unknown)])
            ->assertOk()->assertExactJson(['content_sha256' => $content, 'matches' => false]);
    }
    $this->postJson($check, ['file_sha256' => hash('sha256', $pdf)])
        ->assertOk()->assertExactJson(['content_sha256' => $content, 'matches' => true]);
    expect(DB::table('audit_events')->where('event', 'training.certificate')->count())->toBe(2);
});

it('coteja emisiones previas de una inscripción y revalida el acceso y los requisitos al comprobarlas', function () {
    $url = ($this->assignTraining)(true, null);
    $check = "$url/certificado/verificar";
    $this->postJson($check)->assertForbidden();
    $this->post("$url/asistencia", ['evidence' => trainingCertificateProof()])->assertValid();
    $original = $this->get("$url/certificado.pdf")->assertDownload()->getContent();
    $digest = ['file_sha256' => hash('sha256', $original)];
    $before = $this->postJson($check, $digest)->assertOk()->assertJsonPath('matches', true)->json('content_sha256');
    DB::table('people')->where('id', $this->student->person_id)->update(['name' => 'Nuevo nombre']);
    $second = $this->get("$url/certificado.pdf")->assertDownload()->getContent();
    expect($second)->not->toBe($original);
    $this->postJson($check, ['file_sha256' => strtoupper(hash('sha256', $second))])->assertOk()->assertJsonPath('matches', true);
    $after = $this->postJson($check, $digest)->assertOk()->assertJsonPath('matches', true)->json('content_sha256');
    expect($after)->not->toBe($before);
    $other = DB::table('training_assignments')->where('person_id', $this->second->person_id)->sole()->id;
    $otherUrl = "/capacitacion/{$this->id}/asignaciones/$other";
    $this->post("$otherUrl/asistencia", ['evidence' => trainingCertificateProof()])->assertValid();
    $this->postJson("$otherUrl/certificado/verificar", $digest)->assertOk()->assertJsonPath('matches', false);
    $this->actingAs($this->second)->postJson($check, $digest)->assertForbidden();
    $this->actingAs($this->student)->postJson($check, $digest)->assertOk()->assertJsonPath('matches', true);
    DB::table('assignments')->where('person_id', $this->student->person_id)->update(['ends_at' => now()]);
    $this->postJson($check, $digest)->assertForbidden();
    DB::table('training_assignments')->where('id', $this->trainingAssignmentId)->update(['attended_at' => null]);
    $this->actingAs($this->officer)->postJson($check, $digest)->assertForbidden();
});

it('rechaza huellas inválidas, archivos e identidad proporcionada por el cliente al verificar', function () {
    $url = ($this->assignTraining)(true, null);
    $this->post("$url/asistencia", ['evidence' => trainingCertificateProof()])->assertValid();
    foreach (['', 'aaa', str_repeat('h', 64), str_repeat('a', 65), ['incorrecto']] as $invalid) {
        $this->postJson("$url/certificado/verificar", ['file_sha256' => $invalid])
            ->assertUnprocessable()->assertJsonValidationErrors('file_sha256');
    }
    $this->postJson("$url/certificado/verificar", ['user_id' => $this->second->id])->assertUnprocessable();
    $this->postJson("$url/certificado/verificar", ['file' => trainingCertificateProof()])->assertUnprocessable();
});

it('comprueba los requisitos y el acceso a cada descarga', function (bool $attendance, ?int $minimum) {
    $url = ($this->assignTraining)($attendance, $minimum);
    $pdf = "$url/certificado.pdf";
    $this->get($pdf)->assertForbidden();
    if ($attendance) {
        $this->post("$url/asistencia", ['evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    } else {
        $this->post("$url/intentos", ['version' => 1, 'score' => 95, 'evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    }
    $this->get($pdf)->assertDownload();
    $this->get("$url/certificado")->assertDownload()->assertSee('Participante Uno');
    $item = $this->trainingAssignmentId;
    ($this->assignTraining)($attendance, $minimum);
    $this->get("/capacitacion/{$this->id}/asignaciones/$item/certificado.pdf")->assertForbidden();
    $this->actingAs($this->second)->get($pdf)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($pdf)->assertForbidden();
    DB::table('assignments')->where('person_id', $this->student->person_id)->update(['ends_at' => now()]);
    $this->actingAs($this->student)->get($pdf)->assertForbidden();
    expect(DB::table('audit_events')->where('event', 'training.certificate')->count())->toBe(2);
})->with(['solo asistencia' => [true, null], 'solo evaluación' => [false, 80]]);

it('mantiene nombres extensos, fecha y referencia en una página sin interpretar etiquetas', function () {
    $url = ($this->assignTraining)(true, null);
    $this->post("$url/asistencia", ['evidence' => trainingCertificateProof()])->assertValid()->assertRedirect();
    $longName = str_repeat('W', 255);
    $course = '<i>'.str_repeat('W', 248).'</i>';
    DB::table('companies')->where('id', $this->course['company_id'])->update(['name' => $longName]);
    DB::table('people')->where('id', $this->student->person_id)->update(['name' => $longName]);
    DB::table('training_campaigns')->where('id', $this->id)->update(['name' => $course]);

    $bytes = $this->get("$url/certificado.pdf")->assertDownload()->getContent();
    $xml = (new Process(['pdftotext', '-bbox', '-', '-']))->setInput($bytes)->mustRun()->getOutput();
    $document = new DOMDocument;
    $document->loadXML($xml);
    expect($document->getElementsByTagName('page')->length)->toBe(1);

    $endOfCourse = 0;
    $startOfFooter = 0;
    $content = '';
    foreach ($document->getElementsByTagName('word') as $word) {
        $content .= $word->textContent;
        if (str_contains($word->textContent, 'W')) {
            $endOfCourse = max($endOfCourse, (float) $word->getAttribute('yMax'));
        } elseif ($word->textContent === 'Fecha') {
            $startOfFooter = (float) $word->getAttribute('yMin');
        }
    }
    expect(substr_count($content, 'W'))->toBe(758);
    expect($endOfCourse)->toBeGreaterThan(0)->toBeLessThan($startOfFooter);
    expect($content)->toContain($course, "CAP-{$this->id}-{$this->trainingAssignmentId}", today()->format('d/m/Y'));
    expect($content)->toMatch('/SHA-256.*[0-9a-f]{64}/s');
});
