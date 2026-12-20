<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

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

umask(0077);
$directory = storage_path('framework/testing/browser-identities');
File::ensureDirectoryExists($directory, 0700);
File::cleanDirectory($directory);
foreach (range(0, 15) as $slot) {
    $email = "oficial-$slot@tayka.invalid";
    $password = Str::random(32);
    $account = User::factory()->make(['name' => "Oficial de pruebas $slot", 'email' => $email, 'password' => $password]);
    $user = User::where('email', $email)->first() ?? new User;
    $user->forceFill($account->getAttributes())->save();
    $user->syncRoles(['oficial']);
    foreach ($user->recoveryCodes() as $index => $recovery) {
        File::put("$directory/$slot-$index.json", json_encode(compact('email', 'password', 'recovery'), JSON_THROW_ON_ERROR));
    }
}

// El perfil de consulta usa una segunda reserva de códigos y nunca recibe el rol de oficial.
$email = 'lectura@tayka.invalid';
$password = Str::random(32);
$account = User::factory()->make(['name' => 'Revisión por activo', 'email' => $email, 'password' => $password]);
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
