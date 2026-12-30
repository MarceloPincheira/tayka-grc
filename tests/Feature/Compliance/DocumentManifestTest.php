<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Tester\CommandTester;

beforeEach(function () {
    Storage::fake('private');
    $officer = User::factory()->create()->assignRole('oficial');
    $this->base = [
        'title' => 'Procedimiento de ensayo', 'kind' => 'procedure',
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Planta de pruebas', 'country' => 'CL']),
        'valid_from' => today()->toDateString(), 'markdown' => '# Ensayo de inventario',
    ];
    $this->actingAs($officer)->post('/evidencias/documentos', $this->base)->assertValid()->assertRedirect();
});

function documentManifestTester(): CommandTester
{
    return new CommandTester(Artisan::all()['documentos:manifiesto']);
}

it('genera un corte repetible de originales y emisiones sin datos personales y lo compara por entrada estándar', function () {
    $v = DB::table('document_versions')->sole();
    $source = $this->base['markdown'];
    $pdf = $this->get("/evidencias/versiones/$v->id/exportar/pdf")->assertOk()->getContent();
    $issue = DB::table('document_issues')->sole();
    $initial = DB::table('audit_events')->count();
    $cmd = documentManifestTester();
    expect($cmd->execute([]))->toBe(0);
    $reference = $cmd->getDisplay();
    $lines = array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), explode("\n", trim($reference)));
    expect($lines[0])->toBe(['schema' => 'tayka-documentos-v1'])
        ->and($lines[1])->toMatchArray(['version_id' => $v->id, 'document_id' => $v->document_id,
            'number' => 1, 'status' => 'draft', 'sha256' => hash('sha256', $source), 'bytes' => strlen($source)])
        ->and($lines[2])->toMatchArray(['issue_id' => $issue->id, 'version_id' => $v->id,
            'format' => 'pdf', 'sha256' => hash('sha256', $pdf), 'bytes' => strlen($pdf)])
        ->and($lines[3])->toBe(['versions' => 1, 'issues' => 1])
        ->and($reference)->not->toContain($v->title, $source, $v->object_key, 'Planta de pruebas', 'author_id', 'issued_by');
    $this->travel(1)->day();
    expect($cmd->execute([]))->toBe(0)->and($cmd->getDisplay())->toBe($reference)
        ->and($cmd->setInputs([trim($reference)])->execute(['--verificar' => true]))->toBe(0)
        ->and($cmd->getDisplay())->toContain('Coinciden');
    $this->assertDatabaseCount('audit_events', $initial);
    $this->assertDatabaseCount('document_issues', 1);
});

it('detiene el corte ante un original inconsistente sin escribir avisos ni modificar la ficha', function (string $case) {
    $cmd = documentManifestTester();
    $v = DB::table('document_versions')->sole();
    match ($case) {
        'ausente' => Storage::disk('private')->delete($v->object_key),
        'ilegible' => Storage::disk('private')->put($v->object_key, 'ilegible'),
        'alterado' => Storage::disk('private')->put($v->object_key, Crypt::encryptString(base64_encode('cambio'))),
        'pendiente' => DB::table('document_versions')->update(['confirmed_at' => null]),
        'dañado' => DB::table('document_versions')->update(['damaged_at' => now()]),
        'estado desconocido' => DB::table('document_versions')->update(['status' => 'dato reservado']),
        'diseño' => DB::table('document_designs')->insert([
            'version_id' => $v->id, 'template_revision_id' => DB::table('document_template_revisions')->value('id'), 'editor' => 'ilegible',
        ]),
        default => throw new InvalidArgumentException,
    };
    $before = DB::table('document_versions')->sole();
    $initial = DB::table('audit_events')->count();
    expect($cmd->execute([]))->toBe(1)
        ->and($cmd->getDisplay())->toContain("versión #$v->id")
        ->and($cmd->getDisplay())->not->toContain($v->object_key, $v->title, 'dato reservado', 'tayka-documentos-v1')
        ->and(DB::table('document_versions')->sole())->toEqual($before);
    $this->assertDatabaseCount('audit_events', $initial);
})->with(['ausente', 'ilegible', 'alterado', 'pendiente', 'dañado', 'estado desconocido', 'diseño']);

it('rechaza una emisión con la fuente o el contenido alterados sin filtrar el documento', function (string $column) {
    $cmd = documentManifestTester();
    $v = DB::table('document_versions')->sole();
    $this->get("/evidencias/versiones/$v->id/exportar/docx")->assertOk();
    $issue = DB::table('document_issues')->sole();
    DB::table('document_issues')->update([$column => str_repeat('0', 64)]);
    expect($cmd->execute([]))->toBe(1)
        ->and($cmd->getDisplay())->toContain("emisión #$issue->id")
        ->and($cmd->getDisplay())->not->toContain('tayka-documentos-v1', $v->title);
})->with(['source_sha256', 'sha256', 'content']);

it('rechaza referencias truncadas y diferencias aun si el origen conserva coherencia interna', function (string $case) {
    $cmd = documentManifestTester();
    $v = DB::table('document_versions')->sole();
    if ($case === 'eliminar emisión') {
        $this->get("/evidencias/versiones/$v->id/exportar/pdf")->assertOk();
    }
    expect($cmd->execute([]))->toBe(0);
    $reference = trim($cmd->getDisplay());
    if ($case === 'reemplazo') {
        $changed = '# Otra versión';
        Storage::disk('private')->put($v->object_key, Crypt::encryptString(base64_encode($changed)));
        DB::table('document_versions')->update(['bytes' => strlen($changed), 'sha256' => hash('sha256', $changed)]);
    } elseif ($case === 'estado') {
        DB::table('document_versions')->update(['status' => 'review']);
    } elseif ($case === 'título') {
        DB::table('documents')->update(['title' => 'Otra ficha']);
    } elseif ($case === 'eliminar emisión') {
        DB::table('document_issues')->delete();
    } elseif ($case === 'añadir emisión') {
        $this->get("/evidencias/versiones/$v->id/exportar/pdf")->assertOk();
    } elseif ($case === 'truncada') {
        $reference = substr($reference, 0, -4);
    } else {
        $reference .= "\ncontenido adicional";
    }
    expect($cmd->setInputs([$reference])->execute(['--verificar' => true]))->toBe(1)
        ->and($cmd->getDisplay())->toContain('Diferencia')
        ->and($cmd->getDisplay())->not->toContain($v->object_key, $v->title, 'contenido adicional');
})->with(['reemplazo', 'estado', 'título', 'eliminar emisión', 'añadir emisión', 'truncada', 'sobrante']);
