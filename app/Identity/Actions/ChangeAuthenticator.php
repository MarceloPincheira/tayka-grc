<?php

namespace App\Identity\Actions;

use App\Identity\Data\ProfileMfaData;
use App\Identity\Policies\ProfilePolicy;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\TwoFactorAuthenticationProvider;
use SensitiveParameter;

final class ChangeAuthenticator
{
    private const PENDING = 'identity.authenticator';

    public function __construct(
        private TwoFactorAuthenticationProvider $provider,
        private GenerateNewRecoveryCodes $generateCodes,
    ) {}

    /** @return array{key: string, qr: string} */
    public function start(User $actor, Session $session, #[SensitiveParameter] ProfileMfaData $data): array
    {
        $version = $session->get('identity.version', 0);
        [$secret, $qr] = DB::transaction(function () use ($actor, $version, $data) {
            $user = ProfilePolicy::lock($actor, $version);
            if (! Hash::check($data->current_password, $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
            }
            $this->verifyCurrentFactor($user, $data);
            $key = $this->provider->generateSecretKey((int) config('fortify-options.two-factor-authentication.secret-length', 32));
            // Fortify construye el QR con una copia en memoria sin guardar el cambio en la cuenta.
            $candidate = clone $user;
            $candidate->two_factor_secret = Fortify::currentEncrypter()->encrypt($key);
            Audit::record('mfa.change_started', 'user', $user->id);

            return [$candidate->two_factor_secret, base64_encode($candidate->twoFactorQrCodeSvg())];
        });

        $session->put(self::PENDING, [
            'user' => $actor->id, 'version' => $version, 'session' => hash('sha256', $session->getId()),
            'expires' => now()->addMinutes(10)->timestamp, 'secret' => $secret,
        ]);

        return ['key' => Fortify::currentEncrypter()->decrypt($secret), 'qr' => $qr];
    }

    private function verifyCurrentFactor(User $user, #[SensitiveParameter] ProfileMfaData $data): void
    {
        if ($data->recovery_code !== null) {
            if (! collect($user->recoveryCodes())->contains(fn ($code) => hash_equals($code, $data->recovery_code))) {
                throw ValidationException::withMessages(['recovery_code' => 'El código de recuperación no es válido.']);
            }
            $user->replaceRecoveryCode($data->recovery_code);

            return;
        }
        if (! $this->provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $data->code)) {
            throw ValidationException::withMessages(['code' => 'El código actual no es válido. Prueba con el siguiente.']);
        }
    }

    /** @return list<string> */
    public function confirm(User $actor, Session $session, #[SensitiveParameter] string $code): array
    {
        [$version, $codes] = DB::transaction(function () use ($actor, $session, $code) {
            $user = ProfilePolicy::lock($actor, $session->get('identity.version', 0));
            $pending = $session->get(self::PENDING);
            if (! $pending || $pending['user'] !== $user->id || $pending['version'] !== $user->session_version
                || $pending['session'] !== hash('sha256', $session->getId()) || now()->timestamp >= $pending['expires']) {
                $session->forget(self::PENDING);
                throw ValidationException::withMessages(['code' => 'La solicitud ya no es válida. Inicia el cambio de nuevo.']);
            }
            if (! $this->provider->verify(Fortify::currentEncrypter()->decrypt($pending['secret']), $code)) {
                throw ValidationException::withMessages(['code' => 'El código del nuevo autenticador no es válido.']);
            }
            $user->forceFill([
                'two_factor_secret' => $pending['secret'], 'two_factor_confirmed_at' => now(),
                'session_version' => $user->session_version + 1, 'remember_token' => null,
            ])->save();
            ($this->generateCodes)($user);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::record('mfa.changed', 'user', $user->id);
            Inbox::send($user->id, "mfa-changed-$user->session_version", 'Se cambió tu autenticador. Si no lo hiciste, contacta con el equipo de seguridad.', '/perfil?tab=seguridad');

            return [$user->session_version, $user->recoveryCodes()];
        });
        $session->forget(self::PENDING);
        $session->regenerate(true);
        $session->put('identity.version', $version);

        return $codes;
    }

    public function cancel(User $actor, Session $session): void
    {
        if ($session->has(self::PENDING)) {
            $session->forget(self::PENDING);
            Audit::record('mfa.change_cancelled', 'user', $actor->id);
        }
    }
}
