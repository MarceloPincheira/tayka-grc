<?php

namespace App\Exchange;

use App\Compliance\Coverage;
use App\Compliance\DocumentPolicy;
use App\Models\User;
use App\Risk\RiskPolicy;
use Illuminate\Support\Facades\DB;

final class ExportQuery
{
    public const MODULES = [
        'actions' => 'Acciones', 'benchmarks' => 'CIS Benchmarks', 'risks' => 'Riesgos', 'audits' => 'Auditorías',
        'legal' => 'Matriz legal', 'evidence' => 'Solicitudes de evidencia', 'document' => 'Documentos vigentes',
        'contracts' => 'Contratos de proveedores', 'integrations' => 'Integraciones de clientes',
        'incidents' => 'Incidentes', 'assets' => 'Activos', 'controls' => 'Aplicabilidad', 'services' => 'Servicios', 'processes' => 'Procesos',
    ];

    public const BENCHMARKS = ['asset_id' => 'asset_id', 'technology' => 'technology', 'profile' => 'profile', 'version' => 'version', 'tested_on' => 'tested_on', 'source' => 'source', 'result' => 'result'];

    public function __construct(private RiskPolicy $risk) {}

    public function mapping(int $template, int $company): array
    {
        $columns = DB::table('exchange_templates')->where(['id' => $template, 'company_id' => $company])->value('columns');
        abort_if($columns === null, 404);

        $mapping = array_column(json_decode($columns, true, 512, JSON_THROW_ON_ERROR), 'header', 'field');
        abort_if(array_diff_key($mapping, TemplateData::FIELDS) !== [], 403);

        return $mapping;
    }

