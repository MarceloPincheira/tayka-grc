<?php

use App\Models\User;
use App\Support\DeliverNotice;
use App\Support\Services\Inbox;
use App\Workspace\Queries\DashboardQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Process\Process;

function requireLoadCondition(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

requireLoadCondition(PHP_SAPI === 'cli' && getenv('TAYKA_LOAD_TEST') === '1' && getenv('APP_ENV') === 'testing', 'Se requiere bin/verify-load.');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
restore_exception_handler();
requireLoadCondition($app->environment('testing') && DB::connection()->getConfig('host') === 'test-postgres'
    && DB::connection()->getDatabaseName() === 'tayka_test_load'
    && DB::selectOne('select current_database() as db')->db === 'tayka_test_load'
    && config('queue.default') === 'redis' && config('cache.default') === 'redis'
    && config('database.redis.default.host') === 'queue' && config('database.redis.cache.host') === 'cache',
    'Destino no autorizado para la prueba de carga.');

$workers = 4;
$iterations = 10;
$size = 1000;
if (($argv[1] ?? null) === 'worker') {
    $actor = User::sole();
    auth()->setUser($actor);
    $times = [];
    $counts = [];
    $queries = 0;
    DB::listen(static function () use (&$queries) {
        $queries++;
    });
    // Sincronizar el inicio después de arrancar Laravel en los cuatro procesos.
    Cache::increment('ready');
    $limit = microtime(true) + 30;
    while ((int) Cache::get('ready') !== $workers) {
        requireLoadCondition(microtime(true) < $limit, 'No se reunieron los procesos a tiempo.');
        usleep(10000);
    }
    DB::transaction(fn () => Inbox::send($actor->id, 'carga', 'Revisión simultánea', '/bandeja'));
    for ($i = 0; $i < $iterations; $i++) {
        $queries = 0;
        $start = hrtime(true);
        $result = (new DashboardQuery)->read($actor, Scope::companies($actor, 'dashboard'), ['critical' => 80]);
        $times[] = (hrtime(true) - $start) / 1e6;
        $counts[] = $queries;
        requireLoadCondition($result['risks']->count() === $size && $result['risks']->every('critical', true)
            && $result['records']['actions']->count() === $size
            && ! $result['risks']->contains('name', 'Restringido'), 'Fallo de alcance o evaluación.');
    }
    // Compiten por la misma entrega. La copia que sigue en Redis se procesa al final.
    (new DeliverNotice(DB::table('notice_outbox')->sole()->id))->handle();
    echo json_encode(['pid' => getmypid(), 'ms' => $times, 'queries' => $counts], JSON_THROW_ON_ERROR);

    exit(0);
}

requireLoadCondition(Artisan::call('migrate', ['--force' => true]) === 0, 'No se pudo preparar la base de carga.');
$actor = User::factory()->create();
$company = DB::table('companies')->insertGetId(['name' => 'Empresa de carga', 'country' => 'CL']);
$other = DB::table('companies')->insertGetId(['name' => 'Otra filial', 'country' => 'PE']);
foreach (['dashboard', 'risks', 'actions'] as $resource) {
    DB::table('privilege_requests')->insert([
        'user_id' => $actor->id, 'requested_by' => $actor->id, 'resource' => $resource,
        'company_id' => $company, 'status' => 'granted', 'action' => 'view',
        'reason' => 'Prueba de lectura por filial', 'starts_at' => now()->subHour(),
    ]);
}
$position = DB::table('positions')->insertGetId(['name' => 'OSI de prueba']);
foreach ([$company, $other] as $id) {
    $asset = DB::table('assets')->insertGetId(['company_id' => $id, 'name' => 'Servicios']);
    $base = ['company_id' => $id, 'owner_position_id' => $position];
    $risk = $base + ['asset_id' => $asset, 'threat' => 'Interrupción', 'vulnerability' => 'Proveedor único'];
    if ($id === $other) {
        DB::table('risks')->insert($risk + ['name' => 'Restringido']);

        continue;
    }
    foreach (array_chunk(range(1, $size), 200) as $block) {
        DB::table('risks')->insert(array_map(fn ($i) => $risk + ['name' => "Riesgo $i"], $block));
        DB::table('actions')->insert(array_map(fn ($i) => $base + ['name' => "Acción $i", 'due_on' => today()], $block));
    }
}
$assessment = ['kind' => 'residual', 'assessed_on' => today(), 'user_id' => $actor->id, 'support' => '[]',
    'scale' => 5, 'score' => 20, 'impact' => 5, 'likelihood' => 4, 'justification' => 'Prueba'];
foreach (DB::table('risks')->where('company_id', $company)->pluck('id')->chunk(200) as $ids) {
    DB::table('risk_assessments')->insert($ids->map(fn ($id) => $assessment + ['risk_id' => $id])->values()->all());
}
$processes = [];
for ($i = 0; $i < $workers; $i++) {
    $process = new Process([PHP_BINARY, __FILE__, 'worker']);
    $process->setTimeout(120)->start();
    $processes[] = $process;
}
$ms = $queries = $pids = [];
foreach ($processes as $process) {
    requireLoadCondition($process->wait() === 0, $process->getErrorOutput());
    $data = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    array_push($ms, ...$data['ms']);
    array_push($queries, ...$data['queries']);
    $pids[] = $data['pid'];
}
requireLoadCondition(count(array_unique($pids)) === $workers && count($ms) === $iterations * $workers
    && DB::table('audit_events')->where('event', 'dashboard.read')->count() === count($ms), 'Faltan lecturas, procesos o trazas.');
requireLoadCondition(Queue::size() === 1 && DB::table('notice_outbox')->count() === 1, 'Se encoló más de un aviso.');
requireLoadCondition(Artisan::call('queue:work', ['connection' => 'redis', '--stop-when-empty' => true, '--tries' => 1]) === 0
    && Queue::size() === 0 && DB::table('failed_jobs')->count() === 0 && DB::table('inbox_messages')->count() === 1
    && DB::table('notice_outbox')->whereNotNull('delivered_at')->count() === 1, 'Entrega no idempotente.');
requireLoadCondition(Artisan::call('tayka:verificar-eventos') === 0, 'Historial incoherente tras la carga concurrente.');
sort($ms);
$percentile = fn (int $p) => $ms[(int) ceil($p / 100 * count($ms)) - 1];
printf("Procesos %s · %d lecturas · %d riesgos y %d acciones visibles · %d–%d consultas · p50 %.1f ms · p95 %.1f ms · máximo %.1f ms · un aviso\n",
    implode(', ', $pids), count($ms), $size, $size, min($queries), max($queries), $percentile(50), $percentile(95), max($ms));
