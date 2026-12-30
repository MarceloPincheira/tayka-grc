<?php

namespace App\Workspace\Queries;

use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Risk\Models\Risk;
use App\Risk\Queries\RiskAssessmentQuery;
use App\Support\Services\Audit;
use App\Workspace\Models\Indicator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type ControlRow from Coverage
 * @phpstan-import-type VisibleCell from Coverage
 * @phpstan-import-type Verification from Coverage
 *
 * @phpstan-type Filters array{
 *     from?: ?string, until?: ?string, country?: ?string,
 *     company?: int|numeric-string|null, scope?: int|numeric-string|null, critical?: int|numeric-string|null
 * }
 * @phpstan-type RiskSummary array{
 *     id: int, name: string, pending: bool, score: int|float|null, maximum: ?int, ...
 * }
 * @phpstan-type Records array<string, Collection<int, covariant array{id: int, name: string, date: string, ...}>>
 * @phpstan-type Commitments Collection<int, covariant array{overdue: bool, ...}>
 */
final class DashboardQuery
{
    /**
     * Los filtros recortan el detalle autorizado, nunca recalculan el denominador corporativo.
     *
     * @param  Collection<int, \stdClass>  $companies
     * @param  Filters  $filters
     * @return array{
     *     today: string, controls: list<array<string, mixed>>,
     *     risks: Collection<int, covariant RiskSummary>, records: Records, commitments: Commitments,
     *     indicators: Collection<int, Indicator>, editable: Collection<int, covariant int>,
     *     indicatorMetrics: list<array{key: string, label: string, description: string, unit: string, companies: list<int>}>,
     *     scopes: Collection<array-key, covariant array{company: int, name: string, from: string, until: string}>
     * }
     */
    public function read(User $actor, Collection $companies, array $filters): array
    {
        $today = today()->toDateString();
        $from = $filters['from'] ?? null;
        $until = $filters['until'] ?? $today;
        $scope = (int) ($filters['scope'] ?? 0);
        [$rows, $verification] = Coverage::dashboard($actor, $until);

        $scopes = Coverage::visibleCells($rows)
            ->filter(fn ($cell) => $companies->contains('id', $cell['company_id']))
            ->groupBy('scope_id')
            ->map(function (Collection $cells) {
                $cell = $cells->first();

                return [
                    'company' => $cell['company_id'],
                    'name' => $cell['company'].' · '.$cell['service'],
                    'from' => max($cell['period_from'], substr((string) $cells->min('created_at'), 0, 10)),
                    'until' => $cell['period_until'],
                ];
            });
        $companyIds = $companies
            ->when($filters['country'] ?? null, fn ($list, $country) => $list->where('country', $country))
            ->when($filters['company'] ?? null, fn ($list, $company) => $list->where('id', (int) $company))
            ->pluck('id');
        if ($scope) {
            abort_unless($scopes->has($scope) && $companyIds->contains($scopes[$scope]['company']), 403);
            $companyIds = $companyIds->intersect([$scopes[$scope]['company']]);
        }

        $controls = $this->controls($rows, $companyIds, $scope, $from);
        $controlIds = $scope ? array_column($controls, 'id') : null;
        $critical = isset($filters['critical']) ? (int) $filters['critical'] : null;
        $risks = $this->risks($actor, $companyIds, $controlIds, $until, $critical, $verification);
        $riskIds = $scope ? $risks->pluck('id') : null;
        $records = $this->records($actor, $companyIds, $riskIds, $filters);
        $commitments = $this->commitments($actor, $companyIds, $riskIds, $filters);
        $editable = Scope::companies($actor, 'dashboard', 'manage', 'indicators.create')->pluck('id')->intersect($companyIds)->values();
        $metricCompanies = [];
        $indicatorMetrics = [];
        foreach (IndicatorMetric::cases() as $metric) {
            $allowed = $metric->authorizedCompanies($actor, $companyIds->values()->all());
            $metricCompanies[$metric->value] = $allowed;
            $indicatorMetrics[] = $metric->describe() + ['companies' => $editable->intersect($allowed)->values()->all()];
        }
        $updates = Scope::companies($actor, 'dashboard', 'manage', 'indicators.update')->pluck('id');
        $measurements = Scope::companies($actor, 'dashboard', 'manage', 'indicators.measure')->pluck('id');
        $indicators = $this->indicators($companyIds->intersect(Scope::companies($actor, 'dashboard', 'view', 'indicators.view')->pluck('id'))->values(), $updates, $measurements, $metricCompanies, $from, $until);

        Audit::record('dashboard.read', 'dashboard', 'executive', $filters);

        return compact('today', 'controls', 'risks', 'records', 'commitments', 'indicators', 'indicatorMetrics', 'editable', 'scopes');
    }

