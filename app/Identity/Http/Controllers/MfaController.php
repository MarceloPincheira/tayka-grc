<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\EnrollAuthenticator;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class MfaController
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasEnabledTwoFactorAuthentication()) {
            return redirect('/');
        }

        return Inertia::render('Identity/Mfa', ['changePassword' => ! $user->hasRole('arranque')]);
    }

    public function enroll(Request $request, EnrollAuthenticator $action): JsonResponse
    {
        $setup = $action->start($request->user(), $request->session());

        return response()->json($setup)->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request, EnrollAuthenticator $action): JsonResponse
    {
        $actor = $request->user();
        try {
            $code = $request->validate(['code' => 'required|string|digits:6'])['code'];
            $confirmation = $action->confirm(
                $actor,
                $request->session(),
                $code,
                $request->only('password', 'password_confirmation'),
            );

            return response()->json($confirmation)->header('Cache-Control', 'no-store');
        } catch (ValidationException $exception) {
            Audit::record('mfa.failed', 'user', $actor->id);
            throw $exception;
        }
    }
}
