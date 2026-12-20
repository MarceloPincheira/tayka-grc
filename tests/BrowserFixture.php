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
