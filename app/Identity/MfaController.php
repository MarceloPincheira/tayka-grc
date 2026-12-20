<?php

namespace App\Identity;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

final class MfaController
{
    public function enroll(Request $request, EnableTwoFactorAuthentication $enable): JsonResponse
    {
        return DB::transaction(function () use ($request, $enable) {
            $user = $this->candidate($request);
            $enable($user);
            Audit::record('mfa.enrollment', 'user', $user->id);

            return response()->json([
                'key' => decrypt($user->two_factor_secret),
                'qr' => base64_encode($user->twoFactorQrCodeSvg()),
            ])->header('Cache-Control', 'no-store');
        });
    }

    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm): JsonResponse
    {
        try {
            $code = $request->validate(['code' => 'required|string|digits:6'])['code'];

            return DB::transaction(function () use ($request, $confirm, $code) {
                $user = $this->candidate($request);
                $confirm($user, $code);
                $user->increment('session_version');
                $request->session()->put('identity.version', $user->session_version);
                $request->session()->regenerate();
                Audit::record('mfa.confirmed', 'user', $user->id);

                return response()->json(['codes' => $user->recoveryCodes()])->header('Cache-Control', 'no-store');
            });
        } catch (ValidationException $exception) {
            Audit::record('mfa.failed', 'user', $request->user()->id);
            throw $exception;
        }
    }

    private function candidate(Request $request): User
    {
        $user = User::lockForUpdate()->findOrFail($request->user()->id);
        abort_unless($user->enabled() && ! $user->hasEnabledTwoFactorAuthentication()
            && $request->session()->get('identity.version') === $user->session_version, 403);

        return $user;
    }
}
