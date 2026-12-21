<?php

use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

it('rechaza almacenamiento HTTP y evita depuración y cookies de sesión inseguras con configuración de producción', function () {
    $provider = new AppServiceProvider(app());
    $previous = app()->environment();
    try {
        app()->instance('env', 'production');
        config(['app.env' => 'production', 'app.debug' => true, 'session.secure' => false, 'filesystems.disks.private.endpoint' => 'http://storage.example.invalid']);
        expect(fn () => $provider->boot())->toThrow(RuntimeException::class, 'El almacenamiento privado requiere HTTPS.');
        config(['filesystems.disks.private.endpoint' => 'https://storage.example.invalid']);
        $provider->boot();
        expect(config('app.debug'))->toBeFalse()->and(config('session.secure'))->toBeTrue()
            ->and(parse_url(url('/evidencias'), PHP_URL_SCHEME))->toBe('https');
    } finally {
        app()->instance('env', $previous);
        DB::prohibitDestructiveCommands(false);
    }
});

it('detecta un objeto eliminado y registra una sola alerta interna sin divulgar la ruta del objeto', function () {
    Storage::fake('private');
    $user = User::factory()->create()->assignRole('oficial');
    $company = DB::table('companies')->insertGetId(['country' => 'CL', 'name' => 'Filial']);
    $this->actingAs($user)->post('/evidencias/documentos', [
        'title' => 'Proceso interno', 'company_id' => $company, 'kind' => 'procedure',
        'file' => UploadedFile::fake()->createWithContent('proceso.txt', 'Procedimiento interno'),
        'valid_from' => today()->toDateString(), 'valid_until' => today()->addMonth()->toDateString(),
    ])->assertRedirect()->assertValid();
    $v = DB::table('document_versions')->sole();
    foreach (['review', 'approve', 'publish'] as $action) {
        $this->post("/evidencias/versiones/$v->id/transicion", compact('action'))->assertRedirect()->assertValid();
    }
    expect(DocumentPolicy::current()->count())->toBe(1);
    $this->get('/evidencias')->assertDontSee($v->object_key)->assertDontSee($v->sha256);
    Storage::disk('private')->delete($v->object_key);
    $this->artisan('cumplimiento:conciliar')->expectsOutputToContain("No se pudo verificar la versión $v->id")->assertFailed();
    $this->artisan('cumplimiento:conciliar')->expectsOutputToContain("Versión $v->id incompleta o dañada")->assertFailed();
    expect(DocumentPolicy::current()->count())->toBe(0);
    $this->get("/evidencias/versiones/$v->id")->assertForbidden()->assertDontSee($v->object_key);
    $alert = DB::table('inbox_messages')->where('key', "version.damaged.$v->id")->sole();
    expect($alert->user_id)->toBe($user->id)->and(str_contains($alert->message, $v->object_key))->toBeFalse();
    $audit = DB::table('audit_events')->where('event', 'version.damaged')->sole();
    expect($audit->object_id)->toBe((string) $v->id)->and($audit->result)->toBe('denied')
        ->and(str_contains($audit->changes, $v->object_key))->toBeFalse();
});

it('trata caracteres de marcado como datos y descarta propiedades que el cliente no puede controlar', function () {
    $user = User::factory()->create()->assignRole('oficial');
    $text = "Operación O'Higgins <revisión> & área jurídica";
    $this->actingAs($user)->post('/controles', [
        'code' => 'CONTROL-01', 'name' => $text, 'framework' => 'annex', 'edition' => '2022',
        'guidance' => $text, 'author_id' => -1, 'status' => 'approved', 'id' => -2,
    ])->assertRedirect()->assertValid();
    $this->get('/controles')->assertOk()->assertDontSee('<revisión>', false)
        ->assertInertia(fn (Page $page) => $page->where('editions.0.name', $text)->where('editions.0.guidance', $text));
    $entry = DB::table('audit_events')->where('event', 'control.edition')->sole();
    expect($entry->user_id)->toBe($user->id)->and(DB::table('controls')->sole()->id)->toBeGreaterThan(0);
    $this->post('/controles', ['name' => $text, 'code' => ['CONTROL-01'], 'framework' => 'annex', 'edition' => '2022'])->assertInvalid('code');
    $this->assertDatabaseCount('control_editions', 1);
});