    /**
     * @param  list<ControlRow>  $rows
     * @param  Collection<int, int>  $companyIds
     * @return list<array{id: int, ...}>
     */
    private function controls(array $rows, Collection $companyIds, int $scope, ?string $from): array
    {
        $controls = [];
        foreach ($rows as $control) {
            $cells = [];
            foreach ($control['cells'] as $cell) {
                if (! $companyIds->contains($cell['company_id']) || ($scope && $scope !== $cell['scope_id'])) {
                    continue;
                }
                $cells[] = $this->controlCell($cell, $from);
            }
            if ($cells) {
                $controls[] = [...$control, 'cells' => $cells];
            }
        }

        return $controls;
    }

    /**
     * @param  VisibleCell  $cell
     * @return array<string, mixed>
     */
    private function controlCell(array $cell, ?string $from): array
    {
        $history = collect($cell['history'])
            ->filter(fn ($item) => ! $from || substr($item['created_at'], 0, 10) >= $from)
            ->map(fn ($item) => [
                'date' => substr($item['created_at'], 0, 10),
                'level' => $item['current_level'],
                'implemented' => $item['implemented'],
            ])->values();

        return [
            'company' => $cell['company'],
            'service' => $cell['service'],
            'implemented' => $cell['implemented'],
            'applicable' => $cell['applicable'],
            'verified' => $cell['verified'],
            'history' => $history,
            'current' => $cell['current_level'],
            'projected' => $cell['history'][0]['projected_level'] ?? null,
            'target' => $cell['target_level'],
        ];
    }

    /**
     * @param  Collection<int, int>  $companyIds
     * @param  list<int>|null  $controlIds
     * @param  Verification  $verification
     * @return Collection<int, covariant RiskSummary>
     */
    private function risks(
        User $actor,
        Collection $companyIds,
        ?array $controlIds,
        string $until,
        ?int $critical,
        array $verification,
    ): Collection {
        $query = Scope::restrict(Risk::query()->toBase(), $actor, 'risks', 'risks.id', 'risks.company_id')
            ->whereIn('company_id', $companyIds)
            ->where(fn ($query) => $query->whereNull('created_at')->orWhereDate('created_at', '<=', $until));
        if ($controlIds !== null) {
            $linked = DB::table('risk_controls')->whereIn('control_id', $controlIds)->select('risk_id');
            $query->whereIn('risks.id', $linked);
        }

        return RiskAssessmentQuery::at($query, $until)
            ->orderBy('risks.id')
            ->get()
            ->map(fn ($risk) => $this->riskSummary($risk, $verification[$risk->company_id] ?? [], $critical))
            ->sortByDesc(fn ($risk) => $risk['score'] !== null && $risk['maximum']
                ? $risk['score'] / $risk['maximum']
                : -1)
            ->values();
    }

    /**
     * @param  array<int, bool>  $verification
     * @return RiskSummary
     */
    private function riskSummary(object $risk, array $verification, ?int $threshold): array
    {
        $inherent = RiskAssessmentQuery::point($risk->initial, $risk->method);
        $residual = RiskAssessmentQuery::point($risk->remaining, $risk->method);
        $support = array_keys($residual['support'] ?? []);
        $pending = array_any($support, fn ($id) => ! ($verification[$id] ?? false));

        $critical = null;
        if ($residual && $threshold !== null) {
            $critical = $threshold * $residual['maximum'] <= $residual['score'] * 100;
        }

        return [
            'id' => $risk->id,
            'name' => $risk->name,
            'method' => $risk->method,
            'inherent' => RiskAssessmentQuery::coordinates($inherent),
            'score' => $residual['score'] ?? null,
            'scale' => $residual['scale'] ?? null,
            'maximum' => $residual['maximum'] ?? null,
            'likelihood' => $residual['likelihood'] ?? null,
            'impact' => $residual['impact'] ?? null,
            'date' => $residual['date'] ?? null,
            'pending' => $pending,
            'critical' => $critical,
        ];
    }

    /**
     * @param  Collection<int, int>  $companyIds
     * @param  Collection<int, int>|null  $riskIds
     * @param  Filters  $filters
     * @return Records
     */
    private function records(User $actor, Collection $companyIds, ?Collection $riskIds, array $filters): array
    {
        $records = [];
        $dates = ['incidents' => 'occurred_at', 'findings' => 'created_at', 'actions' => 'due_on'];
        foreach ($dates as $table => $date) {
            $query = DB::table($table)->whereIn('company_id', $companyIds);
            if ($riskIds !== null) {
                $query->whereIn('id', $this->linkedRecords($table, $riskIds));
            }
            if (isset($filters['from'])) {
                $query->whereDate($date, '>=', $filters['from']);
            }
            // Las acciones futuras aparecen hasta que se elige un límite superior.
            if (isset($filters['until']) || $table !== 'actions') {
                $query->whereDate($date, '<=', $filters['until'] ?? today()->toDateString());
            }
            if ($table === 'actions' && isset($filters['until'])) {
                $this->registeredBy($query, 'actions.created_at', $filters['until']);
            }

            $resource = $table === 'findings' ? 'audits' : $table;
            $recordId = $table === 'findings' ? 'findings.audit_id' : "$table.id";
            Scope::restrict($query, $actor, $resource, $recordId, "$table.company_id");

            $records[$table] = $query->orderByDesc($date)->get()->map(fn ($row) => [
                'id' => $row->audit_id ?? $row->id,
                'url' => match ($table) {
                    'findings' => "/auditorias?id=$row->audit_id#hallazgo-$row->id",
                    'incidents' => "/incidentes?id=$row->id",
                    'actions' => "/acciones?id=$row->id",
                },
                'name' => $row->name,
                'status' => $row->status ?? null,
                'date' => substr((string) $row->{$date}, 0, 10),
                'progress' => $row->progress ?? null,
            ])->values();
        }

        return $records;
    }

