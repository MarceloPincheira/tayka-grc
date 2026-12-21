<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\Account;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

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

    public function enroll(Request $request, EnableTwoFactorAuthentication $enable): JsonResponse
    {
        return DB::transaction(function () use ($request, $enable) {
            $user = $this->candidate($request);
            // Un nuevo intento no puede reutilizar un QR visto en otra sesión.
            $enable($user, true);
            $request->session()->put('identity.enrollment', hash('sha256', $user->two_factor_secret));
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
                abort_unless($user->two_factor_secret && $request->session()->get('identity.enrollment') === hash('sha256', $user->two_factor_secret), 403);
                $password = $user->hasRole('arranque') ? null : $this->personalPassword($request, $user);
                $confirm($user, $code);
                if ($password !== null) {
                    $user->forceFill(['password' => Hash::make($password)])->save();
                    Audit::record('account.password_changed', 'user', $user->id);
                }
                $user->increment('session_version');
                $request->session()->forget(['identity.enrollment', 'identity.deadline']);
                $request->session()->put('identity.version', $user->session_version);
                $request->session()->regenerate();
                Audit::record('mfa.confirmed', 'user', $user->id);

                return response()->json([
                    'codes' => $user->recoveryCodes(),
                    'next' => $request->session()->pull('identity.after_enrollment') ?? '/',
                ])->header('Cache-Control', 'no-store');
            });
        } catch (ValidationException $exception) {
            Audit::record('mfa.failed', 'user', $request->user()->id);
            throw $exception;
        }
    }

    private function personalPassword(Request $request, User $user): string
    {
        $password = $request->validate([
            'password' => [...Account::PASSWORD_RULES, 'confirmed'],
        ], [
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.*' => 'Usa al menos 14 caracteres y un máximo de 72 bytes.',
        ])['password'];
        if (Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => 'Elige una contraseña distinta de la que usaste para entrar.']);
        }

        return $password;
    }

    private function candidate(Request $request): User
    {
        $user = User::lockForUpdate()->findOrFail($request->user()->id);
        abort_unless($user->enabled() && ! $user->hasEnabledTwoFactorAuthentication()
            && $request->session()->get('identity.version') === $user->session_version, 403);

        return $user;
    }
}
