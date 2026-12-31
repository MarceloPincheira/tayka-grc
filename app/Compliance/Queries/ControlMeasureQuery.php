<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\ControlMeasure;
use App\Compliance\Models\ControlMeasureRun;
use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type VisibleCell from Coverage
 *
 * @phpstan-type Run array{
 *     id: int, performed_on: string, author: string, notes: string, results: list<string>, version_id: ?int,
 *     approved: ?bool, comment: ?string, reviewed_on: ?string, reviewer: ?string, can_review: bool
 * }
 * @phpstan-type History array{runs?: list<Run>, lastApproved?: string}
 * @phpstan-type Application array{decision_id: int, runs: list<Run>, next_due_on: string, linked_on: ?string}
 * @phpstan-type Measure array{
 *     id: int, name: string, owner: string, procedure: string, steps: list<string>,
 *     interval_days: int, first_due_on: string, applications: list<Application>,
 *     editable: bool, owner_position_id: ?int
 * }
 */
final class ControlMeasureQuery
{
    /** Tanto el selector como la vinculación requieren al menos una aplicación vigente. */
    public static function activeApplications(string $date): Builder
    {
        return Coverage::onDate($date)
            ->join('control_measure_decisions as link', 'link.decision_id', 'd.id')
            ->where('d.applicable', true)
            ->where(fn ($q) => $q->whereNull('link.linked_at')->orWhereDate('link.linked_at', '<=', $date));
    }

    /**
     * Solo la gestión global permite compartir procedimientos fuera del filtro de la matriz.
     * El selector no incluye datos de las pruebas ni aplicaciones de otros controles.
     *
     * @return list<array<string, mixed>>
     */
    public static function options(User $user, string $date): array
    {
        if ($date !== today()->toDateString() || ! $user->allows('manage', 'control', null, null, 'frameworks.measure')) {
            return [];
        }

        return ControlMeasure::query()
            ->whereDate('control_measures.created_at', '<=', $date)
            ->whereIn('control_measures.id', self::activeApplications($date)->select('link.measure_id')->reorder())
            ->join('positions', 'positions.id', 'control_measures.owner_position_id')
            ->orderBy('control_measures.name')->orderBy('control_measures.id')
            ->get(['control_measures.id', 'control_measures.name', 'positions.name as owner',
                'procedure', 'interval_days', 'first_due_on'])
            ->toArray();
    }

    /**
     * Las celdas ya incorporan las autorizaciones y filtros de la matriz.
     *
     * @param  Collection<int, VisibleCell>  $cells
     * @return list<Measure>
     */
    public static function forControls(User $user, Collection $cells, string $date): array
    {
        $visible = $cells->where('applicable', true)->keyBy('id');
        if ($visible->isEmpty()) {
            return [];
        }

        $decisionIds = $visible->keys();
        $measures = ControlMeasure::query()
            ->whereDate('control_measures.created_at', '<=', $date)
            ->join('positions', 'positions.id', 'control_measures.owner_position_id')
            ->select(['control_measures.*', 'positions.name as owner'])
            ->withExists('runs')
            ->withCount('decisions')
            ->withWhereHas('decisions', fn ($query) => $query
                ->select('control_decisions.id', DB::raw('date(control_measure_decisions.linked_at) as linked_on'))
                ->whereIn('control_decisions.id', $decisionIds)
                ->where(fn ($q) => $q->whereNull('control_measure_decisions.linked_at')
                    ->orWhereDate('control_measure_decisions.linked_at', '<=', $date))
                ->orderBy('control_decisions.id'))
            ->latest('control_measures.id')
            ->get();

        if ($measures->isEmpty()) {
            return [];
        }

        $history = self::history($user, $date, $visible, $measures->modelKeys());
        $canManage = $date === today()->toDateString() && $user->allows('manage', 'control', null, null, 'frameworks.measure');

        return $measures->map(fn (ControlMeasure $measure) => self::present(
            $user,
            $measure,
            $visible,
            $history[$measure->id] ?? [],
            $canManage,
        ))->values()->all();
    }

