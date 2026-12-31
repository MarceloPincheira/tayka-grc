<?php

namespace App\Identity\Console\Commands;

use App\Identity\Actions\Account;
use App\Identity\Policies\PrivilegePolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

final class BootstrapCommand extends Command
{
    protected $signature = 'tayka:bootstrap {email}
        {--recover : Recupera temporalmente la cuenta original desactivada o vencida}
        {--restart-setup : Junto con --recover, sustituye las credenciales de una instalación inconclusa}
        {--minutes=30 : Vigencia de la recuperación, entre 1 y 60 minutos}
        {--reason= : Motivo de la recuperación, entre 5 y 500 caracteres}';

    protected $description = 'Crea la cuenta inicial o la recupera temporalmente dejando constancia';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $recover = (bool) $this->option('recover');
        $restart = (bool) $this->option('restart-setup');
        $reason = trim((string) $this->option('reason')) ?: null;
        $minutes = $this->option('minutes');
        if ($restart && ! $recover) {
            return $this->deny('Para reiniciar una instalación inconclusa usa --recover --restart-setup.', $restart);
        }
        if (Validator::make(compact('email', 'reason', 'minutes'), [
            'email' => 'required|email|max:255',
            'reason' => ($recover ? 'required' : 'nullable').'|string|min:5|max:500',
            'minutes' => 'required|integer|min:1|max:60',
        ])->fails()) {
            return $this->deny('Comprueba correo y vigencia (1–60 minutos). La recuperación exige un motivo de 5 a 500 caracteres.', $restart);
        }

        return DB::transaction(function () use ($email, $recover, $restart, $minutes, $reason) {
            PrivilegePolicy::lockAuthority();
            if (PrivilegePolicy::hasOfficer()) {
                return $this->deny('Ya existe un OSI habilitado.', $restart);
            }
            Role::where('name', 'arranque')->lockForUpdate()->firstOrFail();
            $user = User::role('arranque')->lockForUpdate()->first();
            if ((! $recover && User::exists()) || ($recover && ! $this->canRecover($user, $email, $restart))) {
                return $this->deny('Comprueba el correo original y el estado del arranque. No se puede renovar una recuperación vigente.', $restart);
            }
            $password = $this->secret('Contraseña');
            if (! is_string($password) || trim($password) === '' || str_contains($password, "\0") || strlen($password) < 14 || strlen($password) > 72) {
                return $this->deny('Usa una contraseña de 14 a 72 bytes.', $restart, $user);
            }
            $user ??= new User(['name' => 'Administración de arranque', 'email' => $email]);
            if ($recover) {
                if (Hash::check($password, $user->password)) {
                    return $this->deny('Elige una contraseña distinta de la anterior.', $restart, $user);
                }
                Account::invalidate($user);
            }
            $user->forceFill([
                'password' => Hash::make($password), 'active' => true,
                'expires_at' => $recover ? now()->addMinutes((int) $minutes) : null,
            ])->save();
            $user->syncRoles(['arranque']);
            Audit::record($recover ? 'bootstrap.recovered' : 'bootstrap.created', 'user', $user->id, [
                'reason' => $reason, 'expires_at' => $user->expires_at, 'restart_setup' => $restart,
            ]);
            if ($recover) {
                $this->info("Recuperación válida durante $minutes minutos. Las sesiones y los factores anteriores se han invalidado.");
            }
            $this->info('Accede con este correo y configura TOTP. Finaliza el arranque desde Organización.');

            return self::SUCCESS;
        });
    }

    private function canRecover(?User $user, string $email, bool $restart): bool
    {
        if (! $user || $user->person_id !== null || $user->email !== $email || $user->expires_at?->isFuture()) {
            return false;
        }
        if (! $restart) {
            return ! $user->enabled();
        }
        if (! $user->active || $user->expires_at !== null) {
            return false;
        }

        $events = DB::table('audit_events')->where('object_type', 'user')->where('object_id', (string) $user->id);

        return (clone $events)->where('event', 'bootstrap.created')->exists()
            && ! $events->where('event', 'bootstrap.disabled')->exists();
    }

    private function deny(string $message, bool $restart, ?User $user = null): int
    {
        Audit::record('bootstrap.denied', 'user', $user->id ?? 'unknown', [
            'restart_setup' => $restart, 'recover' => (bool) $this->option('recover'), 'cause' => $message,
        ]);
        $this->error($message);

        return self::FAILURE;
    }
}
