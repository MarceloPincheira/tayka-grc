<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\ControlMeasure;
use App\Compliance\Models\ControlMeasureRun;
use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ControlMeasureQuery
{
    /** Las celdas ya incorporan las autorizaciones y filtros de la matriz. */
    public static function forControls(User $user, Collection $cells, string $date): array
    {
        $visible = $cells->where('applicable', true)->keyBy('id');
        $links = DB::table('control_measure_decisions')->whereIn('decision_id', $visible->keys())
            ->orderBy('decision_id')->get()->groupBy('measure_id');
        if ($links->isEmpty()) {
            return [];
        }

        $measures = ControlMeasure::query()->whereKey($links->keys())->whereDate('control_measures.created_at', '<=', $date)
            ->join('positions as p', 'p.id', 'control_measures.owner_position_id')
            ->orderByDesc('control_measures.id')->get(['control_measures.*', 'p.name as owner']);
        $executions = ControlMeasureRun::query()->whereIn('decision_id', $visible->keys())
            ->whereIn('measure_id', $measures->modelKeys())->whereDate('control_measure_runs.created_at', '<=', $date)
            ->join('users as a', 'a.id', 'author_id')->leftJoin('users as r', 'r.id', 'reviewer_id')
            ->orderByDesc('control_measure_runs.id')->get(['control_measure_runs.*', 'a.name as author', 'r.name as reviewer']);
        $files = DocumentPolicy::permitted($user, $executions->pluck('version_id'));
        $history = [];
        $latest = [];
        foreach ($executions as $run) {
            $reviewed = $run->reviewed_at && $run->reviewed_at->toDateString() <= $date;
            $cell = $visible->get($run->decision_id);
            $key = $run->measure_id.'.'.$run->decision_id;
            if ($reviewed && $run->approved) {
                $latest[$key] = max($run->performed_on, $latest[$key] ?? '');
            }
            $history[$key][] = [
                'id' => $run->id, 'performed_on' => $run->performed_on, 'author' => $run->getAttribute('author'),
                'notes' => $run->notes, 'results' => $run->results,
                'version_id' => isset($files[$run->version_id]) ? $run->version_id : null,
                'approved' => $reviewed ? $run->approved : null, 'comment' => $reviewed ? $run->comment : null,
                'reviewed_on' => $reviewed ? $run->reviewed_at->toDateString() : null,
                'reviewer' => $reviewed ? $run->getAttribute('reviewer') : null,
                'can_review' => ! $reviewed && $date === today()->toDateString() && $run->author_id !== $user->id
                    && $user->allows('manage', 'control', $cell['control_id'], $cell['company_id']),
            ];
        }
        $rows = [];
        foreach ($measures as $measure) {
            $applications = [];
            foreach ($links->get($measure->id) as $link) {
                $key = $measure->id.'.'.$link->decision_id;
                $applications[] = [
                    'decision_id' => $link->decision_id, 'runs' => $history[$key] ?? [],
                    'next_due_on' => isset($latest[$key])
                        ? CarbonImmutable::parse($latest[$key])->addDays($measure->interval_days)->toDateString()
                        : $measure->first_due_on,
                ];
            }
            $rows[] = $measure->only(['id', 'name', 'owner', 'procedure', 'steps', 'interval_days', 'first_due_on'])
                + ['applications' => $applications];
        }

        return $rows;
    }
}
