<?php

namespace App\Compliance\Console\Commands;

use App\Compliance\Actions\IsoImport;
use DomainException;
use Illuminate\Console\Command;
use JsonException;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Throwable;

final class IsoImportCommand extends Command
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    protected $signature = 'tayka:iso-import
        {--check : Comprueba el lote y los conflictos sin escribir}
        {--apply : Instala las referencias que faltan en una transacción}';

    protected $description = 'Valida e instala el catálogo ISO recibido en JSON por la entrada estándar';

    public function handle(IsoImport $import): int
    {
        $apply = (bool) $this->option('apply');
        if ($apply === (bool) $this->option('check')) {
            $this->error('Elige exactamente una opción entre --check y --apply.');

            return self::INVALID;
        }

        try {
            $stream = $this->input instanceof StreamableInputInterface ? $this->input->getStream() : null;
            $stream ??= STDIN;
            if (stream_isatty($stream)) {
                throw new DomainException('Envía el lote JSON por una tubería o redirige la entrada estándar.');
            }
            $json = stream_get_contents($stream, self::MAX_BYTES + 1);
            if ($json === false || strlen($json) > self::MAX_BYTES) {
                throw new DomainException('No se pudo leer el lote o excede el máximo de 8 MiB.');
            }
            $counts = $import->run($json, $apply);
        } catch (DomainException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } catch (JsonException) {
            $this->error('La entrada estándar debe contener un lote JSON válido en UTF-8.');

            return self::FAILURE;
        } catch (Throwable) {
            // Las excepciones del motor SQL pueden contener parámetros con texto de las fuentes.
            $this->error('No se pudo completar la operación. Revisa la base de datos y las migraciones.');

            return self::FAILURE;
        }

        $this->info('Catálogo validado con 30 requisitos y 93 controles con guía.');
        $this->line(($apply ? 'Altas realizadas' : 'Altas previstas sin escribir')
            ." de {$counts['controls']} controles, {$counts['editions']} ediciones y {$counts['references']} referencias.");

        return self::SUCCESS;
    }
}