    private function registeredBy(Builder $query, string $column, string $until): void
    {
        // Las altas antiguas sin marca de creación conservan su fecha de vencimiento como referencia.
        $query->where(fn (Builder $dates) => $dates->whereNull($column)->orWhereDate($column, '<=', $until));
    }

    /** @param Collection<int, int> $riskIds */
    private function linkedRecords(string $table, Collection $riskIds): Builder
    {
        if ($table === 'incidents') {
            return DB::table('incident_risks')->whereIn('risk_id', $riskIds)->select('incident_id');
        }

        $actions = DB::table('action_origins')
            ->where('origin_type', 'risk')
            ->whereIn('origin_id', $riskIds)
            ->select('action_id');
        if ($table === 'actions') {
            return $actions;
        }

        return DB::table('action_origins')
            ->where('origin_type', 'finding')
            ->whereIn('action_id', $actions)
            ->select('origin_id');
    }

    /**
     * @param  Collection<int, int>  $companyIds
     * @param  Collection<int, int>|null  $riskIds
     * @param  Filters  $filters
     * @return Commitments
     */
    private function commitments(User $actor, Collection $companyIds, ?Collection $riskIds, array $filters): Collection
    {
        $cutoff = $filters['until'] ?? today()->toDateString();
        $query = DB::table('action_commitments as c')
            ->join('actions as a', 'a.id', 'c.action_id')
            ->whereIn('a.company_id', $companyIds)
            ->where('a.progress', '<', 100)
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('c.due_on', '>=', $from))
            ->when($filters['until'] ?? null, fn ($query, $until) => $query->where('c.due_on', '<=', $until))
            ->orderBy('c.due_on');
        if (isset($filters['until'])) {
            $this->registeredBy($query, 'a.created_at', $cutoff);
            $this->registeredBy($query, 'c.created_at', $cutoff);
        }
        if ($riskIds !== null) {
            $query->whereIn('a.id', $this->linkedRecords('actions', $riskIds));
        }
        Scope::restrict($query, $actor, 'actions', 'a.id', 'a.company_id');
        Scope::restrict($query, $actor, 'diligence', null, 'a.company_id');

        return $query->get([
            'c.id', 'c.action_id', 'c.recipient', 'c.due_on', 'a.name', 'a.due_on as internal', 'a.company_id',
        ])->map(fn ($row) => [...(array) $row, 'overdue' => $row->due_on < $cutoff])->values();
    }

    /**
     * @param  Collection<int, int>  $companyIds
     * @param  Collection<int, int>  $measurements
     * @param  Collection<int, int>  $editable
     * @param  array<string, list<int>>  $metricCompanies
     * @return Collection<int, Indicator>
     */
    private function indicators(Collection $companyIds, Collection $editable, Collection $measurements, array $metricCompanies, ?string $from, string $until): Collection
    {
        return Indicator::whereIn('company_id', $companyIds)
            ->orderBy('name')->orderBy('id')
            ->select(['id', 'company_id', 'name', 'kind', 'unit', 'objective', 'threshold', 'direction', 'metric'])
            ->withExists('history as has_measurements')
            ->with(['history' => fn ($query) => $query
                ->select(['id', 'value', 'period', 'indicator_id', 'metric', 'period_from'])
                ->when($from, fn ($query) => $query->where('period', '>=', $from))
                ->where('period', '<=', $until)
                ->orderByDesc('period'),
            ])
            ->get()
            ->each(function (Indicator $item) use ($editable, $measurements, $metricCompanies) {
                $canEdit = $editable->containsStrict($item->company_id);
                $canViewSource = in_array($item->company_id, $metricCompanies[$item->metric] ?? [], true);
                $item->setAttribute('editable', $canEdit);
                $item->setAttribute('can_view_source', $canViewSource);
                $item->setAttribute('can_measure', $measurements->containsStrict($item->company_id));
                $item->setAttribute('can_calculate', $measurements->containsStrict($item->company_id) && $canViewSource);
            });
    }
}
