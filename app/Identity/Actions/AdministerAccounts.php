<?php

namespace App\Identity\Actions;

use App\Identity\Data\AccountRegistrationData;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final class AdministerAccounts
{
    public function __construct(private AccessPolicy $policy) {}

    public function register(User $actor, int $person, #[SensitiveParameter] AccountRegistrationData $data): void
    {
        DB::transaction(function () use ($actor, $person, $data) {
            abort_unless($this->policy->administer($actor), 403);
            $profile = Account::activePerson($person);
            if (User::where('person_id', $person)->exists()) {
                throw ValidationException::withMessages(['email' => 'Esta ficha ya tiene una cuenta.']);
            }
            $user = User::create([
                'email' => $data->email,
                'password' => Hash::make($data->password),
                'person_id' => $person,
                'name' => $profile->name,
            ]);
            Audit::record('account.created', 'user', $user->id, ['person_id' => $person]);
        });
    }

    public function reset(User $actor, int $user, string $reason): void
    {
        DB::transaction(function () use ($actor, $user, $reason) {
            $target = User::lockForUpdate()->findOrFail($user);
            abort_unless($this->policy->canReset($actor, $target), 403);
            Account::invalidate($target);
            Audit::record('mfa.reset', 'user', $user, ['reason' => $reason]);
        });
    }

    public function review(User $actor, int $user, string $reason): void
    {
        DB::transaction(function () use ($actor, $user, $reason) {
            abort_unless($actor->hasRole('oficial') && $this->policy->administer($actor), 403);
            $target = User::lockForUpdate()->findOrFail($user);
            abort_if($actor->is($target), 403);
            if (! $target->enabled() || ! $target->review_due_since) {
                throw ValidationException::withMessages(['reason' => 'Esta cuenta no tiene revisiones pendientes.']);
            }
            $target->forceFill(['review_due_since' => null])->save();
            Audit::record('privilege.reviewed', 'user', $user, ['reason' => $reason]);
        });
    }

    public function finishBootstrap(User $actor): void
    {
        abort_unless($actor->hasRole('arranque') && $this->policy->administer($actor), 403);
        DB::transaction(function () use ($actor) {
            $hasOfficer = User::role('oficial')->where('active', true)->whereNull('expires_at')->exists();
            if (! $hasOfficer) {
                throw ValidationException::withMessages([
                    'officer' => 'Antes de finalizar, habilita una cuenta de oficial en Accesos.',
                ]);
            }

            $bootstrap = User::lockForUpdate()->findOrFail($actor->id);
            $bootstrap->active = false;
            Account::invalidate($bootstrap);
            DB::table('privilege_requests')
                ->where('requested_by', $actor->id)
                ->where('status', 'pending')
                ->update(['status' => 'revoked', 'updated_at' => now()]);
            Audit::record('bootstrap.disabled', 'user', $bootstrap->id);
        });
    }
}
