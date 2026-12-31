<?php

namespace App\Compliance\Console\Commands;

use App\Compliance\Actions\ManageEvidenceText;
use App\Compliance\Queries\EvidenceTextQuery;
use App\Models\User;
use Illuminate\Console\Command;

final class WarmEvidenceText extends Command
{
    protected $signature = 'tayka:preparar-texto-evidencias {actor : ID del oficial activo} {--batch=50 : Versiones por consulta (1 a 200)}';

    protected $description = 'Prepara las lecturas pendientes de evidencias del Anexo A en la cola local';

    public function handle(EvidenceTextQuery $query, ManageEvidenceText $action): int
    {
        $id = filter_var($this->argument('actor'), FILTER_VALIDATE_INT);
        $batch = filter_var($this->option('batch'), FILTER_VALIDATE_INT);
        $actor = $id ? User::role('oficial')->find($id) : null;
        if (! $actor || ! $actor->enabled() || ! $batch || $batch < 1 || $batch > 200) {
            $this->error('Se requiere un oficial activo y un lote de 1 a 200 versiones.');

            return self::FAILURE;
        }
        $total = 0;
        foreach ($query->historicalIds($batch) as $version) {
            if ($action->prepare($actor, $version)) {
                $total++;
            }
        }
        $this->info("Versiones encoladas para lectura local: $total.");

        return self::SUCCESS;
    }
}
