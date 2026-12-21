<?php

namespace App\Identity\Console\Commands;

use App\Identity\Actions\Account;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

final class CreateOfficerCommand extends Command
{
    protected $signature = 'tayka:crear-oficial {email}';

    protected $description = 'Crea una cuenta oficial con inscripción obligatoria de segundo factor';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255|unique:users,email'])->fails()) {
            $this->error('El correo no es válido o ya está registrado.');

            return self::FAILURE;
        }
        $password = $this->secret('Contraseña');
        if (Validator::make(['password' => $password], ['password' => Account::PASSWORD_RULES])->fails() || strlen((string) $password) > 72) {
            $this->error('Usa una contraseña de 14 a 72 bytes.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($email, $password) {
            Role::where('name', 'oficial')->lockForUpdate()->firstOrFail();
            $user = User::create(['name' => 'Oficial de seguridad', 'email' => $email, 'password' => $password, 'active' => true]);
            $user->assignRole('oficial');
            Audit::record('officer.created', 'user', $user->id);
        });
        $this->info('Cuenta creada. Inicia sesión y configura el segundo factor.');

        return self::SUCCESS;
    }
}
