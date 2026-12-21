<?php

namespace App\Exchange\Policies;

use App\Exchange\Models\Batch;
use App\Exchange\Models\ExchangeTemplate;
use App\Exchange\Queries\ExportQuery;
use App\Identity\Models\Company;
use App\Models\User;

final class ExchangePolicy
{
    public function permits(User $user, int $company, string $module, bool $write = false): bool
    {
        $action = $write ? 'manage' : 'view';
        $resource = match ($module) {
            'benchmarks', 'controls', 'legal' => 'control',
            'assets', 'services', 'processes', 'contracts', 'integrations' => 'inventory',
            default => $module,
        };

        if (! $user->allows($action, 'exchange', null, $company)
            || ! $user->allows($action, $resource, null, $company)) {
            return false;
        }

        // El catálogo de resultados requiere gestión corporativa de controles.
        return $module !== 'benchmarks'
            || ($user->allows('manage', 'control') && $user->allows('view', 'inventory', null, $company));
    }

    public function authorize(User $user, int $company, string $module, bool $write = false): void
    {
        abort_unless($this->permits($user, $company, $module, $write), 403);
    }

    public function authorizeDownload(User $user, int $company, string $module): void
    {
        abort_unless(isset(ExportQuery::MODULES[$module]), 404);
        $this->authorize($user, $company, $module);
        abort_unless(Company::whereKey($company)->exists(), 404);
    }

    public function companyForUpload(User $user, int $template): int
    {
        $company = ExchangeTemplate::whereKey($template)->value('company_id');
        abort_unless(is_int($company), 404);
        $this->authorize($user, $company, 'actions', true);

        return $company;
    }

    public function batch(User $user, int $id, bool $lock = false): Batch
    {
        $batch = Batch::where('user_id', $user->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($id);
        $this->authorize($user, $batch->company_id, 'actions', true);

        $template = ExchangeTemplate::forCompany($batch->company_id)->find($batch->template_id, ['columns']);
        abort_unless($template?->compatible(), 409, 'Esta carga usa una plantilla de cuentas archivada.');
        foreach ($batch->rows as $row) {
            $legacy = array_key_exists('owner_id', $row['fields']) || ! isset($row['fields']['owner_position']);
            abort_if($legacy, 409, 'Carga anterior al uso de cargos.');
        }

        return $batch;
    }
}
