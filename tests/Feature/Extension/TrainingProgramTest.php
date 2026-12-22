<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::set('private', Storage::fake('training-'.getmypid()));
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    $this->company = DB::table('companies')->insertGetId(['name' => 'Taller Boreal', 'country' => 'CL']);
    $position = DB::table('positions')->insertGetId(['name' => 'Mediación']);
    $this->job = ['company_id' => $this->company, 'position_id' => $position, 'starts_at' => now()->subDay(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Centro']), 'function_id' => DB::table('functions')->insertGetId(['name' => 'Operar'])];
    $person = DB::table('people')->insertGetId(['name' => 'Participante Boreal']);
    DB::table('assignments')->insert(['person_id' => $person] + $this->job);
    $this->student = User::factory()->create(['person_id' => $person]);
    $this->course = ['company_id' => $this->company, 'owner_position_id' => $position, 'name' => 'Aviso de incidentes',
        'starts_on' => today()->toDateString(), 'due_on' => today()->addDays(10)->toDateString(), 'objective' => 'Saber informar', 'material' => 'Usar el canal interno.',
        'attendance_required' => false, 'minimum_score' => 80, 'video_url' => 'https://video.example.test/curso',
        'positions' => [$position], 'quiz' => [['prompt' => '¿Qué canal usas?', 'options' => ['Abierto', 'Interno'], 'correct' => 1]]];
    $this->publish = function (array $replace = []) {
        $this->post('/capacitacion', $replace + $this->course)->assertValid()->assertRedirect();
        $this->id = DB::table('training_campaigns')->sole()->id;
        $item = DB::table('training_assignments')->sole()->id;
        $this->courseUrl = "/capacitacion/$this->id";
        $this->entry = "$this->courseUrl/asignaciones/$item";
    };
});

it('anticipa la nómina vigente, incorpora solo altas del alcance y mantiene las inscripciones anteriores', function () {
    expect($this->get('/capacitacion')->inertiaProps('roster.0.name'))->toBe('Participante Boreal');
    ($this->publish)();
    $target = "/capacitacion?id=$this->id&scope=mine";
    $this->assertDatabaseHas('notice_outbox', ['user_id' => $this->student->id, 'key' => "training.$this->id", 'url' => $target]);
    DB::table('inbox_messages')->where('key', "training.$this->id")->update(['url' => "/capacitacion?id=$this->id"]);
    $notice = DB::table('inbox_messages')->where('key', "training.$this->id")->sole();
    $this->actingAs($this->student)->getJson('/bandeja/resumen')->assertJsonPath('messages.0.action', 'Abrir curso');
    $this->post("/bandeja/$notice->id/abrir")->assertRedirect($target);
    $this->actingAs($this->officer);
    $new = DB::table('people')->insertGetId(['name' => 'Alta en el taller']);
    DB::table('assignments')->insert(['person_id' => $new] + $this->job);
    DB::table('assignments')->insert(['person_id' => DB::table('people')->insertGetId(['name' => 'Otro cargo']),
        'position_id' => DB::table('positions')->insertGetId(['name' => 'Diseño'])] + $this->job);
    $this->actingAs($this->student)->post("$this->courseUrl/nomina", ['version' => 1])->assertForbidden();
    expect($this->get('/capacitacion')->inertiaProps('roster'))->toBe([]);
    $this->actingAs($this->officer);
    foreach ([1, 2] as $i) {
        $this->post("$this->courseUrl/nomina", ['version' => 1])->assertValid()->assertRedirect();
    }
    $this->assertDatabaseCount('training_assignments', 2);
    $this->actingAs($this->student);
    expect($this->get("/capacitacion?id=$this->id")->inertiaProps('detail.assignments'))->toHaveCount(1);
    $this->post("$this->courseUrl/asignaciones/".DB::table('training_assignments')->where('person_id', $new)->value('id').'/respuestas', ['version' => 1, 'answers' => [1]])->assertForbidden();
});

it('protege la presentación por empresa y versión y nunca serializa la clave de respuestas', function () {
    $pdf = "%PDF-1.4\ncontenido sintético";
    ($this->publish)(['presentation' => UploadedFile::fake()->createWithContent('curso.pdf', $pdf)]);
    $this->actingAs($this->student);
    $view = $this->get("/capacitacion?id=$this->id")->assertOk()->inertiaProps('detail');
    expect($view['materials'][0]['video_url'])->toBe($this->course['video_url'])
        ->and($view['quiz'][0])->toBe(['prompt' => '¿Qué canal usas?', 'options' => ['Abierto', 'Interno']])
        ->and(str_contains(json_encode($view, JSON_THROW_ON_ERROR), 'correct'))->toBeFalse()
        ->and(str_contains(json_encode($view, JSON_THROW_ON_ERROR), 'presentation_id'))->toBeFalse();
    $path = "$this->courseUrl/material/1/presentacion";
    $this->get($path)->assertOk()->assertContent($pdf);
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    $this->actingAs($this->officer)->post("$this->courseUrl/material", ['version' => 1, 'material' => 'Revisión', 'remove_presentation' => true])->assertValid();
    $this->get("$this->courseUrl/material/2/presentacion")->assertNotFound();
    $this->get($path)->assertOk();
    $this->actingAs($this->student)->get($path)->assertForbidden();
    expect($this->get("/capacitacion?id=$this->id")->inertiaProps('detail.materials'))->toHaveCount(1);
});

