<?php

use App\Support\Actions\SecurityAlerts;
use App\Support\Services\VerifySystemEvents;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('tayka:alertas-seguridad', function () {
    if (! SecurityAlerts::run()) {
        $this->error('Quedan alertas de seguridad sin registrar. Revisa la disponibilidad de la bandeja y las cuentas de oficial.');

        return 1;
    }

    return 0;
})->purpose('Revisar la bitácora y avisar al oficial al alcanzar un umbral de seguridad');

Schedule::command('tayka:alertas-seguridad')->everyMinute()->withoutOverlapping(5)->onOneServer();

Artisan::command('tayka:verificar-eventos {--sellar=} {--comprobar=}', function () {
    try {
        $this->info(app(VerifySystemEvents::class)->run(
            $this->option('sellar'), $this->option('comprobar'),
        ));

        return 0;
    } catch (QueryException $e) {
        $this->error('No se pudo verificar la base de datos de eventos.');

        return 1;
    } catch (RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }
})->purpose('Verificar la cobertura y la cadena de eventos y contrastar o generar un comprobante externo');
