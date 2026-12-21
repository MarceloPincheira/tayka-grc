<?php

namespace App\Mcp\OAuth\Http\Controllers;

use App\Mcp\OAuth\Actions\DecideConsent;
use App\Mcp\OAuth\Actions\PrepareConsent;
use App\Mcp\OAuth\Data\AuthorizationData;
use App\Mcp\OAuth\Data\ConsentData;
use App\Mcp\Services\Connector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthorizationController
{
    public function show(Request $request, PrepareConsent $action): Response|JsonResponse
    {
        try {
            $data = AuthorizationData::validateAndCreate($request->query() + [
                'scope' => 'mcp:use',
                'resource' => Connector::resource(),
            ]);
            $prompt = $action->execute($request->user(), $request->session(), $data);
        } catch (ValidationException) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        return Inertia::render('Identity/McpConsent', $prompt);
    }

    public function decide(
        Request $request,
        ServerRequestInterface $psr,
        ResponseInterface $response,
        DecideConsent $action,
    ): RedirectResponse {
        // Consumir el consentimiento incluso si se rechaza la decisión.
        $pending = $request->session()->pull('mcp.consent');
        try {
            $consent = ConsentData::validateAndCreate($request->post());
        } catch (ValidationException) {
            abort(403);
        }
        $destination = $action->execute($request->user(), $pending, $consent, $psr, $response);

        return redirect()->away($destination);
    }
}
