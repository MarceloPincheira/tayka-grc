<?php

namespace App\Assistance\Queries;

use App\Assistance\Models\IntakeBatch;
use App\Assistance\Policies\IntakePolicy;
use App\Assistance\Services\IntakePlan;
use App\Assistance\Services\IntakeRecords;
use App\Models\User;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class IntakeQuery
{
    public function __construct(private IntakePlan $plan, private IntakeRecords $records) {}

    /** @return array<string,mixed> */
    public function page(User $actor, ?int $id): array
    {
        $companies = Scope::companies($actor, 'exchange', 'manage', 'intake.view');
        abort_if($companies->isEmpty() && ! $actor->allows('manage', 'exchange', null, null, 'intake.view'), 403);
        $batches = IntakeBatch::where('user_id', $actor->id)->whereIn('company_id', $companies->pluck('id'))->latest('id')->get(['id', 'company_id', 'created_at']);
        $page = compact('companies', 'batches');
        if (! $id) {
            return $page;
        }
        $batch = IntakePolicy::batch($actor, $id);
        $all = $batch->sources()->orderBy('id')->get();
        $frequency = $all->countBy('sha256');
        $sources = $all->map(function ($source) use ($frequency) {
            return $source->only(['id', 'path', 'sha256', 'format', 'status']) + ['duplicate' => $frequency[$source->sha256] > 1] + ($source->details ?? []);
        });
        $templates = DB::table('intake_templates')->where('company_id', $batch->company_id)->orderByDesc('id')->get(['id', 'name']);
        $modules = array_filter(IntakeRecords::FIELDS, fn ($module) => $this->records->permits($actor, $batch->company_id, $module), ARRAY_FILTER_USE_KEY);
        $suggestions = DB::table('local_proposals as p')->join('local_sessions as s', 'p.session_id', 's.id')->where('s.user_id', $actor->id)->where('p.type', 'source')
            ->whereIn('p.target_id', $all->pluck('id'))->whereIn('p.state', ['pending', 'reviewed'])->get(['p.id', 'p.state', 'p.target_id', 'p.suggestion', 'p.revision'])
            ->map(fn ($p) => ['id' => $p->id, 'source' => $p->target_id, 'state' => $p->state, 'text' => Crypt::decrypt($p->suggestion)['text'], 'revision' => (string) $p->revision]);

        return $page + compact('sources', 'templates', 'modules', 'suggestions') + ['batch' => $batch->only(['id', 'company_id']), 'plan' => $this->plan->build($actor, $batch)];
    }
}
