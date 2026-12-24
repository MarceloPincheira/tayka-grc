<?php

use App\Compliance\Services\IsoCatalog;
use App\Mcp\Services\Connector;
use App\Models\User;
use Database\Seeders\ReviewSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;
use Tests\Support\IsoExamples;

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing' || getenv('DB_DATABASE') !== 'tayka_test_browser' || getenv('DB_HOST') !== 'test-postgres') {
    throw new RuntimeException('Las cuentas de navegador solo se generan dentro de test-web.');
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
restore_exception_handler();
if (! $app->environment('testing') || DB::connection()->getConfig('host') !== 'test-postgres' || DB::connection()->getDatabaseName() !== 'tayka_test_browser') {
    throw new RuntimeException('La base para las pruebas de navegador no está aislada.');
}

// Una ejecución interrumpida puede dejar el logo de prueba activo para toda la biblioteca.
DB::table('group_logos')->whereNotNull('image')->update([
    'image' => null, 'pixel_width' => null, 'pixel_height' => null,
    'width' => 160, 'alignment' => 'left', 'revision' => 0,
]);

umask(0077);
$directory = storage_path('framework/testing/browser-identities');
File::ensureDirectoryExists($directory, 0700);
File::cleanDirectory($directory);
// 38 cuentas generales con ocho accesos de un solo uso cubren escritorio y móvil juntos.
$slots = range(0, 39);
// El revisor independiente (14) y el titular (15) no participan en los accesos generales.
$officers = array_values(array_diff($slots, [14, 15]));
File::put("$directory/officers.json", json_encode($officers, JSON_THROW_ON_ERROR));
foreach ($slots as $slot) {
    $email = "oficial-$slot@tayka.invalid";
    $password = Str::random(32);
    $account = User::factory()->make(['name' => "Oficial de pruebas $slot", 'email' => $email, 'password' => $password]);
    $user = User::where('email', $email)->first() ?? new User;
    $user->forceFill($account->getAttributes())->save();
    $user->syncRoles(['oficial']);
    // Los ejemplos se vinculan al primer oficial antes de crear las demás cuentas.
    if ($slot === 0 && getenv('WORKSPACE_UX') === '1') {
        (new ReviewSeeder)->run();
    }
    foreach ($user->recoveryCodes() as $index => $recovery) {
        File::put("$directory/$slot-$index.json", json_encode(compact('email', 'password', 'recovery'), JSON_THROW_ON_ERROR));
    }
}

$client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('ChatGPT', ['https://chatgpt.com/connector/oauth/example']);
File::put("$directory/mcp.json", json_encode([
    'client_id' => $client->id, 'client_secret' => $client->plainSecret,
    'redirect_uri' => $client->redirect_uris[0], 'resource' => Connector::resource(),
], JSON_THROW_ON_ERROR));

// Cuentas exclusivas para cambiar credenciales sin invalidar las sesiones de otras pruebas.
foreach (['desktop', 'mobile'] as $device) {
    $email = 'mcp-'.$device.'-'.Str::lower(Str::random(8)).'@tayka.invalid';
    $password = Str::random(32);
    $account = User::factory()->create(['name' => 'Consultas de prueba', 'email' => $email, 'password' => $password]);
    $secret = decrypt($account->two_factor_secret);
    File::put("$directory/mcp-$device.json", json_encode(compact('email', 'password', 'secret'), JSON_THROW_ON_ERROR));

    // Una cuenta nueva por dispositivo para probar la preferencia inicial y los accesos posteriores.
    $email = 'apariencia-'.$device.'-'.Str::lower(Str::random(8)).'@tayka.invalid';
    $password = Str::random(32);
    $account = User::factory()->create(['name' => 'Apariencia de prueba', 'email' => $email, 'password' => $password]);
    $recovery = $account->recoveryCodes();
    File::put("$directory/appearance-$device.json", json_encode(compact('email', 'password', 'recovery'), JSON_THROW_ON_ERROR));

    $email = "perfil-$device@tayka.invalid";
    $password = Str::random(32);
    $account = User::factory()->make(['name' => 'Cuenta personal', 'email' => $email, 'password' => $password]);
    $user = User::where('email', $email)->first() ?? new User;
    $user->forceFill($account->getAttributes())->save();
    $user->syncRoles([]);
    $recovery = $user->recoveryCodes();
    File::put("$directory/profile-$device.json", json_encode(compact('email', 'password', 'recovery'), JSON_THROW_ON_ERROR));
    DB::table('profile_photos')->where('user_id', $user->id)->delete();
    DB::table('inbox_messages')->where('user_id', $user->id)->delete();
    foreach (range(1, 4) as $i) {
        DB::table('inbox_messages')->insert([
            'user_id' => $user->id, 'key' => "personal-$i", 'message' => "Aviso personal $i",
            'read_at' => $i === 3 ? now() : null, 'created_at' => now()->subMinutes(5 - $i),
            'url' => $i === 4 ? '/perfil' : null,
        ]);
    }
}

// Al cambiar el autenticador se descartan todos los códigos de esta cuenta.
$email = 'autenticador@tayka.invalid';
$password = Str::random(32);
$account = User::factory()->make(['name' => 'Cambio de autenticador', 'email' => $email, 'password' => $password]);
$user = User::where('email', $email)->first() ?? new User;
$user->forceFill($account->getAttributes())->save();
$user->syncRoles([]);
$recovery = $user->recoveryCodes();
File::put("$directory/authenticator.json", json_encode(compact('email', 'password', 'recovery'), JSON_THROW_ON_ERROR));

