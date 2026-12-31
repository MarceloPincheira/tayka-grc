<?php

namespace App\Extension\Actions;

use App\Extension\Data\BusinessAnalysisData;
use App\Extension\Data\ExerciseData;
use App\Extension\Data\ExerciseResultData;
use App\Extension\Data\RecoveryPlanData;
use App\Extension\Models\BusinessAnalysis;
use App\Extension\Models\ExtensionProof;
use App\Extension\Policies\ContinuityPolicy;
use App\Extension\Queries\References;
use App\Extension\Services\Revision;
use App\Identity\Models\Position;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class Continuity
{
    public function save(User $actor, BusinessAnalysisData $data, ?int $id = null): int
    {
        return DB::transaction(function () use ($actor, $data, $id) {
            $company = $data->company_id;
            if ($id === null) {
                Revision::creating($actor, 'continuity', $company, $data->owner_position_id);
                $record = new BusinessAnalysis(['company_id' => $company, 'process_id' => $data->process_id]);
            } else {
                $record = ContinuityPolicy::get($actor, $id, 'manage', 'continuity.update');
                abort_unless($record->company_id === $company && $record->process_id === $data->process_id, 403);
                Revision::current($record->version, $data->version);
                Position::require($data->owner_position_id);
            }
            $refs = new References($actor, $company);
            $refs->select('processes', [$data->process_id], true);
            $previous = $record->exists ? $record->versions()->where('version', $record->version)->sole()->details : [];
            foreach (['assets', 'services', 'suppliers'] as $key) {
                $refs->select($key, $previous[$key] ?? [], true);
                $refs->select($key, $data->{$key}, true);
            }
            Revision::require($id !== null || ! BusinessAnalysis::where(['company_id' => $company, 'process_id' => $data->process_id])->exists(),
                'process_id', 'Ya existe un análisis para este proceso. Revisa su ficha.');
            $record->name = $data->name;
            $record->owner_position_id = $data->owner_position_id;
            $details = $data->except('company_id', 'version', 'process_id')->toArray();
            $details['impacts'] = collect($data->impacts)->sortBy('minutes')->values()->all();

            return Revision::append($actor, $record, $details);
        });
    }

    public function plan(User $actor, int $id, RecoveryPlanData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = ContinuityPolicy::get($actor, $id, 'manage', 'continuity.plan');
            Revision::current($record->version, $data->version);
            Position::require($data->owner_position_id);
            $plan = $record->plans()->create($data->except('evidence')->toArray() + [
                'author_id' => $actor->id, 'number' => $record->plans()->count() + 1,
                'proof_id' => $data->evidence ? ExtensionProof::store($actor, $data->evidence) : null]);
            Revision::trace($actor, $record->company_id, 'continuity.plan', 'recovery_plan', $plan->id, ['record_id' => $id]);
        });
    }

    public function schedule(User $actor, int $id, ExerciseData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = ContinuityPolicy::get($actor, $id, 'manage', 'continuity.schedule');
            $plan = $record->plans()->find($data->plan_id);
            abort_unless($plan !== null, 403);
            $exercise = $plan->exercises()->create($data->toArray() + ['author_id' => $actor->id]);
            Revision::trace($actor, $record->company_id, 'continuity.scheduled', 'exercise', $exercise->id, ['plan_id' => $plan->id]);
        });
    }

    public function complete(User $actor, int $id, int $item, ExerciseResultData $data): void
    {
        DB::transaction(function () use ($actor, $id, $item, $data) {
            $record = ContinuityPolicy::get($actor, $id, 'manage', 'continuity.complete');
            $plan = $record->plans()->whereHas('exercises', fn ($q) => $q->whereKey($item))->first();
            abort_unless($plan !== null, 403);
            $exercise = $plan->exercises()->findOrFail($item);
            Revision::require(! $exercise->closed_by, 'exercise', 'El ejercicio ya se cerró.');
            (new References($actor, $record->company_id))->select('actions', $data->actions, true);
            $exercise->update($data->except('evidence')->toArray() + ['closed_by' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence)]);
            Revision::trace($actor, $record->company_id, 'continuity.completed', 'exercise', $exercise->id);
        });
    }

    public function proof(User $actor, int $id, int $item, bool $plan): Response
    {
        $plans = ContinuityPolicy::get($actor, $id, 'view', 'continuity.file')->plans();
        if ($plan) {
            return ExtensionProof::download($plans->find($item)?->proof_id);
        }
        $parent = $plans->whereHas('exercises', fn ($q) => $q->whereKey($item))->first();

        return ExtensionProof::download($parent?->exercises()->find($item)?->proof_id);
    }
}
