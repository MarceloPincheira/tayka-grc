<?php

use App\Compliance\Actions\ProcessEvidence;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\Backing;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReviewSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    Storage::fake('private');
    $this->officer = User::factory()->create()->assignRole('oficial');
});

it('mantiene los ejemplos fuera de la carga predeterminada y permite cargarlos explícitamente', function () {
    $this->artisan('db:seed', ['--no-interaction' => true])->assertSuccessful();
    $this->assertDatabaseCount('companies', 0);
    $this->assertDatabaseCount('control_decisions', 0);
    $this->assertDatabaseMissing('audit_events', ['event' => 'review.seeded']);

    $this->artisan('db:seed', ['--class' => ReviewSeeder::class, '--no-interaction' => true])->assertSuccessful();
    $this->assertDatabaseCount('companies', 2);
    $this->assertDatabaseCount('control_decisions', 10);
    $this->assertDatabaseHas('audit_events', ['event' => 'review.seeded']);
    expect($this->officer->fresh()->hasRole('oficial'))->toBeTrue();
});

it('restaura roles base de manera idempotente y rechaza una fuente ISO configurada ausente', function () {
    DB::table('roles')->where('name', 'comite')->delete();
    $this->artisan('db:seed', ['--no-interaction' => true])->assertSuccessful();
    $this->artisan('db:seed', ['--no-interaction' => true])->assertSuccessful();
    expect(DB::table('roles')->where('name', 'comite')->where('guard_name', 'web')->count())->toBe(1);
    config(['tayka.iso_seed_path' => '/ruta-inexistente/catalogo.json']);
    expect(fn () => $this->seed(DatabaseSeeder::class))->toThrow(RuntimeException::class);
});

it('revierte los roles base cuando la fuente ISO configurada es inválida', function () {
    $path = tempnam(sys_get_temp_dir(), 'tayka-iso-');
    file_put_contents($path, '{}');
    try {
        DB::table('roles')->where('name', 'comite')->delete();
        config(['tayka.iso_seed_path' => $path]);
        expect(fn () => $this->seed(DatabaseSeeder::class))->toThrow(DomainException::class);
        $this->assertDatabaseMissing('roles', ['name' => 'comite', 'guard_name' => 'web']);
        $this->assertDatabaseMissing('audit_events', ['event' => 'review.seeded']);
    } finally {
        unlink($path);
    }
});

it('carga escenarios relacionados y permite al oficial recorrer los módulos', function () {
    $this->seed(ReviewSeeder::class);
    $company = DB::table('companies')->where('name', '[Ejemplo] Nexo Norte')->sole()->id;
    $this->assertDatabaseCount('sgsi_declarations', 1);
    $this->assertDatabaseHas('corporate_groups', ['id' => 1, 'name' => DB::table('sgsi_declarations')->sole()->group_name]);
    $this->assertDatabaseHas('sgsi_declarations', ['requested_at' => null, 'certified_on' => null, 'certificate_reference' => null]);
    $this->assertDatabaseCount('sgsi_declaration_companies', 2);
    $this->assertDatabaseCount('control_decisions', 10);
    $this->assertDatabaseCount('assignments', 8);
    $this->assertDatabaseCount('raci', 5);
    $this->assertDatabaseCount('duties', 0);
    $this->assertDatabaseCount('incidents', 2);
    expect(DB::table('incidents')->whereNotNull('duty_id')->orWhereNotNull('contacts')->exists())->toBeFalse();
    $this->assertDatabaseCount('risk_assessments', 8);
    $this->assertDatabaseCount('minute_signatures', 2);
    $this->assertDatabaseCount('legal_obligations', 4);
    $this->assertDatabaseCount('measurements', 36);
    ProcessEvidence::run();
    Backing::review();
    $this->assertDatabaseCount('notice_outbox', 0);
    $this->assertDatabaseCount('model_has_roles', 1);
    $this->assertDatabaseCount('model_has_permissions', 0);
    expect(Storage::disk('private')->allFiles())->toHaveCount(14);
    $this->actingAs($this->officer);
    foreach ([
        '/' => 'indicators', '/bandeja' => 'messages.data', '/organizacion' => 'catalogs.functions',
        '/inventario' => 'rows.assets', '/controles' => 'matrix', '/evidencias' => 'items',
        '/riesgos' => 'records', '/acciones' => 'records', '/incidentes' => 'records', '/auditorias' => 'records',
        '/comite' => 'meetings', '/terceros' => 'records', "/comunicaciones?company=$company" => 'chat',
        "/intercambio?company=$company" => 'batches', '/bitacora' => 'rows.data',
    ] as $url => $field) {
        $this->get($url)->assertOk()->assertInertia(fn (Page $page) => $page->has("$field.0"));
    }
    $this->get('/accesos')->assertOk();
    $this->get("/comunicaciones?company=$company")->assertInertia(fn (Page $page) => $page->has('chat', 5)->has('notes', 1));
    $this->assertDatabaseMissing('privilege_requests', ['user_id' => $this->officer->id]);
    expect(DB::table('privilege_requests')->where('status', 'granted')->where(function ($query) {
        $query->where('resource', '!=', 'diligence')->orWhereNull('company_id')->orWhereNull('resource_id')
            ->orWhereNull('ends_at')->orWhereNotIn('action', ['view', 'update']);
    })->exists())->toBeFalse();
    foreach (Questionnaire::all() as $item) {
        $target = $item->reviewed_at ? 'libraryPositions' : 'assignments';
        $this->get("/terceros?id=$item->id")->assertInertia(fn (Page $page) => $page->where("$target.0.name", '[Ejemplo] OSI'));
    }
    $holder = User::where('name', '[Ejemplo] Clara Nexo')->sole();
    expect($holder->allows('view', 'diligence'))->toBeFalse()
        ->and($holder->allows('view', 'diligence', null, $company))->toBeFalse()
        ->and($holder->allows('manage', 'diligence'))->toBeFalse();
});

