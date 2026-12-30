<?php

use App\Support\Services\Inbox;
use App\Workspace\Actions\ManageCommunications;
use App\Workspace\Actions\ReviewReminders;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('tayka:avisos', function () {
    Inbox::retry();
})->purpose('Reencolar avisos pendientes de entrega');
Schedule::command('tayka:avisos')->everyFiveMinutes()->withoutOverlapping(10)->onOneServer();

Schedule::call(fn () => ManageCommunications::remind())
    ->name('tayka:recordatorios')
    ->dailyAt('08:00')
    ->withoutOverlapping(30)
    ->onOneServer();

require __DIR__.'/diligence-console.php';

Artisan::command('tayka:revisiones', function () {
    app(ReviewReminders::class)->run();
})->purpose('Revisiones de compensaciones, servicios y campañas de acceso');
Schedule::command('tayka:revisiones')->dailyAt('08:00')->withoutOverlapping()->onOneServer();
