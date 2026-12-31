<?php

namespace App\Identity\Actions;

use App\Identity\Data\CompanyCorrectionData;
use App\Identity\Data\CompanyRegistrationData;
use App\Identity\Data\CorporateGroupData;
use App\Identity\Data\PersonCorrectionData;
use App\Identity\Data\PersonRegistrationData;
use App\Identity\Models\Company;
use App\Identity\Models\CorporateGroup;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Services\DirectoryRevision;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class EditDirectory
{
    public function __construct(private AccessPolicy $policy) {}

    public function renameGroup(User $actor, CorporateGroupData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            abort_unless($this->policy->administer($actor), 403);
            CorporateGroup::lockDirectory();
            $before = CorporateGroup::current();
            if ($data->name !== null && Company::query()->pluck('name')->contains(
                fn (string $company) => CorporateGroup::matchesCompany($data->name, $company)
            )) {
                throw ValidationException::withMessages(['name' => 'El nombre del grupo coincide con una empresa registrada. Elige otro nombre.']);
            }
            $next = [
                'name' => $data->name,
                'revision' => $data->revision + 1,
                'registration_company_id' => ! $data->enabled ? null : match ($data->shared_sgsi) {
                    true => $data->registration_company_id,
                    false => null,
                    null => $before['registration_company_id'],
                },
            ];
            if ($data->revision === 0) {
                $saved = CorporateGroup::query()->insertOrIgnore([
                    'id' => CorporateGroup::GROUP,
                    'created_at' => now(),
                    'updated_at' => now(),
                ] + $next);
            } else {
                $saved = CorporateGroup::query()->whereKey(CorporateGroup::GROUP)
                    ->where('revision', $data->revision)
                    ->update($next);
            }
            if (! $saved) {
                throw ValidationException::withMessages([
                    'revision' => 'Cambió la configuración del grupo. Actualiza la página antes de editar.',
                ]);
            }
            Audit::record('organization.group.updated', 'corporate_group', CorporateGroup::GROUP, [
                'before' => $before,
                'after' => $next,
            ]);
        });
    }

    public function registerCompany(User $actor, CompanyRegistrationData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            abort_unless($this->policy->administer($actor), 403);
            $this->checkCompanyName($data->name);
            $fields = $data->only('name', 'country')->toArray();
            $id = Company::create($fields)->id;
            Audit::record('company.created', 'company', $id, $fields);
        });
    }

    public function registerPerson(User $actor, PersonRegistrationData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            abort_unless($this->policy->administer($actor), 403);
            $id = DB::table('people')->insertGetId([
                'name' => $data->name,
                'contact' => $data->contact,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($data->company_id !== null) {
                DB::table('employments')->insert([
                    'person_id' => $id,
                    'company_id' => $data->company_id,
                    'starts_at' => now(),
                ]);
            }
            Audit::record('person.created', 'person', $id, ['company_id' => $data->company_id]);
        });
    }

    public function company(User $actor, int $id, CompanyCorrectionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            abort_unless($this->policy->administer($actor), 403);
            $this->checkCompanyName($data->name);
            $company = Company::lockForUpdate()->findOrFail($id);
            $this->checkRevision((object) $company->getRawOriginal(), $data->revision);
            $before = ['name' => $company->name, 'country' => $company->country];
            $after = $data->only('name', 'country')->toArray();
            if ($before === $after) {
                return;
            }
            try {
                $company->update($after);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'Ya existe una empresa con esa razón social.']);
            }
            Audit::record('company.updated', 'company', $id, compact('before', 'after'));
        });
    }

    public function person(User $actor, int $id, PersonCorrectionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            abort_unless($this->policy->administer($actor), 403);
            $person = Account::activePerson($id);
            $this->checkRevision($person, $data->revision);
            $changes = [];
            foreach (['name', 'contact'] as $field) {
                if ($person->{$field} !== $data->{$field}) {
                    $changes[$field] = $data->{$field};
                }
            }
            if ($changes === []) {
                return;
            }
            DB::table('people')->where('id', $id)->update($changes + ['updated_at' => now()]);
            Audit::record('person.updated', 'person', $id, ['fields' => array_keys($changes)]);
        });
    }

    private function checkCompanyName(string $name): void
    {
        CorporateGroup::lockDirectory();
        $group = CorporateGroup::current()['name'];
        if ($group !== null && CorporateGroup::matchesCompany($group, $name)) {
            throw ValidationException::withMessages(['name' => 'Ese nombre identifica al grupo. Escribe la razón social de la empresa.']);
        }
    }

    private function checkRevision(stdClass $entry, string $revision): void
    {
        if (DirectoryRevision::of($entry) !== $revision) {
            throw ValidationException::withMessages([
                'revision' => 'El registro cambió. Cierra la edición y revisa los datos actuales antes de guardar.',
            ]);
        }
    }
}
