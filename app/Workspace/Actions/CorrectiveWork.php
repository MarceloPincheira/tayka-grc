<?php

namespace App\Workspace\Actions;

use App\Compliance\Models\ControlDecision;
use App\Compliance\Models\ControlMeasureRun;
use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Risk\Actions\Treatment;
use App\Support\Services\Audit;
use App\Workspace\Models\OperationalEvent;
use App\Workspace\Policies\OperationsPolicy;
use Illuminate\Support\Facades\DB;

final class CorrectiveWork
{
    public function __construct(private Treatment $treatment) {}

    /** @param array<string,mixed> $fields */
    public function create(User $actor, int $runId, array $fields): int
    {
        return DB::transaction(function () use ($actor, $runId, $fields): int {
            $run = ControlMeasureRun::lockForUpdate()->findOrFail($runId);
            $decision = ControlDecision::with('scope')->findOrFail($run->decision_id);
            $company = $decision->scope->company_id;
            abort_unless($run->approved && in_array('fail', $run->results, true)
                && Coverage::visibleTo($actor, $decision->control_id, $company), 404);
            abort_if(DB::table('corrective_runs')->where('run_id', $runId)->exists(), 409);
            if (isset($fields['action'])) {
                $action = OperationsPolicy::authorizeSource($actor, 'actions', $fields['action'], 'manage', 'actions.link');
                abort_unless($action->company_id === $company && $action->progress < 100, 409);
            } else {
                $action = $this->treatment->create($actor, [
                    'company_id' => $company, 'name' => $fields['name'], 'owner_position_id' => $fields['position'], 'due_on' => $fields['due'],
                ]);
            }
            DB::table('corrective_runs')->insert(['action_id' => $action->id, 'run_id' => $runId, 'created_by' => $actor->id, 'created_at' => now()]);
            Audit::record('correction.linked', 'actions', $action->id, ['run_id' => $runId]);

            return $action->id;
        });
    }

    /** @param array<string,mixed> $fields */
    public function record(User $actor, int $id, string $kind, array $fields): void
    {
        DB::transaction(function () use ($actor, $id, $kind, $fields) {
            $operation = match ($kind) {
                'cause' => 'actions.cause',
                'executed' => 'actions.progress',
                'verify' => 'actions.verify',
                default => abort(403),
            };
            $action = OperationsPolicy::authorizeSource($actor, 'actions', $id, 'manage', $operation);
            if ($kind !== 'verify') {
                abort_unless($actor->allows('manage', 'actions', $id, $action->company_id, 'actions.proof'), 403);
            } elseif ($fields['effective']) {
                abort_unless($actor->allows('manage', 'actions', $id, $action->company_id, 'actions.close'), 403);
            }
            abort_unless(DB::table('corrective_runs')->where('action_id', $id)->exists(), 404);
            OperationsPolicy::authorizeProof($actor, $action->company_id, $fields['version']);
            $history = OperationalEvent::where(['source' => 'actions', 'source_id' => $id])->latest('id');
            $last = (clone $history)->whereIn('kind', ['executed', 'effective', 'reopened'])->first();
            if ($kind === 'executed') {
                abort_if($last && $last->kind !== 'reopened', 409);
            }
            if ($kind === 'verify') {
                abort_unless($last && ($last->kind === 'executed' || ($last->kind === 'effective' && ! $fields['effective'])), 409);
                abort_if((clone $history)->where(['kind' => 'executed', 'author_id' => $actor->id])->exists(), 403);
                $kind = $fields['effective'] ? 'effective' : 'reopened';
            }
            if ($kind !== 'cause') {
                DB::table('actions')->where('id', $id)->update(['progress' => match ($kind) {
                    'effective' => 100,'executed' => 99,default => 0,
                }, 'updated_at' => now()]);
                Treatment::checkCommitments($id);
            }
            OperationalEvent::log($actor, $action->company_id, 'actions', $id, $kind, $fields);
        });
    }
}
