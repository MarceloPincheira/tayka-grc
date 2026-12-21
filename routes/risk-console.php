<?php

use App\Risk\Actions\ReviewDeadlines;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('grc:revisar-riesgos', function () {
    app(ReviewDeadlines::class)->run();
})->purpose('Resolver votos y revisar suplencias, excepciones y aceptaciones');

Schedule::command('grc:revisar-riesgos')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
