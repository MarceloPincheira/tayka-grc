<?php

namespace App\Identity\Actions;

use App\Identity\Models\Company;
use App\Identity\Models\CorporateGroup;
use App\Support\Services\Audit;
use DomainException;
use Illuminate\Support\Facades\DB;

final class RectifyGroupCustody
{
    public function execute(int $duplicate, int $custodian, int $revision, bool $apply): void
    {
        DB::transaction(function () use ($duplicate, $custodian, $revision, $apply) {
            CorporateGroup::lockDirectory();
            $group = CorporateGroup::query()->lockForUpdate()->find(CorporateGroup::GROUP);
            if (! $group?->name || $group->revision !== $revision || $group->registration_company_id !== $duplicate) {
                throw new DomainException('Revisa la identidad del grupo, la revisión y la empresa de custodia vigente.');
            }

            $companies = Company::query()->orderBy('id')->lockForUpdate()->get();
            $matches = $companies->filter(fn (Company $company) => CorporateGroup::matchesCompany($group->name, $company->name));
            $record = $matches->find($duplicate);
            if (! $record || $matches->count() !== 1 || $duplicate === $custodian || ! $companies->find($custodian)) {
                throw new DomainException('La ficha debe ser el único duplicado del grupo y el destino otra empresa existente.');
            }
            if ($this->hasReferences($record)) {
                throw new DomainException('La ficha tiene referencias adicionales. Requiere revisión manual.');
            }
            if (! $apply) {
                return;
            }

            DB::table('group_company_archives')->insert([
                'original_id' => $duplicate,
                'snapshot' => json_encode($record->getRawOriginal(), JSON_THROW_ON_ERROR),
            ]);
            $group->registration_company_id = $custodian;
            $group->revision = $revision + 1;
            if (! $group->save() || ! $record->delete()) {
                throw new DomainException('Se canceló la rectificación al guardar los cambios.');
            }
            Audit::record('organization.group.custody_rectified', 'corporate_group', CorporateGroup::GROUP, [
                'previous_company_id' => $duplicate, 'registration_company_id' => $custodian, 'revision' => $group->revision,
            ]);
        });
    }

    private function hasReferences(Company $record): bool
    {
        // Incluir también claves con cascada o SET NULL. Solo se sustituye la custodia del grupo.
        $keys = DB::select(<<<'SQL'
            SELECT n.nspname AS schema_name, t.relname AS child, a.attname AS field, b.attname AS target
            FROM pg_catalog.pg_constraint c
            JOIN pg_catalog.pg_class t ON t.oid = c.conrelid
            JOIN pg_catalog.pg_namespace n ON n.oid = t.relnamespace
            CROSS JOIN LATERAL unnest(c.conkey, c.confkey) AS k(child, parent)
            JOIN pg_catalog.pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = k.child
            JOIN pg_catalog.pg_attribute b ON b.attrelid = c.confrelid AND b.attnum = k.parent
            WHERE c.contype = 'f' AND c.confrelid = 'public.companies'::regclass
        SQL);
        foreach ($keys as $key) {
            $table = $key->schema_name.'.'.$key->child;
            if ($table === 'public.corporate_groups' && $key->field === 'registration_company_id') {
                continue;
            }
            if (DB::table($table)->where($key->field, $record->getRawOriginal($key->target))->exists()) {
                return true;
            }
        }

        return false;
    }
}
