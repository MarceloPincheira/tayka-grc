<?php

use App\Compliance\IsoImportCommand;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ProtectTransport;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([IsoImportCommand::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['markdown']);
        $middleware->append(ProtectTransport::class);
        $middleware->web(append: [HandleInertiaRequests::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['markdown', 'source_note']);
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->header('X-Inertia')) {
                return back()->withErrors(['rate' => 'Demasiados intentos. Espera antes de continuar.']);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
