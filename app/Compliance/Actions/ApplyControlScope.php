<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\ControlScopeData;
use App\Compliance\Data\DecisionData;
use App\Compliance\Models\GroupDeclaration;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApplyControlScope
{
    public function create(User $actor, ControlScopeData $scope): int
    {
        return DB::transaction(function () use ($actor, $scope) {
            abort_unless($actor->allows('manage', 'control'), 403);
            if ($scope->declaration_id !== null) {
                // Serializar la elección del perímetro con la publicación de una versión.
                DB::statement('LOCK TABLE sgsi_declarations IN SHARE MODE');
                $latest = GroupDeclaration::query()->orderByDesc('version')->first();
                if (! $latest || $latest->getKey() !== $scope->declaration_id) {
                    throw ValidationException::withMessages(['declaration_id' => 'Actualiza la vista y revisa la última versión del alcance del grupo.']);
                }
                $companies = $latest->companies()->pluck('company_id')->all();
            } else {
                $companies = [$scope->company_id];
            }
            $ids = [];
            foreach ($companies as $company) {
                $attributes = ['company_id' => $company] + $scope->toArray();
                $id = DB::table('control_scopes')->insertOrIgnoreReturning(
                    $attributes, returning: ['id'], uniqueBy: ['company_id', 'service', 'period_from', 'period_until']
                )->value('id');
                if ($id === null) {
                    throw ValidationException::withMessages(['service' => $scope->declaration_id
                        ? 'Una sociedad ya tiene este servicio en el período. Se conservan los alcances existentes sin crear duplicados.'
                        : 'Este alcance ya existe para el período.']);
                }
                $ids[] = (int) $id;
            }
            if (! $ids) {
                throw ValidationException::withMessages(['declaration_id' => 'La declaración debe incluir al menos una sociedad.']);
            }
            Audit::record('scope.create', $scope->declaration_id ? 'sgsi_declaration' : 'company',
                $scope->declaration_id ?? $companies[0], $scope->toArray() + ['company_ids' => $companies, 'scope_ids' => $ids]);

            return min($ids);
        });
    }

    public function decide(User $actor, DecisionData $decision): void
    {
        DB::transaction(function () use ($actor, $decision) {
            abort_unless($actor->allows('manage', 'control'), 403);
            $scope = DB::table('control_scopes')->where('id', $decision->scope_id)->firstOrFail();
            if ($decision->declaration_id !== $scope->declaration_id) {
                throw ValidationException::withMessages(['scope_id' => 'Confirma la versión y las sociedades incluidas en el alcance.']);
            }
            $targets = DB::table('control_scopes')->orderBy('id')->lockForUpdate();
            if ($scope->declaration_id !== null) {
                $targets->where(['declaration_id' => $scope->declaration_id, 'service' => $scope->service,
                    'period_from' => $scope->period_from, 'period_until' => $scope->period_until]);
            } else {
                $targets->where('id', $scope->id);
            }
            $scopes = $targets->get(['id', 'company_id']);
            if ($scopes->isEmpty() || ($scope->declaration_id !== null && $scopes->count() !== DB::table('sgsi_declaration_companies')
                ->where('declaration_id', $scope->declaration_id)->count())) {
                throw ValidationException::withMessages(['scope_id' => 'Revisa las sociedades incluidas en el alcance del servicio.']);
            }
            $edition = DB::table('control_editions')->where('id', $decision->edition_id)->firstOrFail();
            if ($edition->framework === 'cis' && $edition->edition !== $scope->cis_edition) {
                throw ValidationException::withMessages(['edition_id' => 'La edición de CIS no coincide con el alcance.']);
            }
            Position::require($decision->owner_position_id);
            $data = $decision->except('declaration_id', 'scope_id')->toArray();
            $data['review_on'] ??= $scope->period_until;
            $data += ['control_id' => $edition->control_id, 'author_id' => $actor->id, 'created_at' => now()];
            $rows = $scopes->map(fn ($entry) => ['scope_id' => $entry->id] + $data)->all();
            if (DB::table('control_decisions')->insertOrIgnore($rows) !== count($rows)) {
                throw ValidationException::withMessages(['scope_id' => 'Ya hay una decisión para este control y alcance.']);
            }
            Audit::record('control.decision', 'control', $edition->control_id, $decision->toArray() + [
                'scope_ids' => $scopes->pluck('id')->all(), 'company_ids' => $scopes->pluck('company_id')->all(),
            ]);
        });
    }
}
