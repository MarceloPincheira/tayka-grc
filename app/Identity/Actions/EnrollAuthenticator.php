<?php

namespace App\Identity\Actions;

use App\Identity\Data\EnrollmentPasswordData;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use SensitiveParameter;

final class EnrollAuthenticator
{
    public function __construct(
        private EnableTwoFactorAuthentication $enable,
        private ConfirmTwoFactorAuthentication $confirm,
    ) {}

    /** @return array{key: string, qr: string} */
    public function start(User $actor, Session $session): array
    {
        return DB::transaction(function () use ($actor, $session) {
            $user = $this->candidate($actor, $session);
            // Un nuevo intento no puede reutilizar un QR visto en otra sesión.
            ($this->enable)($user, true);
            $session->put('identity.enrollment', hash('sha256', $user->two_factor_secret));
            Audit::record('mfa.enrollment', 'user', $user->id);

            return [
                'key' => decrypt($user->two_factor_secret),
                'qr' => base64_encode($user->twoFactorQrCodeSvg()),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @return array{codes: list<string>, next: string}
     */
    public function confirm(
        User $actor,
        Session $session,
        #[SensitiveParameter] string $code,
        #[SensitiveParameter] array $credentials,
    ): array {
        return DB::transaction(function () use ($actor, $session, $code, $credentials) {
            $user = $this->candidate($actor, $session);
            abort_unless((bool) $user->two_factor_secret, 403);
            $fingerprint = hash('sha256', $user->two_factor_secret);
            abort_unless($session->get('identity.enrollment') === $fingerprint, 403);

            $password = $user->hasRole('arranque') ? null : $this->personalPassword($credentials, $user);
            ($this->confirm)($user, $code);
            if ($password !== null) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                Audit::record('account.password_changed', 'user', $user->id);
            }

            $user->increment('session_version');
            $session->forget(['identity.enrollment', 'identity.deadline']);
            $session->put('identity.version', $user->session_version);
            $session->regenerate();
            Audit::record('mfa.confirmed', 'user', $user->id);

            return [
                'codes' => $user->recoveryCodes(),
                'next' => $session->pull('identity.after_enrollment') ?? '/',
            ];
        });
    }

    /** @param array<string, mixed> $credentials */
    private function personalPassword(#[SensitiveParameter] array $credentials, User $user): string
    {
        $password = EnrollmentPasswordData::validateAndCreate($credentials)->password;
        if (Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Elige una contraseña distinta de la que usaste para entrar.',
            ]);
        }

        return $password;
    }

    private function candidate(User $actor, Session $session): User
    {
        $user = User::lockForUpdate()->findOrFail($actor->id);
        abort_unless($user->enabled() && ! $user->hasEnabledTwoFactorAuthentication(), 403);
        abort_unless($session->get('identity.version') === $user->session_version, 403);

        return $user;
    }
}
