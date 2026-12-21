<?php

namespace App\Risk\Queries;

use App\Models\User;
use App\Risk\Models\Topic;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Los acuerdos pertenecen al origen, pero cada empresa ve sus propias acciones.
 *
 * @phpstan-type Resolutions array<int, array<int, Collection<int, stdClass>>>
 */
final class ResolvedTopicQuery
{
    /**
     * @param  array<int, list<int>>  $companiesByControl
     * @return Resolutions
     */
    public static function forControls(User $actor, array $companiesByControl): array
    {
        if ($companiesByControl === []) {
            return [];
        }

        $topics = self::resolved()
            ->where('origin_type', 'control')
            ->whereIn('origin_id', array_keys($companiesByControl))
            ->addSelect('origin_id')
            ->get();
        $byControl = $topics->groupBy('origin_id');
        $visible = [];
        foreach ($byControl->keys() as $control) {
            foreach (array_unique($companiesByControl[$control]) as $company) {
                if ($actor->allows('view', 'control', $control, $company)) {
                    $visible[$control][] = $company;
                }
            }
        }

        if ($visible === []) {
            return [];
        }

        $permitted = $topics->filter(fn ($topic) => isset($visible[$topic->origin_id]));
        $actions = self::visibleActions($actor, $permitted, array_merge(...array_values($visible)));
        $result = [];
        foreach ($visible as $control => $companies) {
            foreach ($companies as $company) {
                $result[$control][$company] = self::withActions($byControl[$control], $actions[$company] ?? []);
            }
        }

        return $result;
    }

    /**
     * @param  'risk'|'action'|'finding'  $type
     * @return Collection<int, stdClass>
     */
    public static function forOrigin(User $actor, string $type, int $id, int $company): Collection
    {
        $topics = self::resolved()
            ->where(function (Builder $query) use ($type, $id) {
                $query->where(['origin_type' => $type, 'origin_id' => $id]);
                if ($type === 'risk') {
                    $decisions = DB::table('risk_decisions')->where('risk_id', $id)->select('topic_id');
                    $query->orWhereIn('id', $decisions);
                }
            })
            ->get();
        $actions = self::visibleActions($actor, $topics, [$company]);

        return self::withActions($topics, $actions[$company] ?? []);
    }

    private static function resolved(): Builder
    {
        return Topic::query()
            ->whereNotNull('resolved_at')
            ->select(['id', 'title', 'resolved_at', 'status', 'snapshot'])
            ->toBase();
    }

    /**
     * @param  Collection<int, stdClass>  $topics
     * @param  list<int>  $companies
     * @return array<int, array<int, list<stdClass>>>
     */
    private static function visibleActions(User $actor, Collection $topics, array $companies): array
    {
        if ($topics->isEmpty()) {
            return [];
        }

        $actions = RiskQuery::actions()
            ->join('action_origins as o', 'actions.id', 'o.action_id')
            ->where('o.origin_type', 'topic')
            ->whereIn('actions.company_id', array_unique($companies))
            ->whereIn('o.origin_id', $topics->pluck('id'))
            ->addSelect('o.origin_id')
            ->get();

        $visible = [];
        foreach ($actions as $action) {
            if ($actor->allows('view', 'actions', $action->id, $action->company_id)) {
                $visible[$action->company_id][$action->origin_id][] = $action;
            }
        }

        return $visible;
    }

    /**
     * @param  Collection<int, stdClass>  $topics
     * @param  array<int, list<stdClass>>  $actions
     * @return Collection<int, stdClass>
     */
    private static function withActions(Collection $topics, array $actions): Collection
    {
        return $topics->map(function (stdClass $topic) use ($actions) {
            $agreement = clone $topic;
            unset($agreement->origin_id);
            $agreement->snapshot = $topic->snapshot
                ? RiskQuery::committeeSummary(json_decode($topic->snapshot, true))
                : null;
            $agreement->actions = collect($actions[$topic->id] ?? []);

            return $agreement;
        });
    }
}
