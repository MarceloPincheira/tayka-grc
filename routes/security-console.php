<?php

use App\Support\Actions\SecurityAlerts;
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