    /**
     * @param  Collection<int, VisibleCell>  $visible
     * @param  list<int>  $measureIds
     * @return array<int, array<int, History>>
     */
    private static function history(User $user, string $date, Collection $visible, array $measureIds): array
    {
        $runs = ControlMeasureRun::query()
            ->whereIn('decision_id', $visible->keys())
            ->whereIn('measure_id', $measureIds)
            ->whereDate('control_measure_runs.created_at', '<=', $date)
            ->join('users as author', 'author.id', 'author_id')
            ->leftJoin('users as reviewer', 'reviewer.id', 'reviewer_id')
            ->latest('control_measure_runs.id')
            ->get(['control_measure_runs.*', 'author.name as author', 'reviewer.name as reviewer']);

        $files = DocumentPolicy::permitted($user, $runs->pluck('version_id'));
        $isToday = $date === today()->toDateString();
        $history = [];
        foreach ($runs as $run) {
            $measure = $run->measure_id;
            $decision = $run->decision_id;
            $cell = $visible->get($decision);
            $reviewed = $run->reviewed_at && $run->reviewed_at->toDateString() <= $date;
            if ($reviewed && $run->approved) {
                $latest = $history[$measure][$decision]['lastApproved'] ?? '';
                $history[$measure][$decision]['lastApproved'] = max($run->performed_on, $latest);
            }

            $history[$measure][$decision]['runs'][] = [
                'id' => $run->id,
                'performed_on' => $run->performed_on,
                'author' => $run->getAttribute('author'),
                'notes' => $run->notes,
                'results' => $run->results,
                'version_id' => isset($files[$run->version_id]) ? $run->version_id : null,
                'approved' => $reviewed ? $run->approved : null,
                'comment' => $reviewed ? $run->comment : null,
                'reviewed_on' => $reviewed ? $run->reviewed_at->toDateString() : null,
                'reviewer' => $reviewed ? $run->getAttribute('reviewer') : null,
                'can_review' => ! $reviewed
                    && $isToday
                    && $run->author_id !== $user->id
                    && $user->allows('manage', 'control', $cell['control_id'], $cell['company_id'], 'control.review'),
            ];
        }

        return $history;
    }

    /**
     * @param  Collection<int, VisibleCell>  $visible
     * @param  array<int, History>  $history
     * @return Measure
     */
    private static function present(
        User $user,
        ControlMeasure $measure,
        Collection $visible,
        array $history,
        bool $canManage,
    ): array {
        // Para editar se requiere acceso a todas las decisiones, incluso las que quedaron fuera del filtro.
        $editable = $canManage
            && ! $measure->getAttribute('runs_exists')
            && $measure->getAttribute('decisions_count') === $measure->decisions->count();

        $applications = [];
        foreach ($measure->decisions as $decision) {
            $cell = $visible->get($decision->id);
            $editable = $editable && $user->allows('manage', 'control', $cell['control_id'], $cell['company_id']);
            $entry = $history[$decision->id] ?? [];
            $linkedOn = $decision->getAttribute('linked_on');
            $applications[] = [
                'decision_id' => $decision->id,
                'linked_on' => $linkedOn,
                'runs' => $entry['runs'] ?? [],
                'next_due_on' => isset($entry['lastApproved'])
                    ? CarbonImmutable::parse($entry['lastApproved'])->addDays($measure->interval_days)->toDateString()
                    : max($measure->first_due_on, $linkedOn ?? $measure->first_due_on),
            ];
        }

        return [
            'id' => $measure->id,
            'name' => $measure->name,
            'owner' => $measure->getAttribute('owner'),
            'procedure' => $measure->procedure,
            'steps' => $measure->steps,
            'interval_days' => $measure->interval_days,
            'first_due_on' => $measure->first_due_on,
            'applications' => $applications,
            'editable' => $editable,
            'owner_position_id' => $editable ? $measure->owner_position_id : null,
        ];
    }
}
