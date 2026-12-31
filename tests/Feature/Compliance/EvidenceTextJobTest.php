<?php

use App\Compliance\Actions\ManageEvidenceText;
use App\Compliance\Jobs\ProcessEvidenceText;
use App\Compliance\Queries\EvidenceTextQuery;
use App\Compliance\Services\ExtractEvidenceText;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->travelTo('2026-06-01 10:00');
    Storage::fake('private');
    Queue::fake([ProcessEvidenceText::class]);
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->owner = User::factory()->create();
    $this->company = DB::table('companies')->insertGetId(['name' => 'Laboratorio de pruebas', 'country' => 'CL']);
});

function evidenceTextUpload(string $framework = 'annex', string $text = 'Bitácora privada del telescopio'): int
{
    $company = test()->company;
    $control = DB::table('controls')->insertGetId(['code' => 'A.8.'.(DB::table('controls')->count() + 1), 'name' => 'Registros']);
    $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => $framework, 'edition' => '2022']);
    $period = ['period_from' => '2026-05-01', 'period_until' => '2026-05-31'];
    $scope = DB::table('control_scopes')->insertGetId($period + [
        'company_id' => $company, 'service' => 'Calibración '.$control, 'processes' => 'Óptica', 'needs' => 'Integridad', 'stakeholders' => 'Taller',
    ]);
    $decision = DB::table('control_decisions')->insertGetId([
        'control_id' => $control, 'scope_id' => $scope, 'edition_id' => $edition, 'applicable' => true, 'justification' => 'Respaldo',
        'created_at' => now(), 'author_id' => test()->officer->id, 'owner_id' => test()->officer->id,
    ]);
    $fields = $period + ['title' => 'Registro de junio', 'owner_id' => test()->owner->id, 'due_on' => '2026-06-01'];
    $schedule = DB::table('evidence_schedules')->insertGetId($fields + ['decision_ids' => "[$decision]", 'interval_days' => 0]);
    $request = DB::table('evidence_requests')->insertGetId($fields + [
        'company_id' => $company, 'schedule_id' => $schedule, 'decision_id' => $decision, 'original_due_on' => '2026-06-01',
    ]);
    test()->actingAs(test()->owner)->post("/evidencias/solicitudes/$request/presentar", [
        'file' => UploadedFile::fake()->createWithContent('informe.txt', $text), 'valid_until' => '2026-06-30',
    ])->assertValid()->assertRedirect();

    return DB::table('document_versions')->max('id');
}

function runEvidenceTextJob(): void
{
    $job = Queue::pushed(ProcessEvidenceText::class)->last();
    expect($job)->toBeInstanceOf(ProcessEvidenceText::class);
    app()->call([$job, 'handle']);
}

it('prepara una versión confirmada una sola vez, con almacenamiento cifrado y sin exponer el control', function () {
    $id = evidenceTextUpload();
    Queue::assertPushed(ProcessEvidenceText::class, 1);
    $query = app(EvidenceTextQuery::class);
    expect($query->forUser($this->owner)->get($id)->processing_status)->toBe('pending');
    runEvidenceTextJob();
    runEvidenceTextJob();
    $row = $query->forUser($this->owner, $id)->sole();
    expect($row->processing_status)->toBe('ready')->and($row->revision)->toBe(1)
        ->and($row->pages[0]['text'])->toContain('telescopio')->and($row->control_code)->toBeNull()
        ->and($row->can_manage)->toBeFalse()->and($row->reviewed)->toBeFalse()
        ->and($query->forUser($this->officer)->sole()->control_code)->toBe('A.8.1')
        ->and($query->forUser(User::factory()->create()))->toBeEmpty()
        ->and(DB::table('evidence_texts')->sole()->pages)->not->toContain('telescopio')
        ->and(DB::table('audit_events')->pluck('changes')->toJson())->not->toContain('telescopio')
        ->and(DB::table('system_events')->pluck('details')->toJson())->not->toContain('telescopio');
});

it('omite otros marcos y comprueba período, empresa, control y huella antes de procesar', function (string $cause) {
    $id = evidenceTextUpload($cause === 'marco' ? 'requirement' : 'annex');
    if ($cause === 'marco') {
        Queue::assertNotPushed(ProcessEvidenceText::class);
    } else {
        match ($cause) {
            'período' => DB::table('evidence_requests')->update(['period_until' => '2026-08-01']),
            'empresa' => DB::table('evidence_requests')->update(['company_id' => DB::table('companies')->insertGetId(['name' => 'Otra unidad', 'country' => 'CL'])]),
            'control' => DB::table('control_editions')->update(['control_id' => DB::table('controls')->insertGetId(['code' => 'B.7', 'name' => 'Otro'])]),
            'huella' => DB::table('document_versions')->where('id', $id)->update(['sha256' => str_repeat('a', 64)]),
            'daño' => DB::table('document_versions')->where('id', $id)->update(['damaged_at' => now()]),
            'sin confirmar' => DB::table('document_versions')->where('id', $id)->update(['confirmed_at' => null]),
            default => throw new InvalidArgumentException('Caso de prueba desconocido'),
        };
        runEvidenceTextJob();
    }
    expect(DB::table('evidence_texts')->whereNotNull('pages')->count())->toBe(0)
        ->and(app(EvidenceTextQuery::class)->forUser($this->officer)->pluck('pages')->flatten())->toBeEmpty();
})->with(['marco', 'período', 'empresa', 'control', 'huella', 'daño', 'sin confirmar']);

