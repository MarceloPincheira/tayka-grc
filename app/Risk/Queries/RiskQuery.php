<?php

namespace App\Risk\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Models\Risk;
use App\Risk\Policies\RiskPolicy;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class RiskQuery
{
    private const SCORE = ['a.id', 'a.score', 'a.scale', 'a.likelihood', 'a.impact', 'a.assessed_on', 'a.support', 'a.factors', 'a.baseline_id'];

    public function __construct(private RiskPolicy $policy) {}

    private static function decodeAssessment(object $row): void
    {
        $row->support = json_decode($row->support, true);
        $row->factors = $row->factors === null ? null : json_decode($row->factors, true);
    }

    /** El último residual se ordena por fecha evaluada. La vigencia de sus respaldos se consulta por separado. */
    public static function snapshot(int $riskId): array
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
                if ($kind !== 'residual') {
                    continue;
                }
                foreach (array_keys($row->support) as $control) {
                    if (! Coverage::versions($control, $risk->company_id, today()->toDateString())) {
                        $current['pending'] = true;
                    }
                }
            }
        }

        return $current;
    }

    /** La comparación del comité conserva el cargo y la evaluación, sin referencias documentales. */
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

    private function linkedActions(User $user, string $type, int $id): Collection
    {
        return self::actions()->join('action_origins as o', 'o.action_id', 'actions.id')
            ->where(['o.origin_type' => $type, 'o.origin_id' => $id])->addSelect('o.effect')->get()
            ->filter(fn ($a) => $this->policy->view($user, 'actions', $a))->values();
    }

    public static function controlTopics(User $user, int $control, int $company): Collection
    {
        if (! $user->allows('view', 'control', $control, $company)) {
            return collect();
        }

        return self::topics('control', $control, $user, $company);
    }

    private static function topics(string $type, int $id, User $user, int $company): Collection
    {
        $topics = DB::table('committee_topics')->whereNotNull('resolved_at')
            ->where(function ($q) use ($type, $id) {
                $q->where(['origin_type' => $type, 'origin_id' => $id]);
                if ($type === 'risk') {
                    $q->orWhereIn('id', DB::table('risk_decisions')->where('risk_id', $id)->select('topic_id'));
                }
            })->get(['id', 'title', 'resolved_at', 'status', 'snapshot'])
            ->each(function ($row) {
                $row->snapshot = $row->snapshot ? self::committeeSummary(json_decode($row->snapshot, true)) : null;
            });
        if ($topics->isEmpty()) {
            return $topics;
        }
        $tasks = self::actions()->join('action_origins as o', 'actions.id', 'o.action_id')
            ->where(['o.origin_type' => 'topic', 'actions.company_id' => $company])->whereIn('o.origin_id', $topics->pluck('id'))
            ->addSelect('o.origin_id')->get()
            ->filter(fn ($task) => $user->allows('view', 'actions', $task->id, $company))->groupBy('origin_id');

        return $topics->each(function ($row) use ($tasks) {
            $row->actions = $tasks->get($row->id, collect());
        });
    }

    private function detail(User $user, string $resource, object $row): array
    {
        $id = $row->id;
        $row->manage = $user->allows('manage', $resource, $id, $row->company_id);
        $row->actionable = $user->allows('manage', 'actions', null, $row->company_id);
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
            $row->controls = DB::table('risk_controls')->join('controls', 'controls.id', 'risk_controls.control_id')
                ->where('risk_id', $id)->get(['controls.id', 'controls.name'])->filter(fn ($control) => $user->allows('view', 'control', $control->id, $row->company_id))->values();
            $row->decisions = DB::table('risk_decisions')->where('risk_id', $id)->orderByDesc('id')->get()->each(function ($item) {
                if ($item->status === 'vigente' && $item->expires_on && $item->expires_on < today()->toDateString()) {
                    $item->status = 'vencida';
                }
            });
            $row->topics = self::topics('risk', $id, $user, $row->company_id);
            $row->actions = $this->linkedActions($user, 'risk', $id);

            // Los identificadores de respaldo se reponen desde el historial ya autorizado.
            return (array) $row + self::committeeSummary(self::snapshot($id));
        }
        if ($resource === 'audits') {
            // La autorización individual de certificación cubre el expediente y los hallazgos.
            // Los acuerdos, acciones y referencias documentales requieren sus propios permisos.
            $certification = ! $user->allows('view', 'audits', $id, $row->company_id);
            if ($certification) {
                $row->versions = [];
                $row->actionable = false;
            }
            if ($user->hasRole('oficial')) {
                $row->readers = DB::table('audit_readers as r')->join('users as u', 'u.id', 'r.user_id')
                    ->where('r.audit_id', $id)->whereNull('r.revoked_at')->get(['u.id', 'u.name']);
            }
            $row->findings = DB::table('findings')->where('audit_id', $id)->orderBy('id')->get()->each(function ($finding) use ($user, $certification) {
                $finding->actions = $certification ? [] : $this->linkedActions($user, 'finding', $finding->id);
                $finding->topics = $certification ? [] : self::topics('finding', $finding->id, $user, $finding->company_id);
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
            $row->topics = self::topics('action', $id, $user, $row->company_id);
        }

        return (array) $row;
    }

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
        $records = $query->when($id, fn ($q) => $q->where("$resource.id", $id))
            ->when($control, fn ($q) => $q->whereIn('company_id', $permitted)->whereIn('id', DB::table('risk_controls')->where('control_id', $control)->select('risk_id')))
            ->orderByDesc("$resource.id")->get()->filter(fn ($row) => $this->policy->view($user, $resource, $row))->values();
        abort_if($id && $records->isEmpty(), 403);
        $companies = $entities->filter(fn ($c) => $user->allows('manage', $resource, null, $c->id))->values();
        abort_unless($records->isNotEmpty() || $user->allows('view', $resource) || $entities->contains(fn ($c) => $user->allows('view', $resource, null, $c->id)), 403);
        $rows = $records->map(fn ($record) => $this->detail($user, $resource, $record));
        $scopes = $companies->pluck('id')->merge($rows->where('manage', true)->pluck('company_id'))->unique();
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
        $ids = $rows->flatMap(function (array $record) {
            $files = collect($record['versions'] ?? []);
            foreach ($record['findings'] ?? [] as $finding) {
                $files = $files->merge($finding->versions);
            }
            foreach ($record['history'] ?? [] as $entry) {
                $files = $files->merge(collect($entry->support)->flatten());
            }

            return $files;
        })->unique();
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
