<?php

use App\Compliance\Console\Commands\DocumentManifestCommand;
use App\Compliance\Console\Commands\IsoImportCommand;
use App\Compliance\Console\Commands\WarmDocumentSearch;
use App\Compliance\Console\Commands\WarmEvidenceText;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ProtectTransport;
use App\Identity\Console\Commands\CreateOfficerCommand;
use App\Identity\Console\Commands\RectifyGroupCustodyCommand;
use App\Support\Http\Middleware\RequestEvents;
use App\Support\Http\Middleware\SessionActor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require base_path('routes/oauth.php');
            require base_path('routes/mcp.php');
        },
    )
    ->withCommands([IsoImportCommand::class, CreateOfficerCommand::class, RectifyGroupCustodyCommand::class, DocumentManifestCommand::class, WarmDocumentSearch::class, WarmEvidenceText::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['markdown', fn (Request $request) => $request->is('oauth/*', 'revision-documental/*', 'evidencias/plantillas', 'evidencias/plantillas/vista')]);
        $middleware->prepend(RequestEvents::class);
        $middleware->append(ProtectTransport::class);
        $middleware->appendToPriorityList(StartSession::class, SessionActor::class);
        $middleware->web(append: [SessionActor::class, HandleInertiaRequests::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['markdown', 'source_note', 'editor_json', 'page_sections', 'body', 'layout']);
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->header('X-Inertia')) {
                return back()->withErrors(['rate' => 'Demasiados intentos. Espera antes de continuar.']);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mcp', 'oauth/token') || $request->expectsJson(),
        );
    })->create();
