<?php

namespace App\Risk\Queries;

use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Risk\Models\Risk;
use App\Risk\Models\RiskCycle;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type CycleSnapshot from RiskCycle
 * @phpstan-import-type CycleRow from RiskCycle
 */
final class RiskCycleQuery
{
    private const FIELDS = ['id', 'company_id', 'method', 'name', 'starts_on', 'ends_on', 'review_on', 'threshold', 'criteria', 'created_by', 'closed_by', 'closed_at'];

    /**
     * @return array{
     *     cycles: Collection<int, covariant array{id: int, name: string, company: string, method: string, ...}>,
     *     options: Collection<int, covariant array{id: int, name: string, company: string, company_id: int, method: string}>,
     *     template: array{company_id: int, method: string, threshold: int, criteria: string, risk_ids: Collection<int, int>}|null,
     *     today: string
     * }
     */
    public function index(User $actor, ?int $repeat): array
    {
        $companies = Scope::restrict(DB::table('companies'), $actor, 'risks', null, 'companies.id')->orderBy('name')->pluck('name', 'id');
        $managed = $companies->filter(fn ($name, $id) => $actor->allows('manage', 'risks', null, $id, 'risks.cycle'));
        $cycles = RiskCycle::whereIn('company_id', $companies->keys())
            ->select(['id', 'name', 'company_id', 'starts_on', 'ends_on', 'method', 'review_on', 'closed_at'])
            ->selectRaw("snapshot->>'company' as historical_company")
            ->withCount('risks')->orderByRaw('closed_at IS NULL DESC')->orderBy('review_on')->orderByDesc('id')
            ->get()->map(fn ($cycle) => [
                ...$cycle->only('id', 'name', 'method', 'starts_on', 'ends_on', 'review_on', 'closed_at', 'risks_count'),
                'company' => $cycle->historical_company ?? $companies[$cycle->company_id],
            ]);
        $options = Risk::whereIn('company_id', $managed->keys())->orderBy('name')
            ->get(['id', 'company_id', 'method', 'name'])->map(fn ($risk) => [
                ...$risk->only('id', 'company_id', 'method', 'name'), 'company' => $managed[$risk->company_id],
            ]);
        $template = null;
        if ($repeat) {
            $source = $this->authorized($actor, $repeat);
            abort_unless($actor->allows('manage', 'risks', null, $source->company_id, 'risks.cycle'), 403);
            $template = $source->only('company_id', 'method', 'threshold', 'criteria') + [
                'risk_ids' => $source->risks()->pluck('risks.id'),
            ];
        }

        return compact('cycles', 'options', 'template') + ['today' => today()->toDateString()];
    }

    /** Un permiso sobre un solo escenario no autoriza a ver el conjunto de la empresa. */
    public function authorized(User $actor, int $id, bool $write = false, ?int $risk = null): RiskCycle
    {
        $cycle = RiskCycle::query()->when($write, fn ($q) => $q->lockForUpdate())->find($id);
        abort_unless($cycle && $actor->allows('view', 'risks', null, $cycle->company_id), 403);
        if ($write) {
            abort_unless($actor->allows('manage', 'risks', $risk, $cycle->company_id, $risk ? 'risks.treat' : 'risks.cycle'), 403);
        }
        $ids = DB::table('risk_cycle_items')->where('cycle_id', $id)->pluck('risk_id');
        $valid = Risk::whereIn('id', $ids)->where('company_id', $cycle->company_id)->where('method', $cycle->method)
            ->orderBy('id')->when($write, fn ($q) => $q->lockForUpdate())->pluck('id');
        abort_if($ids->isEmpty() || $valid->count() !== $ids->count(), 403);

        return $cycle;
    }

    /** @return array{cycle: array{id: int, company: string, name: string, ...}, rows: list<CycleRow>, manage: bool} */
    public function detail(User $actor, int $id): array
    {
        $cycle = $this->authorized($actor, $id);
        $cut = $cycle->snapshot ?? $this->cut($cycle);

        return [
            'cycle' => $cycle->only(self::FIELDS) + ['company' => $cut['company']],
            'rows' => $cut['rows'],
            'manage' => $actor->allows('manage', 'risks', null, $cycle->company_id, 'risks.cycle'),
            'treat' => $actor->allows('manage', 'risks', null, $cycle->company_id, 'risks.treat'),
            'accept' => $actor->allows('manage', 'risks', null, $cycle->company_id, 'risks.accept'),
        ];
    }

    /** @return CycleSnapshot */
    public function cut(RiskCycle $cycle): array
    {
        return [
            'company' => DB::table('companies')->where('id', $cycle->company_id)->value('name'),
            'rows' => $this->rows($cycle),
        ];
    }

    /** @return list<CycleRow> */
    public function rows(RiskCycle $cycle, ?int $risk = null): array
    {
        $today = today()->toDateString();
        $risks = DB::table('risks')->join('risk_cycle_items as item', 'item.risk_id', 'risks.id')
            ->leftJoin('positions', 'positions.id', 'risks.owner_position_id')
            ->where('item.cycle_id', $cycle->id)->when($risk !== null, fn ($q) => $q->where('risks.id', $risk));
        $items = RiskAssessmentQuery::at($risks, min($today, $cycle->ends_on), $cycle->starts_on)
            ->addSelect(['item.inherent_id', 'item.residual_id', 'item.strategy', 'item.justification', 'item.reviewed_by', 'item.reviewed_at', 'positions.name as owner'])
            ->orderBy('risks.name')->orderBy('risks.id')->get();
        $verification = [];
        $rows = [];
        foreach ($items as $item) {
            $inherent = RiskAssessmentQuery::point($item->initial, $cycle->method);
            $residual = RiskAssessmentQuery::point($item->remaining, $cycle->method);
            $pending = false;
            foreach (array_keys($residual['support'] ?? []) as $control) {
                $verification[$control] ??= (bool) Coverage::versions((int) $control, $cycle->company_id, $today);
                if (! $verification[$control]) {
                    $pending = true;
                    break;
                }
            }
            $ready = $inherent && $residual && ! $pending
                && [$residual['date'], $residual['id']] > [$inherent['date'], $inherent['id']]
                && ($cycle->method === 'simple' || $residual['baseline_id'] === $inherent['id']);
            $reviewed = $ready && $item->inherent_id === $inherent['id'] && $item->residual_id === $residual['id'];
            $rows[] = [
                'id' => $item->id, 'name' => $item->name, 'owner' => $item->owner ?? 'Cargo pendiente',
                'inherent' => $inherent ? ['id' => $inherent['id']] + RiskAssessmentQuery::coordinates($inherent) : null,
                'residual' => $residual ? ['id' => $residual['id']] + RiskAssessmentQuery::coordinates($residual) : null,
                'pending' => $pending, 'ready' => $ready, 'reviewed' => $reviewed,
                'above' => $residual && $residual['score'] * 100 > $residual['maximum'] * $cycle->threshold,
                'strategy' => $item->strategy, 'justification' => $item->justification,
                'reviewed_by' => $item->reviewed_by, 'reviewed_at' => $item->reviewed_at,
            ];
        }

        return $rows;
    }
}
