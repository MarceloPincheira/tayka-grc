<?php

namespace App\Identity\Actions;

use App\Identity\Data\ProfileNameData;
use App\Identity\Data\ProfilePasswordData;
use App\Identity\Data\ProfileThemeData;
use App\Identity\Policies\ProfilePolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final class UpdateProfile
{
    public function name(User $actor, int $sessionVersion, ProfileNameData $data): void
    {
        DB::transaction(function () use ($actor, $sessionVersion, $data) {
            $user = ProfilePolicy::lock($actor, $sessionVersion);
            $before = $user->name;
            if ($before === $data->name) {
                return;
            }
            $user->update(['name' => $data->name]);
            Audit::record('account.name_changed', 'user', $user->id, ['before' => $before, 'after' => $user->name]);
        });
    }

    public function theme(User $actor, int $sessionVersion, ProfileThemeData $data): void
    {
        DB::transaction(function () use ($actor, $sessionVersion, $data) {
            $user = ProfilePolicy::lock($actor, $sessionVersion);
            $before = $user->theme;
            if ($before === $data->theme) {
                return;
            }
            $user->theme = $data->theme;
            $user->save();
            Audit::record('account.theme_changed', 'user', $user->id, ['before' => $before, 'after' => $user->theme]);
        });
    }

    public function password(User $actor, int $sessionVersion, #[SensitiveParameter] ProfilePasswordData $data): int
    {
        $version = DB::transaction(function () use ($actor, $sessionVersion, $data): ?int {
            $user = ProfilePolicy::lock($actor, $sessionVersion);
            if (! Hash::check($data->current_password, $user->password)) {
                Audit::record('account.password_change.failed', 'user', $user->id);

                return null;
            }
            if (Hash::check($data->password, $user->password)) {
                throw ValidationException::withMessages(['password' => 'Elige una contraseña distinta de la actual.']);
            }
            $user->forceFill([
                'password' => Hash::make($data->password),
                'session_version' => $user->session_version + 1,
                'remember_token' => null,
            ])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::record('account.password_changed', 'user', $user->id);

            return $user->session_version;
        });

        // La denegación debe quedar en la bitácora aunque se devuelva un error de validación.
        if ($version === null) {
            throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
        }

        return $version;
    }
}
