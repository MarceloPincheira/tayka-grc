<?php

use App\Diligence\Services\Backing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('grc:revisar-entregas', function () {
    Backing::review();
})->purpose('Detectar cambios en respaldos de preguntas y entregas a terceros');

Schedule::command('grc:revisar-entregas')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
