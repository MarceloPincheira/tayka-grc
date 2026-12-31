<?php

namespace App\Workspace\Queries;

use App\Identity\Models\Company;
use App\Models\User;
use App\Workspace\Data\SearchData;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SearchQuery
{
    private const PER_PAGE = 100;

    // Tabla, etiqueta, permiso y destino. Los identificadores SQL provienen de esta lista cerrada.
    public const SOURCES = [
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
     * @return array{filters: array{type: ?string, company: ?int}, types: list<array{value: string, label: string}>,
     *     companies: list<array{id: int, name: string}>, results: list<array{label: string, name: string, ref: string, url: string, company: ?string, rank: float}>,
     *     pagination: array{current_page: int, total: int, prev_page_url: ?string, next_page_url: ?string}}
     */
    public function results(User $actor, SearchData $filters): array
    {
        $matches = $this->matchingRecords($actor, $filters->q);

        // Los filtros incluyen todas las coincidencias autorizadas, incluso las de páginas posteriores.
        $groups = (clone $matches)->select('source', 'company_id')->selectRaw('count(*) as total')
            ->groupBy('source', 'company_id')->get();
        $names = Company::whereKey($groups->pluck('company_id')->unique())->orderBy('name')->orderBy('id')->pluck('name', 'id');
        $types = $groups->pluck('source')->unique()->map(fn ($source) => [
            'value' => $source, 'label' => self::SOURCES[$source][0],
        ])->sortBy('label')->values();

        if ($filters->type !== null) {
            $matches->where('source', $filters->type);
            $groups = $groups->where('source', $filters->type);
        }
        if ($filters->company !== null) {
            $matches->where('company_id', $filters->company);
            $groups = $groups->where('company_id', $filters->company);
        }
        $selected = ['type' => $filters->type, 'company' => $filters->company];
        $page = $this->ordered($matches)
            ->paginate(self::PER_PAGE, page: $filters->page, total: $groups->sum('total'))
            ->appends(['q' => $filters->q, ...$selected]);

        $results = [];
        foreach ($page->items() as $item) {
            $results[] = [
                'ref' => "$item->source:$item->id:$item->company_id",
                ...$this->summary($item, $names->get($item->company_id)),
                'rank' => $item->rank,
            ];
        }

        return [
            'filters' => $selected,
            'types' => $types->all(),
            'companies' => $names->map(fn ($name, $id) => ['id' => $id, 'name' => $name])->values()->all(),
            'results' => $results,
            'pagination' => [
                'current_page' => $page->currentPage(),
                'total' => $page->total(),
                'prev_page_url' => $page->previousPageUrl(),
                'next_page_url' => $page->nextPageUrl(),
            ],
        ];
    }

    /** @return list<array{label: string, name: string, url: string, company: ?string}> */
    public function suggestions(User $actor, SearchData $filters): array
    {
        $items = $this->ordered($this->matchingRecords($actor, $filters->q))->limit(5)->get();
        $names = Company::whereKey($items->pluck('company_id')->unique())->pluck('name', 'id');
        $results = [];
        foreach ($items as $item) {
            $results[] = $this->summary($item, $names->get($item->company_id));
        }

        return $results;
    }

    private function matchingRecords(User $actor, string $term): Builder
    {
        $union = null;
        foreach (self::SOURCES as $table => [, $resource]) {
            $source = $this->matches($actor, $term, $table, $resource);
            $union = $union ? $union->unionAll($source) : $source;
        }

        return DB::query()->fromSub($union, 'matches');
    }

    private function ordered(Builder $matches): Builder
    {
        return $matches->orderByDesc('exact_code')->orderByDesc('rank')->orderBy('source')->orderBy('id')->orderBy('company_id');
    }

    /** @return array{label: string, name: string, url: string, company: ?string} */
    private function summary(object $item, ?string $company): array
    {
        [$label, $resource, $destination] = self::SOURCES[$item->source];

        return [
            'label' => $label,
            'name' => $item->title,
            'url' => $this->url($item->source, $resource, $destination, $item),
            'company' => $company,
        ];
    }

    /** @param list<string> $refs
     * @return array<string,array{name:string,url:string,label:string}>
     */
    public function references(User $actor, array $refs): array
    {
        $grouped = [];
        foreach ($refs as $ref) {
            [$table,$id] = explode(':', $ref);
            if (isset(self::SOURCES[$table])) {
                $grouped[$table][] = (int) $id;
            }
        }
        $visible = [];
        foreach ($grouped as $table => $ids) {
            [$label,$resource,$destination] = self::SOURCES[$table];
            $query = $this->matches($actor, '', $table, $resource)->whereIn("$table.id", $ids);
            foreach ($query->get() as $row) {
                $ref = "$table:$row->id:$row->company_id";
                if (in_array($ref, $refs, true)) {
                    $visible[$ref] = ['label' => $label, 'name' => $row->title, 'url' => $this->url($table, $resource, $destination, $row)];
                }
            }
        }

        return $visible;
    }

    private function matches(User $actor, string $term, string $table, string $resource): Builder
    {
        $field = $table === 'evidence_requests' ? 'title' : 'name';
        $name = "unaccent(lower($table.$field))";
        $search = 'unaccent(lower(?))';
        $source = $resource === 'inventory' ? InventoryQuery::visible($actor, $table) : DB::table($table);
        $target = $table === 'findings' ? 'findings.audit_id' : "$table.id";
        $code = 'unaccent(lower(controls.code))';
        $query = $source->select("$table.id", "$target as target_id")
            ->selectRaw('?::text as source', [$table])
            ->selectRaw("similarity($name, $search) as rank", [$term])
            ->where(function (Builder $match) use ($table, $name, $code, $search, $term) {
                $match->whereRaw("strpos($name, $search) > 0 OR word_similarity($search, $name) >= 0.52", [$term, $term]);
                if ($table === 'controls') {
                    $match->orWhereRaw("strpos($code, $search) > 0", [$term]);
                }
            });

        if ($table === 'controls') {
            $query->join('control_decisions as d', 'd.control_id', 'controls.id')
                ->join('control_scopes as s', 's.id', 'd.scope_id')
                ->selectRaw("controls.code || ' · ' || controls.name as title")
                ->selectRaw("$code = $search as exact_code", [$term])
                ->addSelect('s.company_id')
                ->distinct();

            return Scope::restrict($query, $actor, $resource, $target, 's.company_id');
        }

        $query->addSelect("$table.$field as title")->selectRaw('false as exact_code')->addSelect('company_id');

        return $resource === 'inventory' ? $query : Scope::restrict($query, $actor, $resource, $target, "$table.company_id");
    }

    private function url(string $table, string $resource, string $page, object $item): string
    {
        $id = $item->target_id;

        if ($table === 'findings') {
            return "/auditorias?id=$id#hallazgo-$item->id";
        }

        return match ($resource) {
            'inventory' => '/inventario?impact='.$table.':'.$id,
            'evidence' => '/evidencias?request_id='.$id,
            'control' => '/controles?control_id='.$id.'&company_id='.$item->company_id,
            default => '/'.$page.'?id='.$id,
        };
    }
}
