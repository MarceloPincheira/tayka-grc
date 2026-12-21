<?php

use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Support\Services\Inbox;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

function ensureRecovery(bool $result, string $message): void
{
    if (! $result) {
        throw new RuntimeException($message);
    }
}

ensureRecovery(PHP_SAPI === 'cli' && getenv('TAYKA_RECOVERY_TEST') === '1' && getenv('APP_ENV') === 'testing', 'Se requiere el proyecto efímero de recuperación.');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
restore_exception_handler();
$database = DB::connection()->getDatabaseName();
ensureRecovery($app->environment('testing') && DB::connection()->getConfig('host') === 'test-postgres' &&
    in_array($database, ['tayka_test_browser', 'tayka_test_restore'], true) &&
    config('filesystems.disks.private.driver') === 'local' &&
    config('queue.default') === 'redis' && config('cache.default') === 'redis' &&
    config('database.redis.default.host') === 'queue' && config('database.redis.cache.host') === 'cache',
    'Destino de prueba incorrecto.');
$step = $argv[1] ?? 'invalid';
if ($step === 'prepare' && $database === 'tayka_test_browser') {
    $actor = User::factory()->create()->assignRole('oficial');
    $company = DB::table('companies')->insertGetId(['name' => 'Prueba aislada', 'country' => 'CL']);
    $doc = ['company_id' => $company, 'kind' => 'policy', 'title' => 'Política de respaldo'];
    foreach ([1, 2] as $number) {
        $file = UploadedFile::fake()->createWithContent('prueba.txt', 'Versión '.$number);
        VersionVault::store($actor, $file, $doc, ['valid_from' => today(), 'valid_until' => today()->addYear()], fn () => 'draft', $base ?? null);
        $base = DB::table('document_versions')->max('id');
        $doc['id'] = DB::table('documents')->sole()->id;
    }
    DB::transaction(fn () => Inbox::send($actor->id, 'test:recovery', 'Revisar respaldo'));
    ensureRecovery(Queue::size() === 1, 'No se encontró el aviso en Redis.');
    Cache::put('recovery-key', 'presente', 60);
    ensureRecovery(Cache::get('recovery-key') === 'presente', 'Caché inaccesible.');
    // El contenedor cache se crea en una red interna exclusiva de esta ejecución.
    Cache::flush();
    ensureRecovery(! Cache::has('recovery-key') && Queue::size() === 1 && $actor->fresh()->hasRole('oficial'), 'Se perdió un dato persistente al limpiar la caché.');
    echo "Caché vaciada sin perder mensajes ni permisos.\n";
} elseif ($step === 'resume' && $database === 'tayka_test_browser') {
    ensureRecovery(Queue::size() === 1, 'La cola no sobrevivió al reinicio.');
    echo "El aviso sobrevivió al reinicio de la cola.\n";
} elseif ($step === 'restore' && $database === 'tayka_test_restore') {
    ensureRecovery(Queue::size() === 0 && DB::table('inbox_messages')->count() === 0, 'La restauración debe preceder al procesamiento.');
    ensureRecovery(DB::table('notice_outbox')->whereNull('delivered_at')->update(['created_at' => now()->subMinutes(6)]) === 1, 'No se recuperó el pendiente.');
} elseif ($step === 'verify') {
    $actor = User::sole();
    ensureRecovery($actor->hasRole('oficial') && Queue::size() === 0 && DB::table('inbox_messages')->sole()->user_id === $actor->id &&
        DB::table('notice_outbox')->sole()->delivered_at !== null, 'Entrega perdida, pendiente o duplicada.');
    $doc = DB::table('documents')->sole();
    $versions = DB::table('document_versions')->where('document_id', $doc->id)->whereNotNull('confirmed_at')->get();
    ensureRecovery($versions->count() === 2 && VersionVault::reconcile() === [], 'Conciliación fallida.');
    foreach ($versions as $version) {
        ensureRecovery(VersionVault::verifiedBytes($version) === 'Versión '.$version->number, 'El contenido restaurado difiere del original.');
    }
    ensureRecovery(DB::table('audit_events')->where('event', 'version.confirmed')->count() === 2, 'Bitácora inconsistente.');
    echo "Dos versiones verificadas y un aviso en $database.\n";
} else {
    throw new RuntimeException('Etapa o base inválida.');
}
