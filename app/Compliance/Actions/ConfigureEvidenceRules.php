<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\EvidenceRuleData;
use App\Compliance\Models\ControlScope;
use App\Models\User;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ConfigureEvidenceRules
{
    /** @param Closure(): EvidenceRuleData $validate */
    public function execute(User $actor, Closure $validate): void
    {
        abort_unless($actor->hasRole('oficial'), 403);
        $data = $validate();

        DB::transaction(function () use ($data) {
            if ($data->scope_id !== null) {
                $changes = $data->toArray();
                $this->updateScopeRole($data->company_id, $data->scope_id, $changes['extension_role'] ?? null);
            } else {
                $changes = $data->except('scope_id')->toArray();
                DB::table('evidence_rules')->upsert([$changes], ['company_id']);
            }

            Audit::record('evidence.rules', 'company', $data->company_id, $changes);
        });
    }

    private function updateScopeRole(int $company, int $scope, ?string $role): void
    {
        $updated = ControlScope::query()
            ->where('company_id', $company)
            ->whereKey($scope)
            ->update(['extension_role' => $role]);

        if (! $updated) {
            throw ValidationException::withMessages(['scope_id' => 'Este alcance no pertenece a la empresa.']);
        }
    }
}