it('corrige en servidor, respalda los reintentos y exige la versión, el titular y la puntuación real', function () {
    ($this->publish)();
    $url = "$this->entry/respuestas";
    $right = ['version' => 1, 'answers' => [1]];
    $this->post($url, $right)->assertForbidden();
    $this->post("$this->entry/intentos", ['version' => 1, 'score' => 100, 'evidence' => UploadedFile::fake()->createWithContent('prueba.txt', 'ensayo')])->assertInvalid('score');
    $this->actingAs($this->student);
    foreach ([['score' => 100], ['answers' => [3]], ['version' => 2], ['answers' => [0, 1]], ['actor_id' => $this->officer->id]] as $invalid) {
        $this->post($url, $invalid + $right)->assertInvalid();
    }
    $this->post($url, ['answers' => [0]] + $right)->assertValid()->assertRedirect();
    expect(DB::table('training_attempts')->sole()->score)->toBe(0);
    $this->get("$this->entry/certificado")->assertForbidden();
    $this->post($url, $right)->assertValid()->assertRedirect();
    $this->post($url, $right)->assertInvalid();
    $this->assertDatabaseCount('training_attempts', 2);
    $attempt = DB::table('training_attempts')->where('passed', true)->sole();
    expect($attempt->score)->toBe(100);
    $this->get("$this->entry/intentos/$attempt->id")->assertOk()->assertSee('Interno');
    $this->get("$this->entry/certificado")->assertOk();
});

it('requiere resolver la nueva versión cuando la asistencia sigue pendiente', function () {
    ($this->publish)(['attendance_required' => true]);
    $this->actingAs($this->student)->post("$this->entry/respuestas", ['version' => 1, 'answers' => [1]])->assertValid()->assertRedirect();
    $this->actingAs($this->officer)->post("$this->courseUrl/material", ['version' => 1, 'material' => 'Material revisado'])->assertValid();
    $this->post("$this->entry/asistencia", ['version' => 2, 'evidence' => UploadedFile::fake()->createWithContent('asistentes.txt', 'Asistencia registrada')])->assertValid();
    $this->get("$this->entry/certificado")->assertForbidden();
    $this->actingAs($this->student)->post("$this->entry/respuestas", ['version' => 2, 'answers' => [1]])->assertValid();
    $this->get("$this->entry/certificado")->assertOk();
});

it('rechaza recursos, preguntas y puntajes inconsistentes antes de convocar', function () {
    $question = $this->course['quiz'][0];
    foreach ([['video_url' => 'http://inseguro.test'], ['video_url' => 'https://user:pass@ejemplo.test'], ['minimum_score' => 0],
        ['presentation' => UploadedFile::fake()->createWithContent('curso.pdf', 'archivo de texto')],
        ['quiz' => [['correct' => 2] + $question]], ['quiz' => [['options' => ['Uno', 'uno']] + $question]], ['quiz' => array_fill(0, 11, $question)]] as $invalid) {
        $this->post('/capacitacion', $invalid + $this->course)->assertInvalid();
    }
    $this->assertDatabaseCount('training_campaigns', 0);
});

it('evita acreditar asistencia o notas antes del inicio y registrar asistencia desde una versión obsoleta', function () {
    ($this->publish)(['starts_on' => today()->addDay()->toDateString(), 'quiz' => [], 'attendance_required' => true]);
    $evidence = ['evidence' => UploadedFile::fake()->createWithContent('registro.txt', 'Registro simulado'), 'version' => 1];
    $this->post("$this->entry/asistencia", $evidence)->assertInvalid('evidence');
    $this->post("$this->entry/intentos", ['score' => 100] + $evidence)->assertInvalid('score');
    $this->travel(2)->days();
    $this->post("$this->courseUrl/material", ['version' => 1, 'material' => 'Revisión del curso'])->assertValid();
    $this->post("$this->entry/asistencia", $evidence)->assertInvalid('version');
    $this->assertDatabaseCount('training_attempts', 0);
    $this->assertDatabaseCount('extension_proofs', 0);
});

it('muestra en la agenda únicamente las capacitaciones propias pendientes y vigentes', function () {
    ($this->publish)();
    $agenda = function (): array {
        $items = $this->get('/mi-trabajo')->assertOk()->inertiaProps('items');

        return array_values(array_filter($items, fn (array $item) => $item['kind'] === 'training'));
    };
    expect($agenda())->toBeEmpty();

    $this->actingAs($this->student);
    expect($agenda())->toEqual([[
        'kind' => 'training',
        'title' => $this->course['name'],
        'due_on' => $this->course['due_on'],
        'url' => "/capacitacion?id=$this->id&scope=mine",
    ]]);
    $this->student->assignRole('oficial');
    DB::table('assignments')->where('person_id', $this->student->person_id)->update(['ends_at' => now()]);
    expect($agenda())->toBeEmpty();
    DB::table('assignments')->where('person_id', $this->student->person_id)->update(['ends_at' => null]);
    $this->post("$this->entry/respuestas", ['version' => 1, 'answers' => [1]])->assertValid()->assertRedirect();
    expect($agenda())->toBeEmpty();
});

it('ofrece agenda y distingue la gestión documental de la lectura', function () {
    $manager = $this->get('/mi-trabajo')->assertOk()->inertiaProps('auth');
    expect($manager['nav'])->toContain('/mi-trabajo', '/evidencias?view=plantillas');
    $reader = $this->actingAs($this->student)->get('/mi-trabajo')->assertOk()->inertiaProps('auth');
    expect($reader['nav'])->toContain('/mi-trabajo');
    $this->assertNotContains('/evidencias?view=plantillas', $reader['nav']);
});
