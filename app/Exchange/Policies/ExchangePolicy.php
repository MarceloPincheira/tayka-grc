<?php

namespace App\Exchange\Policies;

use App\Exchange\Data\TemplateData;
use App\Exchange\Models\Batch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ExchangePolicy
{
    public function permits(User $user, int $company, string $module, bool $write = false): bool
    {
        $action = $write ? 'manage' : 'view';
        $resource = match ($module) {
            'benchmarks','controls','legal' => 'control',
            'assets','services','processes','contracts','integrations' => 'inventory',
            default => $module,
        };

        return $user->allows($action, 'exchange', null, $company)
            && $user->allows($action, $resource, null, $company)
            // El catálogo de resultados de ControlController requiere gestión corporativa de controles.
            && ($module !== 'benchmarks' || ($user->allows('manage', 'control') && $user->allows('view', 'inventory', null, $company)));
    }

    public function authorize(User $user, int $company, string $module, bool $write = false): void
    {
        abort_unless($this->permits($user, $company, $module, $write), 403);
    }

    public function batch(User $user, int $id, bool $lock = false): Batch
    {
        $batch = Batch::where('user_id', $user->id)->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
        $this->authorize($user, $batch->company_id, 'actions', true);
        $columns = DB::table('exchange_templates')->where(['id' => $batch->template_id, 'company_id' => $batch->company_id])->value('columns');
        abort_unless($columns && TemplateData::compatible(json_decode($columns, true, 512, JSON_THROW_ON_ERROR)), 409, 'Esta carga usa una plantilla de cuentas archivada.');
        foreach ($batch->rows as $row) {
            abort_if(array_key_exists('owner_id', $row['fields']) || ! isset($row['fields']['owner_position']), 409, 'Carga anterior al uso de cargos.');
        }

        return $batch;
    }
}
