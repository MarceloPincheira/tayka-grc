<?php

namespace App\Identity\Actions;

use App\Identity\Policies\AccessPolicy;
use App\Identity\Policies\PrivilegePolicy;
use App\Models\User;
use App\Risk\Actions\Committee;
use App\Risk\Policies\AuditReaderPolicy;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Account
{
    public const PASSWORD_RULES = ['required', 'string', 'min:14', 'regex:/^[^\x00]{14,72}\z/'];

    public static function activePerson(int $personId): object
    {
        $person = DB::table('people')->lockForUpdate()->find($personId);
        if (! is_object($person) || $person->terminated_at) {
            throw ValidationException::withMessages(['person_id' => 'Selecciona una persona activa.']);
        }

        return $person;
    }

    public static function invalidate(User $user): void
    {
        $user->forceFill([
            'session_version' => $user->session_version + 1,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'remember_token' => null,
        ])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    public static function terminate(int $personId, User $actor, string $reason): void
    {
        DB::transaction(function () use ($personId, $actor, $reason) {
            PrivilegePolicy::lockAuthority();
            abort_unless(app(AccessPolicy::class)->administer($actor->refresh()), 403);
            self::activePerson($personId);
            $user = User::where('person_id', $personId)->lockForUpdate()->first();
            if ($user) {
                self::disableAccount($actor, $user, $personId);
            }
            DB::table('people')->where('id', $personId)->update(['terminated_at' => now()]);
            DB::table('employments')->where('person_id', $personId)->whereNull('ends_at')->update(['ends_at' => now()]);
            self::closeAssignments($personId);
            Audit::record('person.terminated', 'person', $personId, ['reason' => $reason, 'user_id' => $user?->id]);
        });
    }

    private static function disableAccount(User $actor, User $user, int $personId): void
    {
        abort_if($actor->is($user) || $user->hasRole('arranque'), 403);
        abort_if($user->hasRole('oficial') && ! $actor->hasRole('oficial'), 403);

        $officer = $user->hasRole('oficial');
        $user->active = false;
        $user->review_due_since = null;
        self::invalidate($user);
        $user->syncRoles([]);
        $user->syncPermissions([]);
        AuditReaderPolicy::forget($user->id);
        if ($officer && ! PrivilegePolicy::hasOfficer()) {
            Audit::record('officer.recovery_required', 'user', $user->id);
        }
        DB::table('privilege_requests')->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'committee', 'verification', 'granted', 'review'])
            ->update(['status' => 'revoked', 'updated_at' => now()]);
        foreach (['document_readers', 'audit_readers'] as $table) {
            DB::table($table)->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }
        DB::table('substitutions')->whereNull('revoked_at')->where('ends_at', '>', now())
            ->where(fn ($query) => $query->where('holder_id', $user->id)->orWhere('delegate_id', $user->id))
            ->update(['revoked_at' => now()]);
        Committee::informOfficers(
            "person.terminated.$personId",
            "Se registró una baja. Revisa las tareas de {$user->name}.",
            "/organizacion?tab=personas&persona=$personId",
        );
    }

    public static function transfer(int $personId, int $companyId): void
    {
        DB::transaction(function () use ($personId, $companyId) {
            self::activePerson($personId);
            $current = DB::table('employments')->where('person_id', $personId)->whereNull('ends_at');
            $oldCompany = $current->value('company_id');
            if ($oldCompany === $companyId) {
                throw ValidationException::withMessages(['company_id' => 'Selecciona una empresa distinta.']);
            }
            $current->update(['ends_at' => now()]);
            DB::table('employments')->insert([
                'person_id' => $personId,
                'company_id' => $companyId,
                'starts_at' => now(),
            ]);
            // Cambiar la sociedad contratante no pone término a un cargo del grupo.
            self::reviewAfterChange($personId);
            Audit::record('person.transferred', 'person', $personId, [
                'company_id' => $companyId,
                'previous_company_id' => $oldCompany,
            ]);
        });
    }

    public static function reviewAfterChange(int $personId): void
    {
        $user = User::where('person_id', $personId)->lockForUpdate()->first();
        if ($user) {
            $user->forceFill(['review_due_since' => now()])->save();
            Committee::informOfficers(
                "person.review.$personId.".now()->timestamp,
                "Revisa las asignaciones y permisos de {$user->name} por el cambio de organización.",
                "/accesos?cuenta=$user->id",
            );
        }
    }

    private static function closeAssignments(int $personId): void
    {
        DB::table('assignments')->where('person_id', $personId)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where('starts_at', '<=', now())
            ->update(['ends_at' => now()]);
        DB::table('assignments')->where('person_id', $personId)
            ->where('starts_at', '>', now())->update(['ends_at' => DB::raw('starts_at')]);
    }
}
