<?php

namespace App\Risk\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Risk\Models\Risk;
use App\Risk\Policies\AuditReaderPolicy;
use App\Risk\Policies\RiskPolicy;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type AssessmentSnapshot array{
 *     id: int, score: int|float, scale: int, likelihood: int, impact: int, assessed_on: string,
 *     support: array<int, list<int>>, factors: array<string, int|string>|null, baseline_id: int|null
 * }
 * @phpstan-type RiskSnapshot array{
 *     id: int, name: string, method: string, pending: bool, owner_position_id: int|null, owner: string,
 *     inherent: AssessmentSnapshot|null, residual: AssessmentSnapshot|null
 * }
 * @phpstan-type PendingControls array<int, array{scope_id: ?int, as_of: ?string}>
 */
final class RiskQuery
{
    private const SCORE = ['a.id', 'a.score', 'a.scale', 'a.likelihood', 'a.impact', 'a.assessed_on', 'a.support', 'a.factors', 'a.baseline_id'];

    public function __construct(private RiskPolicy $policy) {}

    /**
     * El riesgo pertenece a una empresa y se vincula al control, no a un servicio específico.
     *
     * @param  list<int>  $decisions
     * @return array<int, list<array{id: int, name: string}>>
     */
    public static function byDecision(User $actor, array $decisions): array
    {
        if ($decisions === []) {
            return [];
        }
        $query = DB::table('control_decisions as d')
            ->join('control_scopes as s', 's.id', 'd.scope_id')
            ->join('risk_controls as rc', 'rc.control_id', 'd.control_id')
            ->join('risks as r', 'r.id', 'rc.risk_id')
            ->whereColumn('r.company_id', 's.company_id')
            ->whereIntegerInRaw('d.id', $decisions);
        foreach (['control' => 'd.control_id', 'risks' => 'r.id'] as $resource => $key) {
            if (! $actor->allows('view', $resource)) {
                $query->whereExists(AccessPolicy::scopedGrants($actor, 'view', $resource, $key, 'r.company_id'));
            }
        }
        $result = [];
        foreach ($query->orderBy('r.id')->get(['d.id as decision_id', 'r.id', 'r.name']) as $risk) {
            $result[$risk->decision_id][] = ['id' => $risk->id, 'name' => $risk->name];
        }

        return $result;
    }

    private static function decodeAssessment(object $row): void
    {
        $row->support = json_decode($row->support, true);
        $row->factors = $row->factors === null ? null : json_decode($row->factors, true);
    }

    /**
     * El último residual se ordena por fecha evaluada. La vigencia de sus respaldos se consulta por separado.
     *
     * @return RiskSnapshot
     */
    public static function snapshot(int $riskId): array
    {
        return self::withVerification($riskId)[0];
    }

    /**
     * El detalle se filtra para cada lector y queda fuera del corte que conserva el comité.
     *
     * @return array{RiskSnapshot, PendingControls}
     */
    private static function withVerification(int $riskId): array
    {
        $risk = Risk::with('ownerPosition:id,name')->findOrFail($riskId, ['id', 'name', 'method', 'company_id', 'owner_position_id']);
        $current = [
            'id' => $risk->id, 'name' => $risk->name, 'method' => $risk->method, 'pending' => false,
            'owner_position_id' => $risk->owner_position_id,
            'owner' => $risk->ownerPosition->name ?? 'Cargo pendiente',
        ];
        foreach (['inherente' => 'inherent', 'residual' => 'residual'] as $kind => $key) {
            $row = DB::table('risk_assessments as a')->where(['risk_id' => $riskId, 'kind' => $kind])
                ->orderByDesc('assessed_on')->orderByDesc('id')->first(self::SCORE);
            $current[$key] = null;
            if ($row) {
                self::decodeAssessment($row);
                $current[$key] = (array) $row;
            }
        }
        $pending = self::pendingControls($risk->company_id, $current['residual']);
        $current['pending'] = $pending !== [];

        return [$current, $pending];
    }

    /**
     * @param  AssessmentSnapshot|null  $residual
     * @return PendingControls
     */
    private static function pendingControls(int $company, ?array $residual): array
    {
        if (! $residual || ! $residual['support']) {
            return [];
        }

        $controls = array_keys($residual['support']);
        $today = today()->toDateString();
        $decisions = Coverage::onDate($today)
            ->where('s.company_id', $company)->where('d.applicable', true)
            ->whereIntegerInRaw('d.control_id', $controls);
        $groups = Coverage::states($decisions, $today)->groupBy('control_id');
        $pending = [];
        foreach ($controls as $control) {
            $cells = $groups->get($control);
            if (! $cells) {
                // Sin aplicación actual, la ficha se consulta en la fecha del residual.
                $pending[$control] = ['scope_id' => null, 'as_of' => $residual['assessed_on']];

                continue;
            }
            $gaps = $cells->where('verified', false);
            if ($gaps->isNotEmpty()) {
                $pending[$control] = ['scope_id' => $gaps->count() === 1 ? $gaps->first()->scope_id : null, 'as_of' => null];
            }
        }

        return $pending;
    }

