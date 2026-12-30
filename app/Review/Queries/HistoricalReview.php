<?php

namespace App\Review\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Review\Models\ReviewCut;
use App\Review\Services\ReviewAssistant;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class HistoricalReview
{
    /** @param array<string,mixed> $filters
     * @return array<string,mixed>
     */
    public static function capture(User $actor, object $audit, array $filters): array
    {
        $date = $filters['date'];
        $company = $audit->company_id;
        $scope = $filters['scope_id'] ?? null;
        $framework = $filters['framework'] ?? null;
        $companyInfo = DB::table('companies')->where('id', $company)->firstOrFail();
        $controls = $risks = $actions = [];
        $partial = false;
        $expected = Coverage::onDate($date)->where('s.company_id', $company)->where('d.applicable', true)
            ->when($scope, fn ($q) => $q->where('d.scope_id', $scope))->when($framework, fn ($q) => $q->where('e.framework', $framework))->get()->keyBy('id');
        $memberships = Coverage::onDate($date)->whereIn('d.control_id', $expected->pluck('control_id'))->where('d.applicable', true)->get()
            ->groupBy('control_id')->map(fn ($cells) => hash_hmac('sha256', json_encode($cells->map(fn ($c) => [$c->company_id, $c->service, $c->framework, $c->edition])->sort()->values(), JSON_THROW_ON_ERROR), config('app.key')));
        $rows = Coverage::matrix($actor, $company, $date, ['scope_id' => $scope]);
        $versions = DocumentPolicy::versions()->join('evidence_requests as r', 'r.id', 'doc.request_id')
            ->join('control_support as cs', 'cs.version_id', 'v.id')->whereIn('cs.decision_id', $expected->keys())
            ->whereDate('cs.created_at', '<=', $date)->whereDate('v.confirmed_at', '<=', $date)
            ->addSelect('cs.decision_id', 'r.period_from', 'r.period_until')->get()->groupBy('decision_id');
        $pending = DocumentPolicy::versions()->join('evidence_requests as r', 'r.id', 'doc.request_id')
            ->whereIn('r.decision_id', $expected->keys())->whereDate('v.confirmed_at', '<=', $date)->where('v.status', 'review')
            ->addSelect('r.decision_id')->get()->groupBy('decision_id');
        $failures = DB::table('control_measure_runs')->where('performed_on', '<=', $date)->whereIn('decision_id', $expected->keys())
            ->where(fn ($q) => $q->whereJsonContains('results', 'fail')->orWhere('approved', false))->get()->groupBy('decision_id');
        $permitted = DocumentPolicy::permitted($actor, $failures->flatten()->pluck('version_id'));
        foreach ($rows as $row) {
            foreach ($row['cells'] as $c) {
                if (! $expected->has($c['id'])) {
                    continue;
                }
                $tests = $gaps = $files = [];
                $seen = false;
                $support = $versions->get($c['id'], collect())->merge($pending->get($c['id'], collect()))->keyBy('id');
                foreach ($support as $v) {
                    if (! DocumentPolicy::download($actor, $v)) {
                        $partial = true;

                        continue;
                    }
                    $seen = true;
                    $files[] = ['id' => $v->id, 'number' => $v->number, 'title' => $v->title, 'valid_until' => $v->valid_until, 'status' => $v->status, 'sha256' => $v->sha256];
                    if ($v->valid_until < $date) {
                        $gaps[] = 'Evidencia vencida';
                    }
                    if ($v->status === 'review') {
                        $gaps[] = 'Evidencia pendiente de revisión';
                    }
                }
                if (! $seen && $support->isEmpty()) {
                    $gaps[] = 'Sin evidencia';
                }
                if ($seen && ! $c['verified']) {
                    $gaps[] = 'Sin verificación completa';
                }
                foreach ($failures->get($c['id'], collect()) as $failure) {
                    if (isset($permitted[$failure->version_id])) {
                        $gaps[] = 'Prueba no conforme';
                        $tests[] = ['id' => $failure->id, 'measure_id' => $failure->measure_id, 'performed_on' => $failure->performed_on, 'version_id' => $failure->version_id];
                        if (! in_array($failure->version_id, array_column($files, 'id'), true)) {
                            $v = DocumentPolicy::versions()->where('v.id', $failure->version_id)->firstOrFail();
                            $files[] = ['id' => $v->id, 'number' => $v->number, 'title' => $v->title, 'valid_until' => $v->valid_until, 'status' => $v->status, 'sha256' => $v->sha256];
                        }
                    } else {
                        $partial = true;
                    }
                }
                $last = $c['history'][0] ?? null;
                foreach (['document_version_id', 'version_id'] as $key) {
                    if (! isset($last[$key]) || in_array($last[$key], array_column($files, 'id'), true)) {
                        continue;
                    }
                    $v = DocumentPolicy::versions()->where('v.id', $last[$key])->first();
                    if ($v && DocumentPolicy::download($actor, $v)) {
                        $files[] = ['id' => $v->id, 'number' => $v->number, 'title' => $v->title, 'valid_until' => $v->valid_until, 'status' => $v->status, 'sha256' => $v->sha256];
                    } else {
                        $partial = true;
                    }
                }
                $controls[] = array_intersect_key($c, array_flip(['id', 'control_id', 'code', 'name', 'service', 'scope_id', 'framework', 'edition', 'owner', 'owner_position_id', 'implemented', 'verified', 'period_from', 'period_until'])) +
                    ['membership' => $memberships->get($c['control_id']), 'tests' => $tests, 'assessment' => $last['id'] ?? null, 'coverage' => $row['coverage'], 'implemented_count' => $row['implemented_count'], 'company_count' => $row['company_count'], 'files' => $files, 'gaps' => array_values(array_unique($gaps))];
            }
        }
        $partial = $partial || count($controls) !== $expected->count();
        $ids = array_column($controls, 'control_id');
        $linked = DB::table('risk_controls')->whereIn('control_id', $ids)->get()->groupBy('risk_id');
        $assessments = DB::table('risk_assessments')->whereIn('kind', ['inherente', 'residual'])->whereIn('risk_id', $linked->keys())->where('assessed_on', '<=', $date)
            ->orderByDesc('assessed_on')->orderByDesc('id')->get()->groupBy('risk_id');
        // Los registros históricos sin fecha de alta siguen disponibles.
        $atCut = fn (Builder $query) => $query->whereNull('created_at')->orWhereDate('created_at', '<=', $date);
        foreach (DB::table('risks')->where($atCut)->where('company_id', $company)->whereIn('id', $linked->keys())->get() as $risk) {
            if (! $actor->allows('view', 'risks', $risk->id, $company)) {
                $partial = true;

                continue;
            }
            $last = $assessments->get($risk->id)?->first();
            $risks[] = ['id' => $risk->id, 'name' => $risk->name, 'method' => $risk->method, 'assessment' => $last?->id, 'scale' => $last?->scale, 'score' => $last?->score, 'kind' => $last?->kind, 'controls' => $linked[$risk->id]->pluck('control_id')->all()];
        }
        $runs = collect($controls)->pluck('tests')->flatten(1)->pluck('id');
        $corrections = DB::table('corrective_runs')->where($atCut)->whereIn('run_id', $runs)->pluck('action_id', 'run_id');
        $findings = DB::table('findings')->where($atCut)->where('audit_id', $audit->id)->pluck('id');
        $origins = DB::table('action_origins')->where($atCut)
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->where('origin_type', 'risk')->whereIn('origin_id', array_column($risks, 'id')))
                ->orWhere(fn ($q) => $q->where('origin_type', 'finding')->whereIn('origin_id', $findings)))
            ->get()->groupBy('action_id');
        foreach (DB::table('actions')->where($atCut)->where('company_id', $company)->where('progress', '<', 100)->whereIn('id', $origins->keys()->merge($corrections->values()))->get() as $action) {
            if (! $actor->allows('view', 'actions', $action->id, $company)) {
                $partial = true;

                continue;
            }
            $actions[] = ['id' => $action->id, 'name' => $action->name, 'progress' => $action->progress, 'due_on' => $action->due_on, 'owner_position_id' => $action->owner_position_id, 'owner_id' => $action->owner_id];
            foreach ($controls as $i => $control) {
                foreach ($control['tests'] as $j => $test) {
                    if ($corrections->get($test['id']) === $action->id) {
                        $controls[$i]['tests'][$j]['action'] = $action->id;
                        $controls[$i]['gaps'][] = 'Acción abierta #'.$action->id;
                    }
                }
            }
            foreach ($risks as $risk) {
                if (! $origins->get($action->id, collect())->where('origin_type', 'risk')->contains('origin_id', $risk['id'])) {
                    continue;
                }
                foreach ($controls as $i => $control) {
                    if (in_array($control['control_id'], $risk['controls'], true)) {
                        $controls[$i]['gaps'][] = 'Acción abierta #'.$action->id;
                    }
                }
            }
        }

        $captured = compact('date', 'company', 'scope', 'framework', 'controls', 'risks', 'actions', 'partial') + [
            'company_name' => $companyInfo->name, 'country' => $companyInfo->country, 'audit' => $audit->name, 'author_id' => $actor->id,
            'rule' => 'Cobertura v1 · sociedades con todos los servicios implementados / sociedades aplicables × 100',
            'captured_at' => now()->toDateTimeString(),
        ];

        return $captured + ['measurements' => self::measure($captured)];
    }

    /** @return array<string,mixed> */
    public static function read(User $actor, object $audit, ReviewCut $cut, bool $complete = false): array
    {
        abort_unless($cut->audit_id === $audit->id, 403);
        $view = $cut->snapshot;
        /** @var list<array<string,mixed>> $controls */
        $controls = $view['controls'];
        $fileIds = collect($controls)->pluck('files')->flatten(1)->pluck('id');
        $allowed = DocumentPolicy::permitted($actor, $fileIds);
        $hashes = DocumentPolicy::versions()->whereIn('v.id', $fileIds)->pluck('v.sha256', 'v.id');
        foreach ($view['controls'] as $index => $row) {
            if (! Coverage::visibleTo($actor, $row['control_id'], $audit->company_id)) {
                unset($view['controls'][$index]);
                $view['partial'] = true;

                continue;
            }
            foreach ($row['files'] as $i => $file) {
                if (! isset($allowed[$file['id']]) || $hashes->get($file['id']) !== $file['sha256']) {
                    unset($row['files'][$i]);
                    $view['partial'] = true;
                    $row['gaps'] = [];
                }
            }
            $row['tests'] = array_values(array_filter($row['tests'], fn ($test) => in_array($test['version_id'], array_column($row['files'], 'id'), true)));
            $row['files'] = array_values($row['files']);
            $view['controls'][$index] = $row;
        }
        $view['controls'] = array_values($view['controls']);
        foreach (['risks', 'actions'] as $type) {
            foreach ($view[$type] as $i => $item) {
                if (! $actor->allows('view', $type, $item['id'], $audit->company_id)) {
                    unset($view[$type][$i]);
                    $view['partial'] = true;
                }
            }
            $view[$type] = array_values($view[$type]);
        }
        if ($view['partial']) {
            foreach ($view['controls'] as $i => $row) {
                foreach ($row['tests'] as $j => $test) {
                    if (! in_array($test['action'] ?? null, array_column($view['actions'], 'id'), true)) {
                        unset($view['controls'][$i]['tests'][$j]['action']);
                    }
                }
                $view['controls'][$i]['gaps'] = array_values(array_filter($row['gaps'], fn ($g) => ! str_starts_with($g, 'Acción abierta')));
            }
            foreach ($view['risks'] as $i => $row) {
                $view['risks'][$i]['controls'] = array_values(array_intersect($row['controls'], array_column($view['controls'], 'control_id')));
            }
        }
        abort_if($complete && $view['partial'], 403);
        $view['id'] = $cut->id;
        $view['metrics'] = self::metrics($actor, $view);
        unset($view['measurements']);
        if (! $complete && ! $view['partial']) {
            $view['suggestions'] = ReviewAssistant::visible($actor, 'corte', $cut->id);
        }

        return $view;
    }

    /** @param array<string,mixed> $view
     * @return list<array<string,mixed>>
     */
    public static function metrics(User $actor, array $view): array
    {
        $settings = DB::table('review_metrics')->where(['user_id' => $actor->id, 'company_id' => $view['company']])->value('metrics');
        $selection = $settings ? json_decode($settings, true) : [['key' => 'coverage'], ['key' => 'verified'], ['key' => 'risks'], ['key' => 'pending']];
        $values = $view['partial'] ? self::measure($view) : ($view['measurements'] ?? self::measure($view));
        $result = [];
        foreach ($selection as $metric) {
            $key = $metric['key'];
            [$label,$value,$unit,$formula] = $values[$key];
            $value = $value === null ? null : round($value, 2);
            $goal = $metric['goal'] ?? null;
            $threshold = $metric['threshold'] ?? null;
            $positive = in_array($key, ['coverage', 'verified'], true);
            $met = $goal === null || $value === null ? null : ($positive ? $value >= $goal : $value <= $goal);
            $alert = $threshold !== null && $value !== null && ($positive ? $value < $threshold : $value > $threshold);
            $result[] = compact('key', 'label', 'value', 'unit', 'formula', 'goal', 'threshold', 'met', 'alert');
        }

        return $result;
    }

    /** @param array<string,mixed> $view
     * @return array<string,array{string,int|float|null,string,string}>
     */
    private static function measure(array $view): array
    {
        /** @var list<array<string,mixed>> $controls */
        $controls = $view['controls'];
        $rows = collect($controls);

        return [
            'coverage' => ['Cobertura corporativa', $rows->unique('control_id')->avg('coverage'), '%', 'Media de coberturas corporativas por control'],
            'verified' => ['Verificación', $rows->isEmpty() ? null : 100 * $rows->where('verified', true)->count() / $rows->count(), '%', 'Decisiones verificadas / aplicables × 100'],
            'risks' => ['Riesgos vinculados', count($view['risks']), 'riesgos', 'Escenarios únicos de los controles incluidos'],
            'pending' => ['Acciones abiertas', count($view['actions']), 'acciones', 'Acciones vinculadas con avance inferior a 100 %'],
        ];
    }
}