    public function export(User $user, int $company, string $module, ?int $template): array
    {
        if ($module === 'actions') {
            $mapping = $template ? $this->mapping($template, $company) : TemplateData::FIELDS;

            return [$mapping, $this->actions($user, $company)];
        }
        if ($module === 'benchmarks') {
            $rows = DB::table('benchmarks as b')->join('assets as a', 'a.id', 'b.asset_id')
                ->where('company_id', $company)->orderBy('b.id')->get(['b.*']);

            return [self::BENCHMARKS, $rows->map(fn ($row) => (array) $row)];
        }
        if ($module === 'document') {
            $mapping = ['title' => 'Título', 'kind' => 'Tipo', 'number' => 'Versión', 'published_at' => 'Publicación', 'valid_from' => 'Desde', 'valid_until' => 'Hasta'];
            $rows = DocumentPolicy::current()->where('v.company_id', $company)->orderBy('v.id')->get()
                ->filter(fn ($row) => DocumentPolicy::download($user, $row));

            return [$mapping, $rows->map(fn ($row) => (array) $row)];
        }
        if ($module === 'legal') {
            $mapping = ['regulation' => 'Norma', 'article' => 'Artículo', 'duty' => 'Obligación', 'owner_id' => 'Responsable',
                'status' => 'Estado', 'valid_from' => 'Desde', 'valid_until' => 'Hasta', 'code' => 'Control'];
            $rows = DB::table('legal_obligations as l')->join('control_decisions as d', 'd.id', 'l.decision_id')
                ->join('control_scopes as s', 's.id', 'd.scope_id')->join('controls as c', 'c.id', 'd.control_id')
                ->where('s.company_id', $company)->whereIn('d.id', $this->visibleDecisions($user, $company))->orderBy('l.id')
                ->get(['l.regulation', 'l.article', 'l.duty', 'l.owner_id', 'l.status', 'l.valid_from', 'l.valid_until', 'c.code']);

            return [$mapping, $rows->map(fn ($row) => (array) $row)];
        }
        if ($module === 'evidence') {
            $mapping = ['id' => 'ID', 'title' => 'Evidencia', 'owner_id' => 'Responsable', 'status' => 'Estado',
                'period_from' => 'Desde', 'period_until' => 'Hasta', 'original_due_on' => 'Plazo original', 'due_on' => 'Plazo vigente'];
            $rows = DB::table('evidence_requests')->where('company_id', $company)->orderBy('id')->get(array_keys($mapping));

            return [$mapping, $rows->map(fn ($row) => (array) $row)];
        }
        if ($module === 'contracts' || $module === 'integrations') {
            $contracts = $module === 'contracts';
            $mapping = ['id' => 'ID', 'name' => $contracts ? 'Proveedor' : 'Cliente'] + ($contracts
                ? ['service' => 'Servicio', 'criticality' => 'Criticidad', 'owner_id' => 'Responsable', 'starts_on' => 'Inicio', 'ends_on' => 'Término', 'evaluation' => 'Evaluación']
                : ['service_id' => 'Servicio', 'api' => 'API', 'environment' => 'Entorno', 'data' => 'Datos', 'operations' => 'Operaciones', 'permissions' => 'Permisos']);
            $rows = DB::table($module.' as r')->join($contracts ? 'suppliers as x' : 'clients as x', 'x.id', $contracts ? 'r.supplier_id' : 'r.client_id')
                ->where('r.company_id', $company)->orderBy('r.id')->get(['r.*', 'x.name']);

            return [$mapping, $rows->map(fn ($row) => (array) $row)];
        }
        if ($module === 'controls') {
            $mapping = ['code' => 'Código', 'name' => 'Control', 'service' => 'Servicio', 'framework' => 'Marco',
                'edition' => 'Edición', 'applicable' => 'Aplicable', 'justification' => 'Justificación', 'review_on' => 'Revisión'];
            $rows = DB::table('control_decisions as d')->join('control_scopes as s', 's.id', 'd.scope_id')
                ->join('controls as c', 'c.id', 'd.control_id')->join('control_editions as e', 'e.id', 'd.edition_id')
                ->where('s.company_id', $company)->whereIn('d.id', $this->visibleDecisions($user, $company))->orderBy('d.id')
                ->get(['c.code', 'c.name', 's.service', 'e.framework', 'e.edition', 'd.applicable', 'd.justification', 'd.review_on']);

            return [$mapping, $rows->map(fn ($row) => ['applicable' => $row->applicable ? 'Sí' : 'No'] + (array) $row)];
        }
        $fields = ['id' => 'ID', 'name' => 'Nombre'] + match ($module) {
            'assets' => ['owner_id' => 'Propietario', 'custodian_id' => 'Custodio', 'kind' => 'Tipo', 'sensitivity' => 'Sensibilidad', 'criticality' => 'Criticidad'],
            'risks' => ['owner_id' => 'Responsable', 'threat' => 'Amenaza', 'vulnerability' => 'Vulnerabilidad'],
            'incidents' => ['severity' => 'Gravedad', 'status' => 'Estado', 'occurred_at' => 'Fecha UTC', 'measures' => 'Medidas'],
            'audits' => ['starts_on' => 'Inicio', 'ends_on' => 'Término'],
            'services','processes' => ['owner_id' => 'Responsable'],
            default => abort(404),
        };
        $rows = DB::table($module)->where('company_id', $company)->orderBy('id')->get(array_keys($fields));

        return [$fields, $rows->map(fn ($row) => (array) $row)];
    }

    private function visibleDecisions(User $user, int $company): array
    {
        return collect(Coverage::matrix($user, $company))->flatMap(fn ($row) => $row['cells'])->pluck('id')->all();
    }

    private function actions(User $user, int $company): iterable
    {
        $actions = DB::table('actions')->where('company_id', $company)->orderBy('id')->get();
        $codes = DB::table('exchange_local_codes')->whereIn('action_id', $actions->pluck('id'))->orderBy('code')->get()->groupBy('action_id');
        $origins = DB::table('action_origins')->whereIn('action_id', $actions->pluck('id'))->orderBy('origin_type')->orderBy('origin_id')->get()->groupBy('action_id');
        foreach ($actions as $action) {
            $entry = ['corporate_code' => ImportPlan::corporate($action)] + (array) $action;
            $links = [];
            foreach ($origins[$action->id] ?? [] as $link) {
                if ($this->risk->origin($user, $link->origin_type, $link->origin_id, $company)) {
                    $links[] = (array) $link;
                }
            }
            $local = isset($codes[$action->id]) ? $codes[$action->id]->pluck('code')->all() : [];
            for ($i = 0; $i < max(count($links), count($local), 1); $i++) {
                yield $entry + ['local_code' => $local[$i] ?? ''] + ($links[$i] ?? []);
            }
        }
    }
}