    /**
     * La comparación del comité conserva el cargo y la evaluación, sin referencias documentales.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    public static function committeeSummary(array $snapshot): array
    {
        unset($snapshot['inherent']['support'], $snapshot['residual']['support'], $snapshot['owner_id']);
        $snapshot['method'] ??= 'simple';
        foreach (['inherent', 'residual'] as $phase) {
            if (isset($snapshot[$phase])) {
                $snapshot[$phase] += ['factors' => null, 'baseline_id' => null];
            }
        }

        return $snapshot;
    }

    /** Campos públicos compartidos por el plan, sus vínculos y el comité. */
    public static function actions(): Builder
    {
        return DB::table('actions')->leftJoin('positions as p', 'p.id', 'actions.owner_position_id')
            ->select('actions.id', 'actions.company_id', 'actions.name', 'actions.progress', 'actions.due_on')
            ->selectRaw("coalesce(p.name, 'Cargo pendiente') as owner");
    }

    /** @return Collection<int, \stdClass> */
    private function linkedActions(User $user, string $type, int $id): Collection
    {
        return self::actions()->join('action_origins as o', 'o.action_id', 'actions.id')
            ->where(['o.origin_type' => $type, 'o.origin_id' => $id])->addSelect('o.effect')->get()
            ->filter(fn ($a) => $this->policy->view($user, 'actions', $a))->values();
    }

    /** @return Collection<int, \stdClass> */
    public static function controlTopics(User $user, int $control, int $company): Collection
    {
        $topics = ResolvedTopicQuery::forControls($user, [$control => [$company]]);

        return $topics[$control][$company] ?? collect();
    }

    /**
     * Consulta cada operación una vez y aplica su alcance a las filas visibles.
     *
     * @return Closure(object): array<string, bool>
     */
    private static function capabilities(User $user, string $resource): Closure
    {
        $operations = match ($resource) {
            'actions' => ['progress', 'update', 'proof', 'close', 'link', 'file'],
            'risks' => ['assess', 'simulate', 'update', 'accept', 'exception'],
            'audits' => ['finding', 'update', 'close'],
            'incidents' => ['update', 'link', 'close'],
            default => abort(404),
        };
        $scopes = [];
        if (! $user->allows('manage', $resource)) {
            foreach ($operations as $operation) {
                $scopes[$operation] = AccessPolicy::grants($user, $operation === 'file' ? 'view' : 'manage', $resource, "$resource.$operation")
                    ->get(['company_id', 'resource_id']);
            }
        }

        return static function (object $row) use ($operations, $scopes): array {
            $allowed = [];
            foreach ($operations as $operation) {
                $allowed[$operation] = ! $scopes || $scopes[$operation]->contains(fn ($scope) => ($scope->company_id === null || $scope->company_id === $row->company_id)
                    && ($scope->resource_id === null || $scope->resource_id === $row->id));
            }

            return $allowed;
        };
    }

