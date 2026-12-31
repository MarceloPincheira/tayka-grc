<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\ControlScopeData;
use App\Compliance\Data\DecisionData;
use App\Compliance\Models\ControlDecision;
use App\Compliance\Models\ControlEdition;
use App\Compliance\Models\ControlScope;
use App\Compliance\Models\GroupDeclaration;
use App\Compliance\Models\GroupDeclarationCompany;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApplyControlScope
{
    public function create(User $actor, ControlScopeData $scope): int
    {
        return DB::transaction(function () use ($actor, $scope) {
            abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.scope'), 403);

            $companies = $this->companiesForScope($scope);
            $ids = [];
            foreach ($companies as $company) {
                $ids[] = $this->createForCompany($scope, $company);
            }

            Audit::record(
                'scope.create',
                $scope->declaration_id ? 'sgsi_declaration' : 'company',
                $scope->declaration_id ?? $companies[0],
                $scope->toArray() + ['company_ids' => $companies, 'scope_ids' => $ids],
            );

            return min($ids);
        });
    }

    /** @return non-empty-list<int> */
    private function companiesForScope(ControlScopeData $scope): array
    {
        if ($scope->declaration_id === null && $scope->company_id !== null) {
            return [$scope->company_id];
        }

        // La selección y la publicación de una nueva versión deben serializarse.
        DB::statement('LOCK TABLE sgsi_declarations IN SHARE MODE');
        $latest = GroupDeclaration::query()->latest('version')->first();
        if (! $latest || $latest->getKey() !== $scope->declaration_id || $latest->group_name !== CorporateGroup::lockedName()) {
            throw ValidationException::withMessages([
                'declaration_id' => 'Actualiza la vista y revisa la última versión del alcance del grupo.',
            ]);
        }

        $companies = $latest->companies()->pluck('company_id')->values()->all();
        if (! $companies) {
            throw ValidationException::withMessages([
                'declaration_id' => 'La declaración debe incluir al menos una sociedad.',
            ]);
        }

        return $companies;
    }

    private function createForCompany(ControlScopeData $scope, int $companyId): int
    {
        $created = ControlScope::query()->toBase()->insertOrIgnoreReturning(
            ['company_id' => $companyId] + $scope->toArray(),
            returning: ['id'],
            uniqueBy: ['company_id', 'service', 'period_from', 'period_until'],
        );

        if ($created->isEmpty()) {
            throw ValidationException::withMessages([
                'service' => $scope->declaration_id
                    ? 'Una sociedad ya tiene este servicio en el período. Se conservan los alcances existentes sin crear duplicados.'
                    : 'Este alcance ya existe para el período.',
            ]);
        }

        return (int) $created->value('id');
    }

    public function decide(User $actor, DecisionData $decision): void
    {
        DB::transaction(function () use ($actor, $decision) {

            $scope = ControlScope::query()->findOrFail($decision->scope_id);
            $targets = $this->lockTargets($scope, $decision);
            foreach ($targets as $target) {
                abort_unless($actor->allows('manage', 'control', null, $target->company_id, 'control.applicability'), 403);
            }
            $edition = ControlEdition::query()->findOrFail($decision->edition_id);
            if ($edition->framework === 'cis' && $edition->edition !== $scope->cis_edition) {
                throw ValidationException::withMessages(['edition_id' => 'La edición de CIS no coincide con el alcance.']);
            }

            Position::require($decision->owner_position_id);
            $data = $decision->except('declaration_id', 'scope_id', 'company_ids')->toArray();
            $data['review_on'] ??= $scope->period_until;
            $data['control_id'] = $edition->control_id;
            $data['author_id'] = $actor->id;
            $data['created_at'] = now();

            $rows = $targets->map(fn ($target) => ['scope_id' => $target->id] + $data)->all();
            if (ControlDecision::query()->insertOrIgnore($rows) !== count($rows)) {
                throw ValidationException::withMessages([
                    'scope_id' => 'Ya hay una decisión para este control y alcance.',
                ]);
            }

            Audit::record('control.decision', 'control', $edition->control_id, [
                'scope_ids' => $targets->pluck('id')->all(),
                'company_ids' => $targets->pluck('company_id')->all(),
            ] + $decision->toArray());
        });
    }

    /** @return Collection<int, ControlScope> */
    private function lockTargets(ControlScope $scope, DecisionData $decision): Collection
    {
        // Si la declaración solo es histórica, el servicio sigue disponible por empresa.
        $declaration = $scope->declaration_id;
        if ($declaration !== null && GroupDeclaration::query()->whereKey($declaration)->value('group_name') !== CorporateGroup::lockedName()) {
            $declaration = null;
        }
        if ($decision->declaration_id !== $declaration) {
            throw ValidationException::withMessages([
                'scope_id' => 'Confirma la versión y las sociedades incluidas en el alcance.',
            ]);
        }

        $targets = ControlScope::query()->orderBy('id')->lockForUpdate();
        if ($declaration === null) {
            if ($decision->company_ids !== null) {
                throw ValidationException::withMessages(['company_ids' => 'Este alcance corresponde a una sola empresa.']);
            }
            $targets->whereKey($scope->id);
        } else {
            $targets->where($scope->only(['declaration_id', 'service', 'period_from', 'period_until']));
        }

        $scopes = $targets->get(['id', 'company_id']);
        $expected = $declaration === null
            ? [$scope->company_id]
            : GroupDeclarationCompany::query()->where('declaration_id', $declaration)
                ->orderBy('company_id')->pluck('company_id')->all();

        if ($scopes->isEmpty() || $scopes->pluck('company_id')->sort()->values()->all() !== $expected) {
            throw ValidationException::withMessages([
                'scope_id' => 'Revisa las sociedades incluidas en el alcance del servicio.',
            ]);
        }

        if ($decision->company_ids === null) {
            return $scopes;
        }

        $selected = $scopes->whereInStrict('company_id', array_map('intval', $decision->company_ids))->values();
        if ($selected->isEmpty() || $selected->count() !== count($decision->company_ids)) {
            throw ValidationException::withMessages([
                'company_ids' => 'Selecciona una o más empresas de la declaración del servicio.',
            ]);
        }

        return $selected;
    }
}
