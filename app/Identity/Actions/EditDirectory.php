<?php

namespace App\Identity\Actions;

use App\Identity\Data\CompanyCorrectionData;
use App\Identity\Data\PersonCorrectionData;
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

    public function company(User $actor, int $id, CompanyCorrectionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            abort_unless($this->policy->administer($actor), 403);
            $company = DB::table('companies')->where('id', $id)->lockForUpdate()->firstOrFail();
            $this->checkRevision($company, $data->revision);
            $before = ['name' => $company->name, 'country' => $company->country];
            $after = $data->only('name', 'country')->toArray();
            if ($before === $after) {
                return;
            }
            try {
                DB::table('companies')->where('id', $id)->update($after + ['updated_at' => now()]);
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

    private function checkRevision(stdClass $entry, string $revision): void
    {
        if (DirectoryRevision::of($entry) !== $revision) {
            throw ValidationException::withMessages(['revision' => 'El registro cambió. Cierra la edición y revisa los datos actuales antes de guardar.']);
        }
    }
}