    /**
     * @param  array<string, bool>  $can
     * @return array<string, mixed>
     */
    private function detail(User $user, string $resource, object $row, array $can): array
    {
        $id = $row->id;
        if ($resource === 'audits') {
            if ($row->closed_at) {
                $can = array_fill_keys(array_keys($can), false);
            }
            $today = today()->toDateString();
            $can['close'] = $can['close'] && $row->starts_on <= $today && $row->ends_on >= $today;
            unset($row->closed_by);
        }
        $row->can = $can;
        $row->manage = match ($resource) {
            'actions' => ($row->progress < 100 || $can['close']) && ($can['progress'] || $can['update'] || $can['proof']),
            'risks' => $can['assess'] || $can['simulate'],
            'audits' => $can['finding'],
            default => $can['update'] && ($row->status !== 'cerrado' || $can['close']),
        };
        $row->actionable = $user->allows('manage', 'actions', null, $row->company_id, 'actions.create')
            && $user->allows('manage', 'actions', null, $row->company_id, 'actions.link');
        $row->company = DB::table('companies')->where('id', $row->company_id)->value('name');
        if (isset($row->versions)) {
            $row->versions = json_decode($row->versions, true);
        }
        if ($resource === 'risks') {
            $row->history = DB::table('risk_assessments as a')->join('users as u', 'u.id', 'a.user_id')->where('risk_id', $id)
                ->where(fn ($q) => $q->where('a.kind', '!=', 'simulacion')->orWhere('a.user_id', $user->id))
                ->orderByDesc('a.assessed_on')->orderByDesc('a.id')
                ->get([...self::SCORE, 'a.kind', 'a.justification', 'u.name as author'])
                ->each(self::decodeAssessment(...));
            $row->projected = $row->history->firstWhere('kind', 'simulacion');
            foreach (['asset' => 'assets', 'process' => 'processes'] as $name => $table) {
                $key = $name.'_id';
                $row->$name = $row->$key === null ? null : InventoryQuery::visible($user, $table)
                    ->where(['id' => $row->$key, 'company_id' => $row->company_id])->value('name');
                if ($row->$name === null) {
                    unset($row->$key);
                }
            }
            $visible = [];
            foreach ($row->history as $entry) {
                foreach (array_keys($entry->support) as $control) {
                    $visible[$control] ??= $user->allows('view', 'control', $control, $row->company_id);
                    if (! $visible[$control]) {
                        unset($entry->support[$control]);
                    }
                }
            }
            [$snapshot, $pending] = self::withVerification($id);
            $row->verification_partial = $snapshot['pending']
                && array_diff_key($snapshot['residual']['support'] ?? [], array_filter($visible)) !== [];
            $row->controls = DB::table('risk_controls')->join('controls', 'controls.id', 'risk_controls.control_id')
                ->where('risk_id', $id)->orderBy('controls.id')->get(['controls.id', 'controls.name', 'controls.code'])
                ->filter(fn ($control) => $visible[$control->id] ?? $user->allows('view', 'control', $control->id, $row->company_id))
                ->values();
            $row->pending_controls = [];
            foreach ($row->controls as $control) {
                if (isset($pending[$control->id])) {
                    $row->pending_controls[] = [
                        'id' => $control->id, 'code' => $control->code, 'name' => $control->name,
                    ] + $pending[$control->id];
                }
            }
            $row->decisions = DB::table('risk_decisions')->where('risk_id', $id)->orderByDesc('id')->get()->each(function ($item) {
                if ($item->status === 'vigente' && $item->expires_on && $item->expires_on < today()->toDateString()) {
                    $item->status = 'vencida';
                }
            });
            $row->topics = ResolvedTopicQuery::forOrigin($user, 'risk', $id, $row->company_id);
            $row->actions = $this->linkedActions($user, 'risk', $id);

            // Los identificadores de respaldo se reponen desde el historial ya autorizado.
            return (array) $row + self::committeeSummary($snapshot);
        }
        if ($resource === 'audits') {
            // La autorización individual de certificación cubre el expediente y los hallazgos.
            // Los acuerdos, acciones y referencias documentales requieren sus propios permisos.
            $grant = AuditReaderPolicy::grant($user->id, $id);
            $certification = $grant !== null;
            if ($certification) {
                $row->internal_reader = $grant > 0;
                $row->versions = [];
                $row->actionable = false;
                $row->manage = false;
            }
            if (! $certification && $user->hasRole('oficial')) {
                $row->readers = DB::table('audit_readers as r')->join('users as u', 'u.id', 'r.user_id')
                    ->where('r.audit_id', $id)->whereNull('r.revoked_at')->get(['u.id', 'u.name']);
            }
            $row->findings = DB::table('findings')->where('audit_id', $id)->where('company_id', $row->company_id)
                ->when($certification, fn ($q) => $q->select(['id', 'kind', 'status', 'name'])
                    ->where(fn ($visible) => $visible->where('released', true)
                        ->when($grant === 0, fn ($legacy) => $legacy->orWhereNull('released'))))
                ->orderBy('id')->get()->each(function ($finding) use ($user, $certification) {
                    $finding->actions = $certification ? [] : $this->linkedActions($user, 'finding', $finding->id);
                    $finding->topics = $certification ? [] : ResolvedTopicQuery::forOrigin($user, 'finding', $finding->id, $finding->company_id);
                    $finding->versions = $certification ? [] : json_decode($finding->versions, true);
                });
            $row->certification = $certification;
        }
        if ($resource === 'incidents') {
            $row->service = InventoryQuery::visible($user, 'services')->where(['id' => $row->service_id, 'company_id' => $row->company_id])->value('name');
            if (! $row->service) {
                unset($row->service_id);
            }
            $row->actions = $this->linkedActions($user, 'incident', $id);
            $row->risks = DB::table('risks')->join('incident_risks', 'incident_risks.risk_id', 'risks.id')->where('incident_id', $id)
                ->get(['risks.id', 'risks.name', 'risks.company_id'])->filter(fn ($risk) => $this->policy->view($user, 'risks', $risk))->values();
        }
        if ($resource === 'actions') {
            if (! $can['file']) {
                $row->versions = [];
            }
            $row->commitments = $user->allows('view', 'diligence', null, $row->company_id)
                ? DB::table('action_commitments')->where('action_id', $id)->get(['id', 'recipient', 'due_on']) : [];
            $row->origins = DB::table('action_origins')->where('action_id', $id)->get()->map(function ($link) use ($user, $row) {
                if ($link->origin_type === 'answer') {
                    $answer = DB::table('diligence_answers')->where('id', $link->origin_id)->first();

                    return $answer && $user->allows('view', 'diligence', $answer->questionnaire_id, $row->company_id) ? (array) $link + ['name' => 'Respuesta a tercero', 'questionnaire_id' => $answer->questionnaire_id] : null;
                }
                $origin = $this->policy->origin($user, $link->origin_type, $link->origin_id, $row->company_id);

                return $origin ? (array) $link + ['name' => $origin->name, 'audit_id' => $origin->audit_id ?? null] : null;
            })->filter()->values();
            $row->topics = ResolvedTopicQuery::forOrigin($user, 'action', $id, $row->company_id);
        }

        return (array) $row;
    }

