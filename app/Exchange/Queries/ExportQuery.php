<?php

namespace App\Exchange\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Exchange\Data\TemplateData;
use App\Exchange\Services\ImportPlan;
use App\Models\User;
use App\Risk\Policies\RiskPolicy;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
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

    /** @return array<string, string> */
    public static function columns(string $module): array
    {
        $base = ['id' => 'ID', 'name' => 'Nombre'];

        return match ($module) {
            'actions' => TemplateData::FIELDS,
            'benchmarks' => self::BENCHMARKS,
            'risks' => $base + ['owner_position' => 'Propietario (cargo)', 'threat' => 'Amenaza', 'vulnerability' => 'Vulnerabilidad'],
            'audits' => $base + ['starts_on' => 'Inicio', 'ends_on' => 'Término'],
            'legal' => ['regulation' => 'Norma', 'article' => 'Artículo', 'duty' => 'Obligación', 'owner_position' => 'Responsable (cargo)',
                'status' => 'Estado', 'valid_from' => 'Desde', 'valid_until' => 'Hasta', 'code' => 'Control'],
            'evidence' => ['id' => 'ID', 'title' => 'Evidencia', 'owner_position' => 'Responsable (cargo)', 'status' => 'Estado',
                'period_from' => 'Desde', 'period_until' => 'Hasta', 'original_due_on' => 'Plazo original', 'due_on' => 'Plazo vigente'],
            'document' => ['title' => 'Título', 'kind' => 'Tipo', 'number' => 'Versión', 'published_at' => 'Publicación',
                'valid_from' => 'Desde', 'valid_until' => 'Hasta'],
            'contracts' => ['id' => 'ID', 'name' => 'Proveedor', 'service' => 'Servicio', 'criticality' => 'Criticidad',
                'owner_position' => 'Responsable (cargo)', 'starts_on' => 'Inicio', 'ends_on' => 'Término', 'evaluation' => 'Evaluación',
                'legal_name' => 'Razón social', 'trade_name' => 'Nombre de fantasía'],
            'integrations' => ['id' => 'ID', 'name' => 'Cliente', 'service_id' => 'Servicio', 'api' => 'API',
                'environment' => 'Entorno', 'data' => 'Datos', 'operations' => 'Operaciones', 'permissions' => 'Permisos'],
            'incidents' => $base + ['severity' => 'Gravedad', 'status' => 'Estado', 'occurred_at' => 'Fecha UTC', 'measures' => 'Medidas'],
            'assets' => $base + ['owner_position' => 'Propietario (cargo)', 'custodian_position' => 'Custodio (cargo)',
                'kind' => 'Tipo', 'sensitivity' => 'Sensibilidad', 'criticality' => 'Criticidad'],
            'controls' => ['code' => 'Código', 'name' => 'Control', 'service' => 'Servicio', 'framework' => 'Marco',
                'edition' => 'Edición', 'applicable' => 'Aplicable', 'justification' => 'Justificación', 'review_on' => 'Revisión',
                'owner_position' => 'Responsable (cargo)'],
            'services','processes' => $base + ['owner_position' => 'Responsable (cargo)'],
            default => abort(404),
        };
    }

    public function mapping(int $template, int $company): array
    {
        $columns = DB::table('exchange_templates')->where(['id' => $template, 'company_id' => $company])->value('columns');
        abort_if($columns === null, 404);

        $columns = json_decode($columns, true, 512, JSON_THROW_ON_ERROR);
        abort_unless(TemplateData::compatible($columns), 409, 'Esta plantilla usa cuentas. Crea una plantilla de cargos.');

        return array_column($columns, 'header', 'field');
    }

    public function export(User $user, int $company, string $module, ?int $template): array
    {
        $mapping = $module === 'actions' && $template ? $this->mapping($template, $company) : self::columns($module);
        if ($module === 'actions') {
            return [$mapping, $this->actions($user, $company)];
        }
        if ($module === 'benchmarks') {
            $rows = DB::table('benchmarks as b')->join('assets as a', 'a.id', 'b.asset_id')
                ->where('company_id', $company)->orderBy('b.id')->get(['b.*']);

            return [$mapping, $rows->map(fn ($row) => (array) $row)];
        }
        if ($module === 'document') {
            $rows = DocumentPolicy::current()->where('v.company_id', $company)->orderBy('v.id')->get()
                ->filter(fn ($row) => DocumentPolicy::download($user, $row));

            return [$mapping, $rows->map(fn ($row) => (array) $row)];
        }
        if ($module === 'legal') {
            $query = DB::table('legal_obligations as r')->join('control_decisions as d', 'd.id', 'r.decision_id')
                ->join('control_scopes as s', 's.id', 'd.scope_id')->join('controls as c', 'c.id', 'd.control_id')
                ->where('s.company_id', $company)->whereIn('d.id', $this->visibleDecisions($user, $company))->orderBy('r.id');

            return [$mapping, $this->records($query, $mapping, ['code' => 'c.code'])];
        }
        if ($module === 'evidence') {
            $query = DB::table('evidence_requests as r')->where('r.company_id', $company)->orderBy('r.id');

            return [$mapping, $this->records($query, $mapping)];
        }
        if ($module === 'contracts' || $module === 'integrations') {
            $contracts = $module === 'contracts';
            $query = DB::table($module.' as r')->join($contracts ? 'suppliers as x' : 'clients as x', 'x.id', $contracts ? 'r.supplier_id' : 'r.client_id')
                ->where('r.company_id', $company)->orderBy('r.id');

            return [$mapping, $this->records($query, $mapping, ['name' => 'x.name', 'legal_name' => 'x.legal_name', 'trade_name' => 'x.trade_name'])];
        }
        if ($module === 'controls') {
            $rows = collect(Coverage::matrix($user, $company))->flatMap(fn ($row) => $row['cells'])->sortBy('id');

            return [$mapping, $rows->map(fn ($row) => [
                'applicable' => $row['applicable'] ? 'Sí' : 'No', 'owner_position' => $row['owner_position_id'] ? $row['owner'] : '',
            ] + Arr::only($row, array_keys($mapping)))];
        }
        $query = DB::table($module.' as r')->where('r.company_id', $company)->orderBy('r.id');

        return [$mapping, $this->records($query, $mapping)];
    }

    /** Selecciona únicamente columnas públicas. Una responsabilidad pendiente deja la celda vacía. */
    private function records(Builder $query, array $mapping, array $overrides = []): Collection
    {
        $columns = [];
        foreach (array_keys($mapping) as $field) {
            if (in_array($field, ['owner_position', 'custodian_position'], true)) {
                $query->leftJoin("positions as $field", "$field.id", "r.{$field}_id");
                $columns[] = "$field.name as $field";
            } else {
                $columns[] = $overrides[$field] ?? 'r.'.$field;
            }
        }

        return $query->get($columns)->map(fn ($row) => (array) $row);
    }

    private function visibleDecisions(User $user, int $company): array
    {
        return collect(Coverage::matrix($user, $company))->flatMap(fn ($row) => $row['cells'])->pluck('id')->all();
    }

    private function actions(User $user, int $company): iterable
    {
        $actions = DB::table('actions as a')->leftJoin('positions as p', 'p.id', 'a.owner_position_id')
            ->where('a.company_id', $company)->orderBy('a.id')
            ->get(['a.id', 'a.name', 'a.corporate_code', 'a.progress', 'a.due_on', 'p.name as owner_position']);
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
