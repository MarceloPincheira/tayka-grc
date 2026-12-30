<?php

use App\Review\Actions\ReviewAlerts;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('revision:avisar', function () {
    ReviewAlerts::send();
})->purpose('Avisa de revisiones documentales próximas o atrasadas y distribuye lecturas vigentes');
Schedule::command('revision:avisar')->hourly()->withoutOverlapping()->onOneServer();
