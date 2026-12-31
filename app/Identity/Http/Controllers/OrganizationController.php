<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\Account;
use App\Identity\Actions\AdministerAccounts;
use App\Identity\Actions\Assignment;
use App\Identity\Actions\EditDirectory;
use App\Identity\Actions\Responsibilities;
use App\Identity\Actions\SaveCatalogEntry;
use App\Identity\Data\AccountRegistrationData;
use App\Identity\Data\AssignmentData;
use App\Identity\Data\CatalogEntryData;
use App\Identity\Data\CompanyCorrectionData;
use App\Identity\Data\CompanyRegistrationData;
use App\Identity\Data\CorporateGroupData;
use App\Identity\Data\PersonCorrectionData;
use App\Identity\Data\PersonRegistrationData;
use App\Identity\Data\RaciData;
use App\Identity\Http\Middleware\EnsureAccess;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Queries\OrganizationQuery;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Actions\InventoryRegistration;
use App\Workspace\Data\InventoryRaciData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function group(Request $request, EditDirectory $action): RedirectResponse
    {
        $actor = $this->administrator($request);
        $action->renameGroup($actor, CorporateGroupData::validateAndCreate(
            $request->only('enabled', 'name', 'revision', 'shared_sgsi', 'registration_company_id')
        ));

        return back()->with('success', 'Configuración del grupo actualizada.');
    }

    public function company(Request $request, EditDirectory $action): RedirectResponse
    {
        $actor = $this->administrator($request);
        $action->registerCompany($actor, CompanyRegistrationData::validateAndCreate($request->all()));

        return back()->with('success', 'Empresa registrada.');
    }

    public function person(Request $request, EditDirectory $action): RedirectResponse
    {
        $actor = $this->administrator($request);
        $action->registerPerson($actor, PersonRegistrationData::validateAndCreate($request->all()));

        return back()->with('success', 'Ficha creada. Puedes habilitar la cuenta por separado.');
    }

    public function updateCompany(Request $request, int $company, EditDirectory $action): RedirectResponse
    {
        $actor = $this->administrator($request);
        $action->company($actor, $company, CompanyCorrectionData::validateAndCreate($request->all()));

        return back()->with('success', 'Empresa actualizada.');
    }

    public function updatePerson(Request $request, int $person, EditDirectory $action): RedirectResponse
    {
        $actor = $this->administrator($request);
        $action->person($actor, $person, PersonCorrectionData::validateAndCreate($request->all()));

        return back()->with('success', 'Ficha actualizada.');
    }

    public function account(Request $request, int $person, AdministerAccounts $action): RedirectResponse
    {
        $actor = $this->administrator($request);
        $request->validate(['role' => 'missing', 'roles' => 'missing', 'permissions' => 'missing', 'permission_code' => 'missing', 'profile_version_id' => 'missing']);
        $data = AccountRegistrationData::validateAndCreate([
            'email' => strtolower(trim((string) $request->string('email'))),
            'password' => $request->input('password'),
        ]);
        $action->register($actor, $person, $data);

        return back()->with(
            'success',
            'Cuenta creada sin roles. Al entrar deberá elegir su contraseña personal y configurar el segundo factor.',
        );
    }

    public function transfer(Request $request, int $person): RedirectResponse
    {
        $this->administrator($request);
        $data = $request->validate(['company_id' => 'required|integer|exists:companies,id']);
        Account::transfer($person, $data['company_id']);

        return back()->with('success', 'Traslado registrado. Revisa las asignaciones y los accesos.');
    }

    public function terminate(Request $request, int $person): RedirectResponse
    {
        $actor = $this->administrator($request);
        Account::terminate($person, $actor, $this->reason($request));

        return back()->with('success', 'Baja registrada en todas las empresas. Se revocaron las sesiones y los permisos.');
    }

    public function reset(Request $request, int $user, AdministerAccounts $action): RedirectResponse
    {
        $actor = $this->administrator($request);
        $action->reset($actor, $user, $this->reason($request));

        return back()->with(
            'success',
            'Sesiones cerradas. En el próximo ingreso deberá cambiar su contraseña y configurar el segundo factor.',
        );
    }

    public function review(Request $request, int $user, AdministerAccounts $action): RedirectResponse
    {
        $actor = $this->officer($request);
        $action->review($actor, $user, $this->reason($request));

        return back()->with('success', 'Revisión de asignaciones y accesos registrada.');
    }

    public function finish(Request $request, AdministerAccounts $action): RedirectResponse
    {
        $action->finishBootstrap($this->administrator($request));

        return EnsureAccess::logout($request);
    }

    public function catalog(Request $request, SaveCatalogEntry $action): RedirectResponse
    {
        $actor = $this->officer($request);
        $data = CatalogEntryData::validateAndCreate($request->only('type', 'name', 'description', 'duties', 'function_ids'));
        $id = $action->execute($data, $actor);
        Inertia::flash('created_catalog_entry_id', $id);

        return back()->with('success', 'Catálogo actualizado.');
    }

    public function updateCatalog(Request $request, string $type, int $id, SaveCatalogEntry $action): RedirectResponse
    {
        $actor = $this->officer($request);
        $request->validate(['type' => 'missing', 'id' => 'missing']);
        $action->execute(CatalogEntryData::validateAndCreate([
            'type' => $type, 'id' => $id, ...$request->only('name', 'description', 'revision', 'duties', 'function_ids'),
        ]), $actor);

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

    public function editInventoryRaci(Request $request, string $type, int $id, InventoryRegistration $inventory): RedirectResponse
    {
        $actor = $this->officer($request);
        $data = InventoryRaciData::validateAndCreate(['type' => $type] + $request->only(
            'owner_position_id', 'custodian_position_id', 'previous_owner_position_id', 'previous_custodian_position_id',
            'consulted_position_id', 'informed_position_id', 'previous_consulted_position_id', 'previous_informed_position_id',
            'inform_all_others', 'previous_inform_all_others',
            'consulted_position_ids', 'informed_position_ids', 'excluded_position_ids',
            'previous_consulted_position_ids', 'previous_informed_position_ids', 'previous_excluded_position_ids',
        ));
        $inventory->editRaci($actor, $id, $data);

        return back()->with('success', 'Responsables actualizados en el inventario.');
    }

    private function administrator(Request $request): User
    {
        $actor = $request->user();
        abort_unless($this->policy->administer($actor), 403);

        return $actor;
    }

    private function officer(Request $request): User
    {
        $actor = $this->administrator($request);
        abort_unless($this->policy->isOrganizationOfficer($actor), 403);

        return $actor;
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => 'required|string|min:5|max:1000'])['reason'];
    }
}
