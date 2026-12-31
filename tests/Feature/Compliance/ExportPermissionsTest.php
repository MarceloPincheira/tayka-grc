<?php

use App\Compliance\Services\WordDocument;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use Tests\Support\DocumentArchive;

function allowDocumentOperation(User $reader, User $officer, int $company, int $document, string $operation): int
{
    return DB::table('privilege_requests')->insertGetId([
        'user_id' => $reader->id, 'requested_by' => $officer->id, 'decided_by' => $officer->id,
        'resource' => 'permission', 'action' => 'grant', 'scope_kind' => 'R', 'scope_type' => 'document',
        'resource_id' => $document, 'company_id' => $company, 'permission_code' => "document.$operation",
        'reason' => 'Revisión del ejemplar', 'status' => 'granted', 'starts_at' => now(), 'granted_at' => now(),
    ]);
}

it('exige el permiso de original para incluir Markdown en el ZIP y vuelve a comprobarlo antes de entregar', function () {
    Storage::set('private', Storage::fake('rbac-zip-'.DB::getDatabaseName()));
    $officer = User::factory()->create()->assignRole('oficial');
    $reader = User::factory()->create();
    $company = DB::table('companies')->insertGetId(['name' => 'Distribución de ensayo', 'country' => 'CL']);
    $source = "# Procedimiento\n\nConsultar el registro.";
    $this->actingAs($officer)->post('/evidencias/documentos', [
        'company_id' => $company, 'kind' => 'procedure', 'title' => 'Permisos',
        'valid_from' => today()->toDateString(), 'valid_until' => today()->addMonth()->toDateString(),
        'markdown' => $source,
    ])->assertValid()->assertRedirect();
    $v = DB::table('document_versions')->sole();
    $path = "/evidencias/versiones/$v->id";
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("$path/transicion", compact('action'))->assertValid()->assertRedirect();
    }

    $permit = fn (string $operation) => allowDocumentOperation($reader, $officer, $company, $v->document_id, $operation);
    foreach (['view', 'file', 'export'] as $operation) {
        $permit($operation);
    }
    $url = "$path/exportar/docx";
    $this->actingAs($reader)->get($path)->assertForbidden();
    $this->get("$url?markdown=1")->assertForbidden();
    $this->assertDatabaseCount('document_issues', 0);
    $copy = $this->get($url)->assertOk()->getContent();
    $grant = $permit('download');
    $zip = $this->get("$url?markdown=1")->assertOk()->getContent();
    $prefix = "permisos-$v->document_id-v1";
    expect(DocumentArchive::entries($zip))->toBe(["$prefix.md" => $source, "$prefix.docx" => $copy]);

    $revoked = false;
    DB::listen(function (QueryExecuted $query) use ($grant, &$revoked) {
        if (! $revoked && str_starts_with($query->sql, 'select * from "document_issues"')) {
            $revoked = true;
            DB::table('privilege_requests')->where('id', $grant)->update(['status' => 'revoked']);
        }
    });
    $this->get("$url?markdown=1")->assertForbidden();
    expect($revoked)->toBeTrue()
        ->and(DB::table('audit_events')->where('event', 'document.export.bundle')->count())->toBe(1);
});

it('permite consultar una transcripción sin dar acceso a descargar el Markdown derivado', function () {
    Storage::set('private', Storage::fake('rbac-transcription-'.DB::getDatabaseName()));
    $officer = User::factory()->create()->assignRole('oficial');
    $reader = User::factory()->create();
    $company = DB::table('companies')->insertGetId(['name' => 'Distribución de ensayo', 'country' => 'CL']);
    $word = new PhpWord;
    $word->addSection()->addText('Ensayo de acceso');
    $this->actingAs($officer)->post('/evidencias/documentos', [
        'company_id' => $company, 'kind' => 'procedure', 'title' => 'Manual de prueba',
        'valid_from' => today()->toDateString(), 'valid_until' => today()->addMonth()->toDateString(),
        'file' => UploadedFile::fake()->createWithContent('manual.docx', WordDocument::bytes($word)),
    ])->assertValid()->assertRedirect();
    $v = DB::table('document_versions')->sole();
    $path = "/evidencias/versiones/$v->id";
    $this->postJson("$path/transcripciones")->assertCreated();
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("$path/transicion", compact('action'))->assertValid()->assertRedirect();
    }
    foreach (['view', 'file'] as $operation) {
        allowDocumentOperation($reader, $officer, $company, $v->document_id, $operation);
    }
    $this->actingAs($reader)->getJson("$path/transcripciones")->assertOk()->assertSee('Ensayo de acceso');
    $this->get("$path/transcripciones/1/descarga")->assertForbidden();
    $this->assertDatabaseMissing('audit_events', ['event' => 'transcription.download', 'user_id' => $reader->id]);
    allowDocumentOperation($reader, $officer, $company, $v->document_id, 'download');
    $this->get("$path/transcripciones/1/descarga")->assertOk()->assertSee('Ensayo de acceso');
});
