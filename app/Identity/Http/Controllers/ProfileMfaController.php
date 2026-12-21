<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\ChangeAuthenticator;
use App\Identity\Data\ProfileMfaData;
use App\Identity\Policies\ProfilePolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class ProfileMfaController
{
    public function start(Request $request, ChangeAuthenticator $action): JsonResponse
    {
        $actor = $this->actor($request);
        try {
            $data = ProfileMfaData::validateAndCreate($request->only('current_password', 'code', 'recovery_code'));

            return response()->json($action->start($actor, $request->session(), $data));
        } catch (ValidationException $error) {
            Audit::record('mfa.change.failed', 'user', $actor->id, ['step' => 'start']);
            throw $error;
        }
    }

    public function confirm(Request $request, ChangeAuthenticator $action): JsonResponse
    {
        $actor = $this->actor($request);
        try {
            $code = $request->validate(
                ['code' => 'required|string|digits:6'],
                ['code.*' => 'Escribe los seis dígitos del nuevo autenticador.'],
            )['code'];

            return response()->json(['codes' => $action->confirm($actor, $request->session(), $code)]);
        } catch (ValidationException $error) {
            Audit::record('mfa.change.failed', 'user', $actor->id, ['step' => 'confirm']);
            throw $error;
        }
    }

    public function cancel(Request $request, ChangeAuthenticator $action): Response
    {
        $action->cancel($this->actor($request), $request->session());

        return response()->noContent();
    }

    private function actor(Request $request): User
    {
        // Una redirección con los datos del formulario no debe conservar códigos en la sesión.
        abort_unless($request->expectsJson(), 406);
        abort_if($request->isMethod('post') && ! $request->isJson(), 415);

        return ProfilePolicy::actor($request);
    }
}