    /**
     * @param  array{versions?: list<int>, findings?: Collection<int, \stdClass>, history?: Collection<int, \stdClass>, ...}  $record
     * @return list<int>
     */
    private static function versionIds(array $record): array
    {
        $ids = $record['versions'] ?? [];
        foreach ($record['findings'] ?? [] as $finding) {
            $ids = array_merge($ids, $finding->versions);
        }
        foreach ($record['history'] ?? [] as $entry) {
            $ids = array_merge($ids, Arr::flatten($entry->support));
        }

        return $ids;
    }

    /**
     * @return array{
     *     resource: string, records: Collection<int, array<string, mixed>>, companies: Collection<int, \stdClass>,
     *     options: array<string, mixed>, officer: bool, files: Collection<array-key, covariant string>
     * }
     */
    public function page(User $user, string $resource, ?int $id, ?int $control): array
    {
        $entities = DB::table('companies')->orderBy('name')->get(['id', 'name']);
        $permitted = $control ? $entities->filter(fn ($c) => $user->allows('view', 'control', $control, $c->id))->pluck('id') : null;
        abort_if($control && ($resource !== 'risks' || $permitted->isEmpty()), 403);
        $query = match ($resource) {
            'actions' => self::actions()->addSelect('actions.owner_position_id', 'actions.versions'),
            'risks' => DB::table('risks')->select(['id', 'name', 'company_id', 'method', 'asset_id', 'process_id', 'threat', 'vulnerability']),
            'incidents' => DB::table('incidents')->select(['id', 'name', 'company_id', 'service_id', 'severity', 'occurred_at', 'status', 'measures', 'versions']),
            default => DB::table($resource),
        };
        if ($resource !== 'audits') {
            Scope::restrict($query, $user, $resource, "$resource.id", "$resource.company_id");
        }
        $records = $query->when($id, fn ($q) => $q->where("$resource.id", $id))
            ->when($control, fn ($q) => $q->whereIn('company_id', $permitted)->whereIn('id', DB::table('risk_controls')->where('control_id', $control)->select('risk_id')))
            ->orderByDesc("$resource.id")->get()->filter(fn ($row) => $resource !== 'audits' || $this->policy->view($user, $resource, $row))->values();
        abort_if($id && $records->isEmpty(), 403);
        $companies = $entities->filter(fn ($c) => $user->allows('manage', $resource, null, $c->id, "$resource.create"))->values();
        abort_unless($records->isNotEmpty() || $user->allows('view', $resource) || $entities->contains(fn ($c) => $user->allows('view', $resource, null, $c->id)), 403);
        $can = self::capabilities($user, $resource);
        $rows = $records->map(fn ($record) => $this->detail($user, $resource, $record, $can($record)));
        if ($resource === 'risks') {
            $actions = $rows->pluck('actions')->flatten(1);
            $runs = CorrectiveRunQuery::forActions($user, $actions->pluck('id')->unique()->values()->all());
            foreach ($actions as $action) {
                $action->runs = $runs[$action->id] ?? [];
            }
        }
        $scopes = $companies->pluck('id')->merge($rows->filter(fn ($row) => $row['manage'] || $row['can']['update'] || ($row['can']['link'] ?? false))->pluck('company_id'))->unique();
        $options = [];
        if ($scopes->isNotEmpty()) {
            if ($resource === 'audits' && $user->hasRole('oficial')) {
                $options['users'] = RiskPolicy::readers()->orderBy('name')->get(['id', 'name']);
            } elseif (in_array($resource, ['actions', 'risks'], true)) {
                $options['positions'] = Position::options();
                $options['staffed'] = Position::staffed($scopes->all());
            }
            if ($resource === 'risks') {
                foreach (['assets', 'processes'] as $table) {
                    $options[$table] = InventoryQuery::visible($user, $table)->whereIn('company_id', $scopes)->get(['id', 'name', 'company_id']);
                }
                $options['controls'] = [];
                $controls = DB::table('controls')->orderBy('name')->get(['id', 'name']);
                foreach ($scopes as $scope) {
                    foreach ($controls as $control) {
                        if ($user->allows('view', 'control', $control->id, $scope)) {
                            $options['controls'][] = (array) $control + ['company_id' => $scope];
                        }
                    }
                }
            } else {
                $options['versions'] = [];
                foreach ($scopes as $scope) {
                    foreach ($this->policy->available($user, $scope) as $version => $title) {
                        $options['versions'][] = ['id' => $version, 'name' => $title, 'company_id' => $scope];
                    }
                }
            }
            if ($resource === 'incidents') {
                $options['services'] = InventoryQuery::visible($user, 'services')->whereIn('company_id', $scopes)->get(['id', 'name', 'company_id']);
            }
            if (in_array($resource, ['actions', 'incidents'], true)) {
                $options['origins'] = [];
                $kinds = $resource === 'incidents' ? ['risk' => 'risks'] : ['risk' => 'risks', 'incident' => 'incidents', 'finding' => 'findings'];
                foreach ($kinds as $kind => $table) {
                    $options['origins'][$kind] = DB::table($table)->whereIn('company_id', $scopes)->get(['id', 'name', 'company_id'])
                        ->filter(fn ($item) => $this->policy->origin($user, $kind, $item->id, $item->company_id) !== null)->values();
                }
                if ($resource === 'actions' && $user->hasRole('oficial')) {
                    // Al vincular el acuerdo, Treatment también vincula su riesgo o hallazgo.
                    // Solo se ofrecen las empresas de los orígenes ya autorizados.
                    $companiesByOrigin = collect($options['origins'])->map(fn ($list) => $list->pluck('company_id', 'id'));
                    $options['origins']['topic'] = DB::table('committee_topics as t')
                        ->leftJoin('risk_decisions as d', 'd.topic_id', 't.id')
                        ->where('t.status', 'aprobado')
                        ->get(['t.id', 't.title as name', 't.origin_type', 't.origin_id', 'd.risk_id'])
                        ->map(function ($topic) use ($companiesByOrigin) {
                            $option = ['id' => $topic->id, 'name' => $topic->name];
                            $exception = $topic->origin_type === 'exception';
                            $type = $exception ? 'risk' : $topic->origin_type;
                            if (! $companiesByOrigin->has($type)) {
                                return $option;
                            }
                            $company = $companiesByOrigin[$type]->get($exception ? $topic->risk_id : $topic->origin_id);

                            return $company ? $option + ['company_id' => $company] : null;
                        })->filter()->values();
                }
            }
        }
        $ids = $rows->flatMap(self::versionIds(...))->unique();
        $files = DocumentPolicy::versions()->whereIn('v.id', $ids)->get()
            ->filter(fn ($file) => DocumentPolicy::download($user, $file))
            ->mapWithKeys(fn ($file) => [$file->id => $file->title.' · v'.$file->number]);
        $permitted = fn (array $versions) => array_values(array_filter($versions, fn ($id) => $files->has($id)));
        $rows = $rows->map(function (array $record) use ($permitted) {
            if (isset($record['versions'])) {
                $record['versions'] = $permitted($record['versions']);
            }
            foreach ($record['findings'] ?? [] as $finding) {
                $finding->versions = $permitted($finding->versions);
            }
            foreach ($record['history'] ?? [] as $entry) {
                $entry->support = array_map($permitted, $entry->support);
                foreach (['inherent', 'residual'] as $kind) {
                    if (($record[$kind]['id'] ?? null) === $entry->id) {
                        $record[$kind]['support'] = $entry->support;
                    }
                }
            }

            return $record;
        });

        return ['resource' => $resource, 'records' => $rows, 'companies' => $companies, 'options' => $options, 'officer' => $user->hasRole('oficial'), 'files' => $files];
    }
}
