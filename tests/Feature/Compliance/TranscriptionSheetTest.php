<?php

use App\Compliance\Models\DocumentTemplate;
use App\Compliance\Models\DocumentTemplateRevision;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\TranscriptionSheet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** @return array{object{title:string,document_id:int}, User} */
function createTranscriptionSource(): array
{
    Storage::fake('private');
    $author = User::factory()->create()->assignRole('oficial');
    test()->actingAs($author)->post('/evidencias/documentos', [
        'company_id' => DB::table('companies')->insertGetId(['name' => 'Pruebas de formato', 'country' => 'CL']),
        'kind' => 'procedure',
        'title' => 'Gestión de materiales',
        'file' => UploadedFile::fake()->createWithContent('muestra.pdf', "%PDF-1.5\n%%EOF"),
        'valid_from' => '2027-01-01',
        'valid_until' => '2027-03-31',
    ])->assertValid()->assertRedirect();
    $source = DocumentPolicy::versions()->latest('v.id')->firstOrFail();

    return [$source, $author];
}

it('aplica el diseño vigente del tipo sin mostrar el texto de muestra ni una aprobación ficticia', function () {
    [$source, $author] = createTranscriptionSource();
    $template = DocumentTemplateRevision::current()->where('name', 'Procedimiento')->firstOrFail();
    $updated = $template->replicate();
    $updated->revision = 2;
    $updated->created_at = now();
    $updated->layout = ['header' => 'Edición {{documento.version}}'] + $template->layout;
    $updated->save();

    $sheet = TranscriptionSheet::forVersion($source, $author);

    expect($sheet['template']['revision_id'])->toBe($updated->id)
        ->and($sheet['template']['layout']['header'])->toBe('Edición {{documento.version}}')
        ->and($sheet['template'])->not->toHaveKeys(['body', 'author'])
        ->and($sheet['title'])->toBe($source->title)
        ->and($sheet['fields']['documento.codigo'])->toBe('DOC-'.$source->document_id)
        ->and($sheet['fields']['documento.version'])->toBe('1')
        ->and($sheet['version_rows'][0]['author'])->toBe($author->name)
        ->and($sheet['version_rows'][0]['approver'])->toBe('Pendiente');
});

it('mantiene la lectura sin asignar una plantilla de otro tipo ni una retirada', function () {
    [$source, $author] = createTranscriptionSource();
    DocumentTemplate::query()->whereIn('id', DocumentTemplateRevision::current()->where('kind', 'procedure')->pluck('template_id'))->delete();
    $sheet = TranscriptionSheet::forVersion($source, $author);

    expect($sheet['template'])->toBeNull()
        ->and($sheet['logo_url'])->toBeNull()
        ->and($sheet['number'])->toBe(1);
});

it('muestra el logo configurado por la ruta privada del oficial sin incrustarlo en la respuesta', function () {
    [$source, $author] = createTranscriptionSource();
    $this->post('/organizacion/grupo/logo', [
        'logo' => UploadedFile::fake()->image('simbolo.png', 120, 50),
        'alignment' => 'center', 'width' => 120, 'revision' => 0,
    ])->assertValid();

    $sheet = TranscriptionSheet::forVersion($source, $author);
    expect($sheet['logo_url'])->toStartWith('/organizacion/grupo/logo?v=');
});
