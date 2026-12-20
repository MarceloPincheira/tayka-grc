<?php

use App\Models\User;
use Database\Seeders\ReviewSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

it('permite al oficial descargar la evidencia y su copia protegida y revisar la carga de Excel de ejemplo', function () {
    config(['filesystems.disks.private.driver' => 'local']);
    Storage::fake('private');
    $officer = User::factory()->create()->assignRole('oficial');
    $this->seed(ReviewSeeder::class);

    $package = DB::table('diligence_packages')->sole();
    $versions = json_decode($package->versions, true, 512, JSON_THROW_ON_ERROR);
    expect($versions)->toHaveCount(1);
    $version = $versions[0];
    $batch = DB::table('exchange_batches')->where('user_id', $officer->id)->sole();
    $this->assertDatabaseHas('document_versions', ['id' => $version, 'status' => 'approved']);
    $this->actingAs(User::factory()->create())->get("/evidencias/versiones/$version")->assertForbidden();
    $this->get("/terceros/paquetes/$package->id")->assertForbidden();
    $this->get("/intercambio?batch=$batch->id")->assertForbidden();

    $this->actingAs($officer)->get("/terceros?id=$package->questionnaire_id")->assertInertia(fn (Page $page) => $page
        ->where('packages.0.id', $package->id)->where('packages.0.available', true)->where('packages.0.versions', [$version]));
    $original = $this->get("/evidencias/versiones/$version")->assertOk()->assertDownload()->getContent();
    $terms = ['REV-042', 'NX-017', 'NX-021'];
    expect($original)->toContain(...$terms);
    $download = $this->get("/terceros/paquetes/$package->id")->assertOk()->assertDownload("entrega-$package->id.zip")
        ->assertHeader('Content-Type', 'application/zip');
    $file = UploadedFile::fake()->createWithContent('entrega.zip', $download->getContent());
    $zip = new ZipArchive;
    expect($zip->open($file->getRealPath(), ZipArchive::RDONLY))->toBeTrue();
    try {
        $index = json_decode((string) $zip->getFromName('indice.json'), true, 512, JSON_THROW_ON_ERROR);
        $copy = "respaldos/version-$version.txt";
        expect($zip->numFiles)->toBe(2)
            ->and($index)->toHaveCount(1)
            ->and($index[0]['requisito'])->toBe('ACC-02')
            ->and($index[0]['archivos'])->toBe([$copy])
            ->and($index[0]['respuesta'])->toContain('[oculto]')
            ->and(str_contains($index[0]['respuesta'], 'REV-042'))->toBeFalse()
            ->and($zip->getFromName($copy))->toBe(str_replace($terms, '[oculto]', $original));
    } finally {
        $zip->close();
    }
    $this->assertDatabaseHas('diligence_packages', ['id' => $package->id, 'sent_at' => null, 'confirmed_by' => null]);

    $this->get("/intercambio?batch=$batch->id")->assertInertia(fn (Page $page) => $page
        ->where('canImport', true)->where('preview.id', $batch->id)->where('preview.template_id', $batch->template_id)
        ->has('preview.rows', 2)->where('preview.rows.0.error', null)->where('preview.rows.1.error', null)
        ->where('preview.rows.0.before.progress', 65)->where('preview.rows.0.fields.progress', '75')
        ->where('preview.rows.1.before', null)->where('preview.rows.1.fields.owner_position', '[Ejemplo] CTO')
        ->missing('preview.rows.0.done')->missing('preview.rows.1.done'));
    $this->assertDatabaseCount('exchange_changes', 0);
});