// El perfil de consulta usa una segunda reserva de códigos y nunca recibe el rol de oficial.
$email = 'lectura@tayka.invalid';
$password = Str::random(32);
$account = User::factory()->make(['name' => 'Revisión por activo', 'email' => $email, 'password' => $password, 'theme' => 'system']);
$reader = User::where('email', $email)->first() ?? new User;
$reader->forceFill($account->getAttributes())->save();
$reader->syncRoles([]);
foreach (['Norte' => 'CL', 'Sur' => 'PE'] as $region => $country) {
    $company = ['name' => "Lectura $region", 'country' => $country];
    DB::table('companies')->insertOrIgnore($company);
    $id = DB::table('companies')->where($company)->sole()->id;
    $asset = ['company_id' => $id, 'name' => "Archivo regional $region"];
    DB::table('assets')->insertOrIgnore($asset);
    if ($region === 'Norte') {
        DB::table('assets')->insertOrIgnore(['company_id' => $id, 'name' => 'Archivo regional interno']);
        DB::table('privilege_requests')->updateOrInsert(['user_id' => $reader->id, 'resource' => 'inventory'], [
            'action' => 'view', 'company_id' => $id, 'resource_id' => DB::table('assets')->where($asset)->sole()->id,
            'inventory_type' => 'assets', 'status' => 'granted', 'starts_at' => now()->subMinute(),
            'requested_by' => User::role('oficial')->firstOrFail()->id, 'reason' => 'Revisión aislada por activo',
        ]);
    }
}
foreach ($reader->recoveryCodes() as $index => $recovery) {
    File::put("$directory/reader-$index.json", json_encode(compact('email', 'password', 'recovery'), JSON_THROW_ON_ERROR));
}

// El oficial prepara el asunto y el acta. Otra cuenta vota, revisa y firma.
$email = 'votante@tayka.invalid';
$password = Str::random(32);
$account = User::factory()->make(['name' => 'Votante de pruebas', 'email' => $email, 'password' => $password]);
$member = User::where('email', $email)->first() ?? new User;
$member->forceFill($account->getAttributes())->save();
$member->syncRoles(['comite']);
foreach ($member->recoveryCodes() as $index => $recovery) {
    File::put("$directory/member-$index.json", json_encode(compact('email', 'password', 'recovery'), JSON_THROW_ON_ERROR));
}

DB::table('areas')->insertOrIgnore(['name' => 'Área de pruebas']);
DB::table('functions')->insertOrIgnore(['name' => 'Función de pruebas']);
$holder = User::where('email', 'oficial-15@tayka.invalid')->firstOrFail();
if (! $holder->person_id) {
    $holder->forceFill(['person_id' => DB::table('people')->insertGetId(['name' => 'Titular de pruebas'])])->save();
}

foreach (['OSI', 'CFO', 'CTO'] as $position) {
    DB::table('positions')->insertOrIgnore(['name' => $position]);
}

// Referencias sintéticas para probar la paginación sin distribuir las fuentes locales.
foreach (IsoExamples::codes() as $code) {
    $annex = str_starts_with($code, 'A.');
    $chapter = explode('.', $code)[$annex ? 1 : 0];
    $page = $annex ? 19 : 8;
    [$name, $section, $statement] = match ($code) {
        '4.1' => ['Contexto de prueba', '4 · Contexto de prueba', 'Determinar el contexto del ejercicio.'],
        'A.5.1' => ['Política de prueba', '5 · Organización de prueba', 'Registrar una política de ejemplo.'],
        default => ["Ejercicio $code", $annex
            ? ($chapter === '5' ? '5 · Organización de prueba' : "$chapter · Familia de prueba")
            : ($chapter === '4' ? '4 · Contexto de prueba' : "$chapter · Capítulo de prueba"), 'Referencia ficticia.'],
    };
    $purpose = $annex ? 'Aclarar responsabilidades.' : null;
    DB::table('controls')->updateOrInsert(['code' => $code], ['name' => $name]);
    $edition = [
        'control_id' => DB::table('controls')->where('code', $code)->sole()->id,
        'framework' => $annex ? 'annex' : 'requirement', 'edition' => IsoCatalog::EDITION,
    ];
    DB::table('control_editions')->updateOrInsert($edition, ['guidance' => $purpose]);
    DB::table('iso_references')->updateOrInsert(['edition_id' => DB::table('control_editions')->where($edition)->sole()->id], [
        'section' => $section, 'statement' => $statement, 'page' => $page, 'end_page' => $page,
        'guide_title' => $annex ? 'Guía de ejemplo' : null, 'purpose' => $purpose,
        'guidance' => $annex ? "Pasos de prueba\n\na) Definir responsables.\nb) Revisar los acuerdos." : null,
        'additional' => $annex ? 'Nota de prueba.' : null, 'guide_page' => $annex ? 21 : null, 'guide_end_page' => $annex ? 24 : null,
        'sha27001' => str_repeat('a', 64), 'sha27002' => str_repeat('b', 64),
    ]);
}
