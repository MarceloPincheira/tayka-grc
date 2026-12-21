<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class SearchController
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $q = $request->validate(['q' => 'required|string|min:2|max:100'])['q'];
        $results = [];
        $resources = [
            'assets' => ['Activo', 'inventory', 'inventario'], 'services' => ['Servicio', 'inventory', 'inventario'],
            'processes' => ['Proceso', 'inventory', 'inventario'], 'risks' => ['Riesgo', 'risks', 'riesgos'],
            'actions' => ['Acción', 'actions', 'acciones'], 'incidents' => ['Incidente', 'incidents', 'incidentes'],
            'audits' => ['Auditoría', 'audits', 'auditorias'], 'evidence_requests' => ['Solicitud', 'evidence', 'evidencias'],
            'controls' => ['Control', 'control', 'controles'], 'findings' => ['Hallazgo', 'audits', 'auditorias'],
        ];
        foreach ($resources as $table => [$label,$resource,$page]) {
            $field = $table === 'evidence_requests' ? 'title' : 'name';
            $name = "unaccent(lower($table.$field))";
            $source = $resource === 'inventory' ? InventoryQuery::visible($user, $table) : DB::table($table);
            $query = $source->select("$table.id", "$table.$field as title")
                ->selectRaw("similarity($name,unaccent(lower(?))) as rank", [$q])
                ->whereRaw("(strpos($name,unaccent(lower(?))) > 0 OR word_similarity(unaccent(lower(?)),$name) >= 0.52)", [$q, $q]);
            if ($table === 'controls') {
                $query->join('control_decisions as d', 'd.control_id', 'controls.id')->join('control_scopes as s', 's.id', 'd.scope_id')->addSelect('s.company_id')->distinct();
            } else {
                $query->addSelect('company_id');
            }
            if ($resource !== 'inventory') {
                Scope::restrict($query, $user, $resource, $table === 'findings' ? 'findings.audit_id' : "$table.id",
                    $table === 'controls' ? 's.company_id' : "$table.company_id");
            }
            if ($table === 'findings') {
                $query->addSelect('audit_id');
            }
            // Ningún resultado posterior al 100 de su tabla puede entrar en los 100 primeros globales.
            foreach ($query->orderByDesc('rank')->orderBy("$table.id")->orderBy('company_id')->limit(100)->get() as $item) {
                $id = $item->audit_id ?? $item->id;
                $url = match ($resource) {
                    'inventory' => '/inventario?impact='.$table.':'.$id,
                    'evidence' => '/evidencias?request_id='.$id,
                    'control' => '/controles?control_id='.$id.'&company_id='.$item->company_id,
                    default => '/'.$page.'?id='.$id,
                };
                $results[] = ['label' => $label, 'name' => $item->title, 'url' => $url, 'company_id' => $item->company_id, 'rank' => $item->rank];
            }
        }
        $results = collect($results)->sortByDesc('rank')->take(100)->values();
        $companies = DB::table('companies')->whereIn('id', $results->pluck('company_id')->unique())->pluck('name', 'id');
        $results = $results->map(fn ($row) => [
            'label' => $row['label'], 'name' => $row['name'], 'url' => $row['url'],
            'company' => $companies->get($row['company_id']), 'rank' => $row['rank'],
        ]);
        Audit::record('search.read', 'search', 'query', ['length' => mb_strlen($q), 'matches' => $results->count()]);

        return Inertia::render('Workspace/Search', compact('q', 'results'));
    }
}
