<?php

namespace App\Exchange\Policies;

use App\Compliance\Policies\BenchmarkPolicy;
use App\Exchange\Models\Batch;
use App\Exchange\Models\ExchangeTemplate;
use App\Exchange\Queries\ExportQuery;
use App\Identity\Models\Company;
use App\Models\User;

final class ExchangePolicy
{
    public function permits(User $user, int $company, string $module, bool $write = false, ?string $operation = null): bool
    {
        if ($module === 'benchmarks' && $write) {
            return BenchmarkPolicy::import($user)
                && $user->allows('manage', 'exchange', null, $company, 'exchange.preview')
                && $user->allows('manage', 'exchange', null, $company, 'exchange.apply')
                && $user->allows('manage', 'control', null, $company, 'benchmarks.record')
                && $user->allows('view', 'inventory', null, $company, 'assets.view');
        }
        $action = $write ? 'manage' : 'view';
        $resource = match ($module) {
            'benchmarks', 'controls', 'legal' => 'control',
            'assets', 'services', 'processes', 'contracts', 'integrations' => 'inventory',
            default => $module,
        };

        $operation ??= $write ? 'preview' : 'export';
        $target = match ($module) {
            'controls' => 'control.view',
            'benchmarks' => 'benchmarks.view',
            'actions' => $write ? 'actions.create' : 'actions.view',
            default => $module.'.view',
        };
        if (! $user->allows($action, 'exchange', null, $company, 'exchange.'.$operation)
            || ! $user->allows($action, $resource, null, $company, $target)) {
            return false;
        }

        // El catálogo de resultados requiere gestión corporativa de controles.
        return $module !== 'benchmarks'
            || ($user->allows('manage', 'control', null, null, 'benchmarks.import') && $user->allows('view', 'inventory', null, $company, 'assets.view'));
    }

    public function authorize(User $user, int $company, string $module, bool $write = false, ?string $operation = null): void
    {
        abort_unless($this->permits($user, $company, $module, $write, $operation), 403);
    }

    public function authorizeDownload(User $user, int $company, string $module, string $operation = 'export'): void
    {
        abort_unless(isset(ExportQuery::MODULES[$module]), 404);
        $this->authorize($user, $company, $module, false, $operation);
        abort_unless(Company::whereKey($company)->exists(), 404);
    }

    public function companyForUpload(User $user, int $template): int
    {
        $company = ExchangeTemplate::whereKey($template)->value('company_id');
        abort_unless(is_int($company), 404);
        $this->authorize($user, $company, 'actions', true);

        return $company;
    }

    public function batch(User $user, int $id, bool $lock = false, string $operation = 'preview'): Batch
    {
        $batch = Batch::where('user_id', $user->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($id);
        $this->authorize($user, $batch->company_id, 'actions', true, $operation);

        $template = ExchangeTemplate::forCompany($batch->company_id)->find($batch->template_id, ['columns']);
        abort_unless($template?->compatible(), 409, 'Esta carga usa una plantilla de cuentas archivada.');
        foreach ($batch->rows as $row) {
            $legacy = array_key_exists('owner_id', $row['fields']) || ! isset($row['fields']['owner_position']);
            abort_if($legacy, 409, 'Carga anterior al uso de cargos.');
        }

        return $batch;
    }
}
