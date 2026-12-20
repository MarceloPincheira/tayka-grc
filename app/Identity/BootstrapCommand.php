<?php

namespace App\Identity;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

final class BootstrapCommand extends Command
{
    protected $signature = 'tayka:bootstrap {email} {--recover} {--minutes=30} {--reason=}';

    protected $description = 'Crea la cuenta inicial o la recupera temporalmente dejando constancia';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $recover = (bool) $this->option('recover');
        $reason = $this->option('reason');
        $minutes = $this->option('minutes');
        if (Validator::make(compact('email', 'reason', 'minutes'), [
            'email' => 'required|email|max:255',
            'reason' => ($recover ? 'required' : 'nullable').'|string|min:5|max:500',
            'minutes' => 'required|integer|min:1|max:60',
        ])->fails()) {
            $this->error('Comprueba correo y vigencia (1–60 minutos). La recuperación exige un motivo.');

            return self::FAILURE;
        }

        return DB::transaction(function () use ($email, $recover, $minutes, $reason) {
            Role::where('name', 'arranque')->lockForUpdate()->firstOrFail();
            $user = User::role('arranque')->lockForUpdate()->first();
            if ((! $recover && (User::exists() || $user)) ||
                ($recover && (! $user || $user->email !== $email || $user->enabled()))) {
                $this->error('Solo se permite el arranque inicial o recuperar la cuenta original desactivada.');

                return self::FAILURE;
            }
            $password = $this->secret('Contraseña');
            if (! is_string($password) || strlen($password) < 14 || strlen($password) > 72) {
                $this->error('Usa una contraseña de 14 a 72 bytes.');

                return self::FAILURE;
            }
            $user ??= new User(['name' => 'Administración de arranque', 'email' => $email]);
            if ($recover) {
                Account::invalidate($user);
            }
            $user->forceFill([
                'password' => $password, 'active' => true,
                'expires_at' => $recover ? now()->addMinutes((int) $minutes) : null,
            ])->save();
            $user->syncRoles(['arranque']);
            Audit::record($recover ? 'bootstrap.recovered' : 'bootstrap.created', 'user', $user->id, [
                'reason' => $reason, 'expires_at' => $user->expires_at,
            ]);
            $this->info('Accede con este correo y configura TOTP. Finaliza el arranque desde Organización.');

            return self::SUCCESS;
        });
    }
}
