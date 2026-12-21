<?php

namespace App\Workspace\Queries;

use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Risk\Queries\RiskAssessmentQuery;
use App\Support\Services\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DashboardQuery
{
    /** Los filtros recortan el detalle autorizado, nunca recalculan el denominador corporativo. */
    public function read(User $actor, Collection $companies, array $filters): array
    {
        $from = $filters['from'] ?? null;
        $until = $filters['until'] ?? today()->toDateString();
        $ids = $companies->when($filters['country'] ?? null, fn ($list, $val) => $list->where('country', $val))
            ->when($filters['company'] ?? null, fn ($list, $val) => $list->where('id', (int) $val))->pluck('id');
        $scope = (int) ($filters['scope'] ?? 0);
        [$rows, $verified] = Coverage::dashboard($actor, $until);
        $matrix = collect($rows);
        $scopes = $matrix->pluck('cells')->flatten(1)->filter(fn ($c) => $companies->contains('id', $c['company_id']))
            ->mapWithKeys(fn ($c) => [$c['scope_id'] => [
                'company' => $c['company_id'], 'name' => $c['company'].' · '.$c['service'],
            ]]);
        if ($scope) {
            abort_unless($scopes->has($scope) && $ids->contains($scopes[$scope]['company']), 403);
            $ids = $ids->intersect(DB::table('control_scopes')->where('id', $scope)->pluck('company_id'));
        }
        $controls = [];
        foreach ($matrix as $control) {
            $cells = [];
            foreach ($control['cells'] as $c) {
                if (! $ids->contains($c['company_id']) || ($scope && $scope !== $c['scope_id'])) {
                    continue;
                }
                $history = collect($c['history'])->filter(fn ($a) => ! $from || substr((string) $a['created_at'], 0, 10) >= $from)
                    ->map(fn ($a) => ['date' => substr($a['created_at'], 0, 10), 'level' => $a['current_level'], 'implemented' => $a['implemented']])->values();
                $cells[] = [
                    'company' => $c['company'], 'service' => $c['service'], 'implemented' => $c['implemented'],
                    'applicable' => $c['applicable'], 'verified' => $c['verified'], 'history' => $history,
                    'current' => $c['current_level'], 'projected' => $c['history'][0]['projected_level'] ?? null,
                    'target' => $c['target_level'],
                ];
            }
            if ($cells) {
                $controls[] = array_merge(array_diff_key($control, ['cells' => true]), ['cells' => $cells]);
            }
        }

        $risks = [];
        $riskQuery = Scope::restrict(DB::table('risks'), $actor, 'risks', 'risks.id', 'risks.company_id')
            ->whereIn('company_id', $ids)
            ->when($scope, fn ($query) => $query->whereIn('risks.id', DB::table('risk_controls')->whereIn('control_id', array_column($controls, 'id'))->select('risk_id')))
            ->where(fn ($query) => $query->whereNull('created_at')->orWhereDate('created_at', '<=', $until));
        $riskRows = RiskAssessmentQuery::at($riskQuery, $until)->orderBy('risks.id')->get();
        foreach ($riskRows as $risk) {
            $inherent = RiskAssessmentQuery::point($risk->initial, $risk->method);
            $residual = RiskAssessmentQuery::point($risk->remaining, $risk->method);
            $pending = false;
            foreach (array_keys($residual['support'] ?? []) as $controlId) {
                if (! ($verified[$risk->company_id][$controlId] ?? false)) {
                    $pending = true;
                    break;
                }
            }
            $risks[] = [
                'id' => $risk->id, 'name' => $risk->name, 'method' => $risk->method,
                'inherent' => RiskAssessmentQuery::coordinates($inherent),
                'score' => $residual['score'] ?? null, 'scale' => $residual['scale'] ?? null,
                'maximum' => $residual['maximum'] ?? null, 'likelihood' => $residual['likelihood'] ?? null,
                'impact' => $residual['impact'] ?? null, 'date' => $residual['date'] ?? null, 'pending' => $pending,
                'critical' => $residual && isset($filters['critical']) ? (int) $filters['critical'] * $residual['maximum'] <= $residual['score'] * 100 : null,
            ];
        }
        $risks = collect($risks)->sortByDesc(fn ($r) => $r['score'] !== null && $r['maximum'] ? $r['score'] / $r['maximum'] : -1)->values();

        $records = [];
        foreach (['incidents', 'findings', 'actions'] as $table) {
            $date = match ($table) {
                'actions' => 'due_on','incidents' => 'occurred_at',default => 'created_at'
            };
            $query = DB::table($table)->whereIn('company_id', $ids);
            if ($scope) {
                $riskIds = $risks->pluck('id');
                $actions = DB::table('action_origins')->where('origin_type', 'risk')->whereIn('origin_id', $riskIds)->select('action_id');
                $query->whereIn('id', match ($table) {
                    'incidents' => DB::table('incident_risks')->whereIn('risk_id', $riskIds)->select('incident_id'),
                    'actions' => $actions,
                    'findings' => DB::table('action_origins')->where('origin_type', 'finding')->whereIn('action_id', $actions)->select('origin_id')
                });
            }
            if ($from) {
                $query->whereDate($date, '>=', $from);
            }
            if (isset($filters['until']) || $table !== 'actions') {
                $query->whereDate($date, '<=', $until);
            }
            Scope::restrict($query, $actor, $table === 'findings' ? 'audits' : $table,
                $table === 'findings' ? 'findings.audit_id' : "$table.id", "$table.company_id");
            $records[$table] = $query->orderByDesc($date)->get()
                ->map(fn ($row) => ['id' => $row->audit_id ?? $row->id, 'name' => $row->name, 'status' => $row->status ?? null, 'date' => substr((string) $row->{$date}, 0, 10), 'progress' => $row->progress ?? null])->values();
        }
        $commitments = DB::table('action_commitments as c')->join('actions as a', 'a.id', 'c.action_id')
            ->whereIn('a.company_id', $ids)->where('a.progress', '<', 100)
            ->when($scope, fn ($q) => $q->whereIn('a.id', DB::table('action_origins')->where('origin_type', 'risk')->whereIn('origin_id', $risks->pluck('id'))->select('action_id')))
            ->when($from, fn ($q) => $q->where('c.due_on', '>=', $from))
            ->when(isset($filters['until']), fn ($q) => $q->where('c.due_on', '<=', $until))
            ->orderBy('c.due_on');
        Scope::restrict($commitments, $actor, 'actions', 'a.id', 'a.company_id');
        Scope::restrict($commitments, $actor, 'diligence', null, 'a.company_id');
        $commitments = $commitments->get(['c.id', 'c.action_id', 'c.recipient', 'c.due_on', 'a.name', 'a.due_on as internal', 'a.company_id'])
            ->map(fn ($r) => [...(array) $r, 'overdue' => $r->due_on < today()->toDateString()])->values();
        $indicators = DB::table('indicators')->whereIn('company_id', $ids)->orderBy('name')
            ->select(['id', 'company_id', 'name', 'kind', 'unit', 'objective', 'threshold', 'direction'])
            ->selectRaw('exists (select 1 from measurements m where m.indicator_id = indicators.id) as has_measurements')->get();
        $measurements = DB::table('measurements')->whereIn('indicator_id', $indicators->pluck('id'))
            ->when($from, fn ($q) => $q->where('period', '>=', $from))->where('period', '<=', $until)
            ->orderByDesc('period')->get(['value', 'period', 'indicator_id'])->groupBy('indicator_id');
        $editable = Scope::companies($actor, 'dashboard', 'manage')->pluck('id')->intersect($ids)->values();
        foreach ($indicators as $indicator) {
            $indicator->history = $measurements->get($indicator->id, collect());
            $indicator->editable = $editable->containsStrict($indicator->company_id);
        }
        Audit::record('dashboard.read', 'dashboard', 'executive', $filters);

        $today = today()->toDateString();

        return compact('today', 'controls', 'risks', 'records', 'commitments', 'indicators', 'editable', 'scopes');
    }
}
