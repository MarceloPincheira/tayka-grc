<?php

namespace App\Identity\Console\Commands;

use App\Identity\Actions\RectifyGroupCustody;
use App\Support\Services\SystemEvents;
use DomainException;
use Illuminate\Console\Command;

final class RectifyGroupCustodyCommand extends Command
{
    protected $signature = 'tayka:rectificar-custodia
        {--empresa-duplicada= : ID de la ficha que duplica al grupo}
        {--custodia= : ID de la empresa que registrará los documentos nuevos}
        {--revision= : Revisión vigente de la configuración corporativa}
        {--aplicar : Archivar la ficha y cambiar la custodia tras verificar las referencias}';

    protected $description = 'Verifica la rectificación de una ficha corporativa duplicada. Por defecto solo simula.';

    public function handle(RectifyGroupCustody $action, SystemEvents $events): int
    {
        if (! app()->runningInConsole() || auth()->check()) {
            return self::FAILURE;
        }

        $events->begin('console');
        try {
            $duplicate = $this->positive('empresa-duplicada');
            $custodian = $this->positive('custodia');
            $revision = $this->positive('revision');
            $apply = (bool) $this->option('aplicar');
            $action->execute($duplicate, $custodian, $revision, $apply);
            $this->info($apply
                ? "Ficha #{$duplicate} archivada. Custodia de nuevos documentos en la empresa #{$custodian}."
                : "Simulación sin cambios. Se archivaría la ficha #{$duplicate} y la custodia pasaría a la empresa #{$custodian}.");

            return self::SUCCESS;
        } catch (DomainException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } finally {
            $events->end();
        }
    }

    private function positive(string $name): int
    {
        $value = filter_var($this->option($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($value === false) {
            throw new DomainException("Indica un entero positivo en --{$name}.");
        }

        return $value;
    }
}
