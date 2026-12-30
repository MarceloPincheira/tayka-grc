<?php

namespace App\Compliance\Console\Commands;

use App\Compliance\Services\DocumentManifest;
use DomainException;
use Illuminate\Console\Command;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class DocumentManifestCommand extends Command
{
    protected $signature = 'documentos:manifiesto
        {--verificar : Compara el inventario con la referencia recibida por la entrada estándar}';

    protected $description = 'Comprueba los originales y emisiones de todas las empresas y genera un manifiesto en JSON por líneas';

    public function handle(DocumentManifest $manifest): int
    {
        try {
            $snapshot = $manifest->snapshot();
            if (! $this->option('verificar')) {
                $this->output->write($snapshot, false, OutputInterface::OUTPUT_RAW);

                return self::SUCCESS;
            }

            $input = $this->input instanceof StreamableInputInterface ? $this->input->getStream() : null;
            $input ??= STDIN;
            if (stream_isatty($input)) {
                throw new DomainException('Redirige el manifiesto de referencia a la entrada estándar.');
            }
            if (stream_get_contents($input, strlen($snapshot) + 1) !== $snapshot) {
                throw new DomainException('Diferencia con el manifiesto de referencia. Revisa el corte antes de continuar.');
            }
            $this->info('Coinciden el manifiesto, los originales y las emisiones.');

            return self::SUCCESS;
        } catch (DomainException $error) {
            $this->error($error->getMessage());
        } catch (Throwable) {
            $this->error('No se pudo verificar el inventario documental.');
        }

        return self::FAILURE;
    }
}
