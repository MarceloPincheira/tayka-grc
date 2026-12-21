<?php

namespace App\Workspace\Queries;

use App\Identity\Models\Company;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class SearchQuery
{
    private const LIMIT = 100;

    // Tabla, etiqueta, permiso y destino. Los identificadores SQL provienen de esta lista cerrada.
    private const SOURCES = [
        'assets' => ['Activo', 'inventory', 'inventario'],
        'services' => ['Servicio', 'inventory', 'inventario'],
        'processes' => ['Proceso', 'inventory', 'inventario'],
        'risks' => ['Riesgo', 'risks', 'riesgos'],
        'actions' => ['Acción', 'actions', 'acciones'],
        'incidents' => ['Incidente', 'incidents', 'incidentes'],
        'audits' => ['Auditoría', 'audits', 'auditorias'],
        'evidence_requests' => ['Solicitud', 'evidence', 'evidencias'],
        'controls' => ['Control', 'control', 'controles'],
        'findings' => ['Hallazgo', 'audits', 'auditorias'],
    ];

    /**
     * @return Collection<int, covariant array{label: string, name: string, url: string, company: ?string, rank: float}>
     */
    public function results(User $actor, string $term): Collection
    {
        $matches = [];
        foreach (self::SOURCES as $table => [$label, $resource, $page]) {
            $items = $this->matches($actor, $term, $table, $resource);
            foreach ($items as $item) {
                $matches[] = [
                    'label' => $label,
                    'name' => $item->title,
                    'url' => $this->url($table, $resource, $page, $item),
                    'company_id' => $item->company_id,
                    'rank' => $item->rank,
                ];
            }
        }

        $results = collect($matches)->sortByDesc('rank')->take(self::LIMIT)->values();
        $companies = Company::whereKey($results->pluck('company_id')->unique())->pluck('name', 'id');

        return $results->map(fn ($row) => [
            'label' => $row['label'],
            'name' => $row['name'],
            'url' => $row['url'],
            'company' => $companies->get($row['company_id']),
            'rank' => $row['rank'],
        ]);
    }

    /** @return Collection<int, \stdClass> */
    private function matches(User $actor, string $term, string $table, string $resource): Collection
    {
        $field = $table === 'evidence_requests' ? 'title' : 'name';
        $name = "unaccent(lower($table.$field))";
        $search = 'unaccent(lower(?))';
        $source = $resource === 'inventory' ? InventoryQuery::visible($actor, $table) : DB::table($table);
        $query = $source->select("$table.id", "$table.$field as title")
            ->selectRaw("similarity($name, $search) as rank", [$term])
            ->whereRaw("(strpos($name, $search) > 0 OR word_similarity($search, $name) >= 0.52)", [$term, $term]);

        $this->restrictToVisible($query, $actor, $table, $resource);

        // Ningún resultado posterior al 100 de su tabla entra en los 100 primeros globales.
        return $query->orderByDesc('rank')
            ->orderBy("$table.id")
            ->orderBy('company_id')
            ->limit(self::LIMIT)
            ->get();
    }

    private function restrictToVisible(Builder $query, User $actor, string $table, string $resource): void
    {
        if ($table === 'controls') {
            $query->join('control_decisions as d', 'd.control_id', 'controls.id')
                ->join('control_scopes as s', 's.id', 'd.scope_id')
                ->addSelect('s.company_id')
                ->distinct();
            Scope::restrict($query, $actor, $resource, 'controls.id', 's.company_id');

            return;
        }

        $query->addSelect('company_id');
        if ($resource === 'inventory') {
            return;
        }

        $record = "$table.id";
        if ($table === 'findings') {
            $query->addSelect('audit_id');
            $record = 'findings.audit_id';
        }
        Scope::restrict($query, $actor, $resource, $record, "$table.company_id");
    }

    private function url(string $table, string $resource, string $page, object $item): string
    {
        $id = $item->audit_id ?? $item->id;

        return match ($resource) {
            'inventory' => '/inventario?impact='.$table.':'.$id,
            'evidence' => '/evidencias?request_id='.$id,
            'control' => '/controles?control_id='.$id.'&company_id='.$item->company_id,
            default => '/'.$page.'?id='.$id,
        };
    }
}
