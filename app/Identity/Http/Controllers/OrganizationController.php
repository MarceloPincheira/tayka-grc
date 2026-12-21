<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\Account;
use App\Identity\Actions\Assignment;
use App\Identity\Actions\EditDirectory;
use App\Identity\Actions\Responsibilities;
use App\Identity\Actions\SaveCatalogEntry;
use App\Identity\Data\AssignmentData;
use App\Identity\Data\CatalogEntryData;
use App\Identity\Data\CompanyCorrectionData;
use App\Identity\Data\CorporateGroupData;
use App\Identity\Data\PersonCorrectionData;
use App\Identity\Data\RaciData;
use App\Identity\Http\Middleware\EnsureAccess;
use App\Identity\Models\CorporateGroup;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Queries\OrganizationQuery;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class OrganizationController
{
    public function __construct(private AccessPolicy $policy) {}

    public function index(Request $request, OrganizationQuery $query): Response
    {
        $actor = $this->administrator($request);
        Audit::record('organization.consulted', 'user', $actor->id);

        return Inertia::render('Identity/Organization', $query->data($actor));
    }

    public function group(Request $request): RedirectResponse
    {
        CorporateGroup::rename($this->administrator($request), CorporateGroupData::validateAndCreate($request->only('name', 'revision')));

        return back()->with('success', 'Nombre del grupo actualizado.');
    }

    public function company(Request $request): RedirectResponse
    {
        $this->administrator($request);
        $fields = $request->validate(['name' => 'required|string|max:255|unique:companies', 'country' => 'required|string|max:255']);

        return $this->save(function () use ($fields) {
            $id = DB::table('companies')->insertGetId($fields + ['created_at' => now(), 'updated_at' => now()]);
            Audit::record('company.created', 'company', $id, $fields);
        }, 'Empresa registrada.');
    }

    public function person(Request $request): RedirectResponse
    {
        $this->administrator($request);
        $fields = $request->validate([
            'name' => 'required|string|max:255',
            'contact' => 'nullable|string|max:255',
            'company_id' => 'nullable|integer|exists:companies,id',
        ]);

        return $this->save(function () use ($fields) {
            $id = DB::table('people')->insertGetId([
                'name' => $fields['name'], 'contact' => $fields['contact'] ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (isset($fields['company_id'])) {
                DB::table('employments')->insert(['person_id' => $id, 'company_id' => $fields['company_id'], 'starts_at' => now()]);
            }
            Audit::record('person.created', 'person', $id, ['company_id' => $fields['company_id'] ?? null]);
        }, 'Ficha creada. Puedes habilitar la cuenta por separado.');
    }

    public function updateCompany(Request $request, int $company, EditDirectory $action): RedirectResponse
    {
        $action->company($this->administrator($request), $company, CompanyCorrectionData::validateAndCreate($request->all()));

        return back()->with('success', 'Empresa actualizada.');
    }

    public function updatePerson(Request $request, int $person, EditDirectory $action): RedirectResponse
    {
        $action->person($this->administrator($request), $person, PersonCorrectionData::validateAndCreate($request->all()));

        return back()->with('success', 'Ficha actualizada.');
    }

    public function account(Request $request, int $person): RedirectResponse
    {
        $this->administrator($request);
        $request->merge(['email' => strtolower(trim((string) $request->string('email')))]);
        $fields = $request->validate([
            'email' => 'required|email|max:255|unique:users',
            'password' => Account::PASSWORD_RULES,
        ]);

        return $this->save(function () use ($fields, $person) {
            $profile = Account::activePerson($person);
            if (User::where('person_id', $person)->exists()) {
                throw ValidationException::withMessages(['email' => 'Esta ficha ya tiene una cuenta.']);
            }
            $user = User::create([
                'email' => $fields['email'], 'password' => Hash::make($fields['password']),
                'person_id' => $person, 'name' => $profile->name,
            ]);
            Audit::record('account.created', 'user', $user->id, ['person_id' => $person]);
        }, 'Cuenta creada sin roles. Al entrar deberá elegir su contraseña personal y configurar el segundo factor.');
    }

    public function transfer(Request $request, int $person): RedirectResponse
    {
        $this->administrator($request);
        $data = $request->validate(['company_id' => 'required|integer|exists:companies,id']);

        return $this->save(fn () => Account::transfer($person, $data['company_id']), 'Traslado registrado. Revisa las asignaciones y los accesos.');
    }

    public function terminate(Request $request, int $person): RedirectResponse
    {
        $actor = $this->administrator($request);
        $reason = $this->reason($request);

        return $this->save(fn () => Account::terminate($person, $actor, $reason), 'Baja registrada en todo el grupo. Se revocaron las sesiones y los permisos.');
    }

    public function reset(Request $request, int $user): RedirectResponse
    {
        $actor = $this->administrator($request);
        $reason = $this->reason($request);

        return $this->save(function () use ($actor, $user, $reason) {
            $target = User::lockForUpdate()->findOrFail($user);
            abort_unless($this->policy->canReset($actor, $target), 403);
            Account::invalidate($target);
            Audit::record('mfa.reset', 'user', $user, ['reason' => $reason]);
        }, 'Sesiones cerradas. En el próximo ingreso deberá cambiar su contraseña y configurar el segundo factor.');
    }

    public function review(Request $request, int $user): RedirectResponse
    {
        $this->officer($request);
        $reason = $this->reason($request);

        return $this->save(function () use ($user, $reason) {
            $target = User::lockForUpdate()->findOrFail($user);
            if (! $target->enabled() || ! $target->review_due_since) {
                throw ValidationException::withMessages(['reason' => 'Esta cuenta no tiene revisiones pendientes.']);
            }
            $target->forceFill(['review_due_since' => null])->save();
            Audit::record('privilege.reviewed', 'user', $user, ['reason' => $reason]);
        }, 'Revisión de asignaciones y accesos registrada.');
    }

    public function finish(Request $request): RedirectResponse
    {
        $actor = $this->administrator($request);
        abort_unless($actor->hasRole('arranque'), 403);
        DB::transaction(function () use ($actor) {
            if (! User::role('oficial')->where('active', true)->whereNull('expires_at')->exists()) {
                throw ValidationException::withMessages(['officer' => 'Antes de finalizar, habilita una cuenta de oficial en Accesos.']);
            }
            $bootstrap = User::lockForUpdate()->findOrFail($actor->id);
            $bootstrap->active = false;
            Account::invalidate($bootstrap);
            DB::table('privilege_requests')->where('requested_by', $actor->id)->where('status', 'pending')
                ->update(['status' => 'revoked', 'updated_at' => now()]);
            Audit::record('bootstrap.disabled', 'user', $bootstrap->id);
        });

        return EnsureAccess::logout($request);
    }

    public function catalog(Request $request, SaveCatalogEntry $action): RedirectResponse
    {
        $this->officer($request);
        $id = $action->execute(CatalogEntryData::validateAndCreate($request->only('type', 'name', 'description')));
        Inertia::flash('created_catalog_entry_id', $id);

        return back()->with('success', 'Catálogo actualizado.');
    }

    public function updateCatalog(Request $request, string $type, int $id, SaveCatalogEntry $action): RedirectResponse
    {
        $this->officer($request);
        $request->validate(['type' => 'missing', 'id' => 'missing']);
        $action->execute(CatalogEntryData::validateAndCreate([
            'type' => $type, 'id' => $id, ...$request->only('name', 'description', 'revision'),
        ]));

        return back()->with('success', 'Cambios guardados en el catálogo.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $this->officer($request);
        Assignment::record(AssignmentData::validateAndCreate($request->all()));

        return back()->with('success', 'Asignación registrada.');
    }

    public function finishAssignment(Request $request, int $assignment): RedirectResponse
    {
        $this->officer($request);
        Assignment::finish($assignment);

        return back()->with('success', 'Asignación cerrada. Revisa los permisos de la cuenta.');
    }

    public function raci(Request $request): RedirectResponse
    {
        $this->officer($request);
        Responsibilities::raci(RaciData::validateAndCreate($request->all()));

        return back()->with('success', 'Responsabilidades registradas en la matriz.');
    }

    private function administrator(Request $request): User
    {
        $actor = $request->user();
        abort_unless($this->policy->administer($actor), 403);

        return $actor;
    }

    private function officer(Request $request): void
    {
        abort_unless($this->administrator($request)->hasRole('oficial'), 403);
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => 'required|string|min:5|max:1000'])['reason'];
    }

    private function save(callable $action, string $message): RedirectResponse
    {
        DB::transaction($action);

        return back()->with('success', $message);
    }
}
