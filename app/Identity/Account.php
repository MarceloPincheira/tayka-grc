<?php

namespace App\Identity;

use App\Models\User;
use App\Risk\Committee;
use App\Support\Audit;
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
        self::activePerson($personId);
        $user = User::where('person_id', $personId)->lockForUpdate()->first();
        if ($user) {
            abort_if($actor->is($user) || $user->hasRole('arranque') || ($user->hasRole('oficial') && ! $actor->hasRole('oficial')), 403);
            $user->active = false;
            $user->review_due_since = null;
            self::invalidate($user);
            $user->syncRoles([]);
            $user->syncPermissions([]);
            DB::table('privilege_requests')->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'committee', 'verification', 'granted'])
                ->update(['status' => 'revoked', 'updated_at' => now()]);
            DB::table('document_readers')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('audit_readers')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('substitutions')->whereNull('revoked_at')->where('ends_at', '>', now())
                ->where(fn ($q) => $q->where('holder_id', $user->id)->orWhere('delegate_id', $user->id))
                ->update(['revoked_at' => now()]);
            Committee::informOfficers("person.terminated.$personId", "Se registró una baja. Revisa las tareas de {$user->name}.", '/organizacion');
        }
        DB::table('people')->where('id', $personId)->update(['terminated_at' => now()]);
        DB::table('employments')->where('person_id', $personId)->whereNull('ends_at')->update(['ends_at' => now()]);
        self::closeAssignments($personId);
        Audit::record('person.terminated', 'person', $personId, ['reason' => $reason, 'user_id' => $user?->id]);
    }

    public static function transfer(int $personId, int $companyId): void
    {
        self::activePerson($personId);
        $current = DB::table('employments')->where('person_id', $personId)->whereNull('ends_at');
        $oldCompany = $current->value('company_id');
        if ($oldCompany === $companyId) {
            throw ValidationException::withMessages(['company_id' => 'Selecciona una empresa distinta.']);
        }
        $current->update(['ends_at' => now()]);
        DB::table('employments')->insert(['person_id' => $personId, 'company_id' => $companyId, 'starts_at' => now()]);
        if ($oldCompany) {
            self::closeAssignments($personId, $oldCompany);
        }
        self::reviewAfterChange($personId);
        Audit::record('person.transferred', 'person', $personId, ['company_id' => $companyId, 'previous_company_id' => $oldCompany]);
    }

    public static function reviewAfterChange(int $personId): void
    {
        $user = User::where('person_id', $personId)->lockForUpdate()->first();
        if ($user) {
            $user->forceFill(['review_due_since' => now()])->save();
            Committee::informOfficers("person.review.$personId.".now()->timestamp, "Revisa las asignaciones y permisos de {$user->name} por el cambio de organización.", '/accesos');
        }
    }

    private static function closeAssignments(int $personId, ?int $companyId = null): void
    {
        DB::table('assignments')->where('person_id', $personId)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->where('starts_at', '<=', now())->update(['ends_at' => now()]);
        DB::table('assignments')->where('person_id', $personId)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('starts_at', '>', now())->update(['ends_at' => DB::raw('starts_at')]);
    }
}