it('deniega la lectura en cola tras la baja del actor y permite recuperar el lote solo al oficial', function () {
    $id = evidenceTextUpload();
    $this->owner->update(['active' => false]);
    runEvidenceTextJob();
    expect(DB::table('evidence_texts')->sole()->status)->toBe('failed');
    $this->artisan('tayka:preparar-texto-evidencias', ['actor' => $this->owner->id])->assertFailed();
    $this->artisan('tayka:preparar-texto-evidencias', ['actor' => $this->officer->id, '--batch' => 1])->assertSuccessful();
    runEvidenceTextJob();
    $this->artisan('tayka:preparar-texto-evidencias', ['actor' => $this->officer->id])->assertSuccessful();
    Queue::assertPushed(ProcessEvidenceText::class, 2);
    expect(app(EvidenceTextQuery::class)->forUser($this->officer)->get($id)->revision)->toBe(1);
});

it('revisa solo la lectura vigente y conserva el último texto válido si falla un reproceso', function () {
    $id = evidenceTextUpload();
    runEvidenceTextJob();
    $action = app(ManageEvidenceText::class);
    expect(fn () => $action->review($this->owner, $id, 1))->toThrow(HttpException::class)
        ->and(fn () => $action->reprocess($this->owner, $id))->toThrow(HttpException::class);
    $this->actingAs($this->officer);
    $action->review($this->officer, $id, 1);
    $action->review($this->officer, $id, 1);
    $query = app(EvidenceTextQuery::class);
    expect($query->forUser($this->officer)->sole()->reviewed)->toBeTrue()
        ->and(DB::table('audit_events')->where('event', 'evidence.text.reviewed')->count())->toBe(1);
    $action->reprocess($this->officer, $id);
    runEvidenceTextJob();
    expect(fn () => $action->review($this->officer, $id, 1))->toThrow(HttpException::class);
    $action->reprocess($this->officer, $id);
    app()->bind(ExtractEvidenceText::class, fn () => throw new RuntimeException('No repetir secreto telescopio'));
    runEvidenceTextJob();
    $row = $query->forUser($this->officer)->sole();
    expect($row->processing_status)->toBe('failed')->and($row->revision)->toBe(2)
        ->and($row->reviewed)->toBeFalse()->and($row->pages[0]['text'])->toContain('telescopio')
        ->and(DB::table('evidence_requests')->sole()->status)->toBe('review')
        ->and(DB::table('document_versions')->sole()->status)->toBe('review')
        ->and(DB::table('audit_events')->pluck('changes')->toJson())->not->toContain('telescopio');
});

it('no ejecuta como presentador a quien ya solo puede descargar el archivo', function () {
    $id = evidenceTextUpload();
    rbacGrant($this->owner, 'evidence.view', $this->company);
    rbacGrant($this->owner, 'evidence.file', $this->company);
    DB::table('evidence_requests')->update(['owner_id' => User::factory()->create()->id]);
    runEvidenceTextJob();
    expect(app(EvidenceTextQuery::class)->forUser($this->owner, $id)->sole()->processing_status)->toBe('failed')
        ->and(DB::table('evidence_texts')->sole()->pages)->toBeNull();
});

it('resuelve permisos y códigos en lote sin consultar la base por cada resultado de búsqueda', function () {
    evidenceTextUpload();
    $query = app(EvidenceTextQuery::class);
    $queries = function (User $actor, int $expected) use ($query): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            expect($query->forUser($actor))->toHaveCount($expected);

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    };
    $first = $queries($this->owner, 1);
    evidenceTextUpload();
    evidenceTextUpload();
    expect($queries($this->owner, 3))->toBeLessThanOrEqual($first + 1);
    $this->artisan('tayka:verificar-eventos')->assertSuccessful();
});

it('no libera un trabajo si la transacción exterior se revierte', function () {
    DB::beginTransaction();
    try {
        evidenceTextUpload();
    } finally {
        DB::rollBack();
    }
    Queue::assertNotPushed(ProcessEvidenceText::class);
    expect(DB::table('evidence_texts')->count())->toBe(0);
});
