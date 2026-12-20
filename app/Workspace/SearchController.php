<?php

namespace App\Workspace;

use App\Support\Audit;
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
        $inventory = Scope::companies($user, 'inventory')->pluck('id');
        foreach ($resources as $table => [$label,$resource,$page]) {
            $field = $table === 'evidence_requests' ? 'title' : 'name';
            $name = "unaccent(lower($table.$field))";
            $query = DB::table($table)->select("$table.id", "$table.$field as title")
                ->selectRaw("similarity($name,unaccent(lower(?))) as rank", [$q])
                ->whereRaw("(strpos($name,unaccent(lower(?))) > 0 OR word_similarity(unaccent(lower(?)),$name) >= 0.52)", [$q, $q]);
            if ($table === 'controls') {
                $query->join('control_decisions as d', 'd.control_id', 'controls.id')->join('control_scopes as s', 's.id', 'd.scope_id')->addSelect('s.company_id')->distinct();
            } else {
                $query->addSelect('company_id');
            }
            if ($resource === 'inventory') {
                $query->whereIn('company_id', $inventory);
            }
            if ($table === 'findings') {
                $query->addSelect('audit_id');
            }
            if ($table === 'evidence_requests') {
                $query->addSelect('owner_id');
            }
            foreach ($query->orderByDesc('rank')->cursor() as $item) {
                $id = $item->audit_id ?? $item->id;
                if (($item->owner_id ?? null) !== $user->id && ! $user->allows('view', $resource, $id, $item->company_id)) {
                    continue;
                }
                $url = match ($resource) {
                    'inventory' => '/inventario?impact='.$table.':'.$id,
                    'evidence' => '/evidencias?request_id='.$id,
                    'control' => '/controles?control_id='.$id.'&company_id='.$item->company_id,
                    default => '/'.$page.'?id='.$id,
                };
                $results[] = ['label' => $label, 'name' => $item->title, 'url' => $url, 'rank' => $item->rank];
                if (count($results) >= 100) {
                    break 2;
                }
            }
        }
        $results = collect($results)->sortByDesc('rank')->values();
        Audit::record('search.read', 'search', 'query', ['length' => mb_strlen($q), 'matches' => $results->count()]);

        return Inertia::render('Workspace/Search', compact('q', 'results'));
    }
}