it('respeta el historial, las credenciales y los cambios locales al repetir la carga', function () {
    $existing = DB::table('companies')->insertGetId(['name' => 'Sociedad previa', 'country' => 'CL']);
    $declaration = DB::table('sgsi_declarations')->insertGetId([
        'version' => 1, 'group_name' => 'Grupo previo', 'statement' => 'Alcance original',
        'created_by' => $this->officer->id, 'created_at' => now(),
    ]);
    $before = $this->officer->refresh()->getRawOriginal();
    $this->seed(ReviewSeeder::class);
    $files = Storage::disk('private')->allFiles();
    DB::table('functions')->where('name', '[Ejemplo] Revisar privilegios')->update(['description' => 'Edición local']);
    $this->seed(ReviewSeeder::class);
    expect($this->officer->refresh()->getRawOriginal())->toBe($before)
        ->and($this->officer->getRoleNames()->all())->toBe(['oficial'])
        ->and(DB::table('sgsi_declarations')->sole()->id)->toBe($declaration)
        ->and(DB::table('control_scopes')->whereNotNull('declaration_id')->count())->toBe(0)
        ->and(Storage::disk('private')->allFiles())->toBe($files);
    $this->assertDatabaseHas('companies', ['id' => $existing, 'name' => 'Sociedad previa']);
    $this->assertDatabaseHas('functions', ['description' => 'Edición local']);
    $this->assertDatabaseCount('companies', 3);
    $this->assertDatabaseCount('users', 4);
    $this->assertDatabaseCount('risks', 3);
    $this->assertDatabaseCount('inbox_messages', 2);
    $this->assertDatabaseCount('audit_events', 1);
    $this->assertDatabaseHas('audit_events', ['event' => 'review.seeded', 'user_id' => null]);
});

it('rechaza entornos y destinatarios inseguros sin escrituras', function (string $case) {
    match ($case) {
        'producción' => app()->instance('env', 'production'),
        'almacenamiento remoto' => config(['filesystems.disks.private.driver' => 's3']),
        'varios oficiales' => User::factory()->create()->assignRole('oficial'),
        'oficial inactivo' => $this->officer->update(['active' => false]),
        default => throw new InvalidArgumentException($case),
    };
    expect(fn () => (new ReviewSeeder)->run())->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('companies', 0);
    $this->assertDatabaseCount('audit_events', 0);
})->with(['producción', 'almacenamiento remoto', 'varios oficiales', 'oficial inactivo']);

it('revierte los datos y solo retira los archivos que creó si falla el último módulo', function () {
    Storage::disk('private')->put('previo', 'Conservar');
    DB::statement('ALTER TABLE measurements ADD CONSTRAINT fail_review CHECK (value < 0)');
    expect(fn () => (new ReviewSeeder)->run())->toThrow(QueryException::class, 'fail_review');
    $this->assertDatabaseCount('companies', 0);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('audit_events', 0);
    expect(Storage::disk('private')->allFiles())->toBe(['previo'])
        ->and(Storage::disk('private')->get('previo'))->toBe('Conservar');
});

it('la carga de ejemplos respeta la identidad existente sin crear un segundo grupo', function () {
    DB::table('corporate_groups')->insert(['id' => 1, 'name' => 'Consorcio de prueba', 'revision' => 5]);
    $this->seed(ReviewSeeder::class);
    $this->assertDatabaseHas('corporate_groups', ['id' => 1, 'name' => 'Consorcio de prueba', 'revision' => 5]);
    $this->assertDatabaseCount('sgsi_declarations', 0);
    $this->assertDatabaseCount('control_scopes', 2);
});
