<?php

use App\Compliance\ProcessEvidence;
use App\Compliance\VersionVault;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('cumplimiento:procesar', function () {
    ProcessEvidence::run();
})->purpose('Genera las solicitudes periódicas y notifica atrasos y vencimientos');

Artisan::command('cumplimiento:conciliar', function () {
    $issues = VersionVault::reconcile();
    foreach ($issues as $issue) {
        $this->error($issue);
    }

    return $issues ? 1 : 0;
})->purpose('Verifica versiones privadas e identifica objetos huérfanos');

Schedule::command('cumplimiento:procesar')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('cumplimiento:conciliar')->daily()->withoutOverlapping()->onOneServer();
