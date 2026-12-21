<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Services\Audit;
use Database\Seeders\Review\ComplianceSeeder;
use Database\Seeders\Review\DiligenceSeeder;
use Database\Seeders\Review\ExchangeSeeder;
use Database\Seeders\Review\InventorySeeder;
use Database\Seeders\Review\OrganizationSeeder;
use Database\Seeders\Review\ReviewContext;
use Database\Seeders\Review\RiskSeeder;
use Database\Seeders\Review\WorkspaceSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing') || config('filesystems.disks.private.driver') !== 'local') {
            throw new RuntimeException('La carga de ejemplos requiere un entorno local o de pruebas y almacenamiento privado local.');
        }

        $connection = DB::connection();
        if (! in_array($connection->getConfig('host'), ['postgres', 'test-postgres', '127.0.0.1', 'localhost'], true)
            || (app()->environment('testing') && ! str_starts_with($connection->getDatabaseName(), 'tayka_test'))) {
            throw new RuntimeException('Los ejemplos solo se pueden cargar en la base de datos local o en una base de pruebas aislada.');
        }

        $context = null;
        try {
            DB::transaction(function () use (&$context): void {
                DB::select("SELECT pg_advisory_xact_lock(hashtext('tayka.review.seed'))");
                if (DB::table('audit_events')->where('event', 'review.seeded')->exists()) {
                    $this->command?->info('Los ejemplos ya están cargados. Se conservan los cambios posteriores.');

                    return;
                }

                $officers = User::role('oficial')->where('active', true)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->sharedLock()->limit(2)->pluck('id');
                if ($officers->count() !== 1) {
                    throw new RuntimeException('Se requiere un único oficial activo para vincular la bandeja y la vista previa de Excel.');
                }

                $context = new ReviewContext($officers->sole());
                (new OrganizationSeeder)->run($context);
                (new InventorySeeder)->run($context);
                (new ComplianceSeeder)->run($context);
                (new RiskSeeder)->run($context);
                (new DiligenceSeeder)->run($context);
                (new ExchangeSeeder)->run($context);
                (new WorkspaceSeeder)->run($context);
                Audit::record('review.seeded', 'review', '1', [
                    'label' => '[Ejemplo] Revisión local', 'companies' => $context->companies,
                    'controls' => $context->controls,
                ]);
            });
        } catch (Throwable $error) {
            $context?->discardFiles();
            throw $error;
        }
    }
}
