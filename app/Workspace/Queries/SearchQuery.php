<?php

namespace App\Workspace\Queries;

use App\Identity\Models\Company;
use App\Models\User;
use App\Workspace\Data\SearchData;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type DocumentMatch array{rank:float, exact_code:bool, url:string, status:string, name?:string, page?:int, unit?:string, period?:string, control?:?string, method?:string, semantic?:bool, snippet:list<array{text:string,match:bool}>}
 */
final class SearchQuery
{
    private const PER_PAGE = 100;

    public function __construct(private DocumentSearchQuery $documents, private EvidenceSearchQuery $evidence) {}

    // Tabla, etiqueta, permiso y destino. Los identificadores SQL provienen de esta lista cerrada.
    public const SOURCES = [
        'evidence_files' => ['Evidencia', 'evidence', 'evidencias'],
        'documents' => ['Documento', 'document', 'evidencias'],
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
     *     companies: list<array{id: int, name: string}>, results: list<array{label: string, name: string, ref: string, url: string, company: ?string, rank: float, status?:string, snippet?:list<array{text:string,match:bool}>}>,
     *     pagination: array{current_page: int, total: int, prev_page_url: ?string, next_page_url: ?string}}
     */
    public function results(User $actor, SearchData $filters): array
    {
        [$matches, $documents] = $this->matchingRecords($actor, $filters->q);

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
                ...$this->summary($item, $names->get($item->company_id), $documents),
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

    /** @return list<array{label: string, name: string, url: string, company: ?string, status?:string, snippet?:list<array{text:string,match:bool}>}> */
    public function suggestions(User $actor, SearchData $filters): array
    {
        [$matches, $documents] = $this->matchingRecords($actor, $filters->q);
        $items = $this->ordered($matches)->limit(5)->get();
        $names = Company::whereKey($items->pluck('company_id')->unique())->pluck('name', 'id');
        $results = [];
        foreach ($items as $item) {
            $results[] = $this->summary($item, $names->get($item->company_id), $documents);
        }

        return $results;
    }

    /** @return array{Builder, array<int,DocumentMatch>} */
    private function matchingRecords(User $actor, string $term): array
    {
        $terms = new SearchTerms($term);
        $evidence = $this->evidence->matches($actor, $term);
        $ranking = SemanticRanking::forQuery($term);
        if ($ranking) {
            // La primera inferencia puede haber tardado aun cuando no haya coincidencias.
            $remaining = $this->records($actor->refresh(), $term, $terms, true);
            foreach ($remaining->cursor() as $row) {
                $ranking->add("$row->source:$row->id", $row->title);
            }
        }
        $documents = $this->documents->matches($actor, $terms, $ranking);

        if ($evidence) {
            // Ambas fuentes comparten la clave de versión. Volver a filtrar si el resto de la búsqueda tardó.
            $documents += $ranking ? $this->evidence->revalidate($actor, $evidence) : $evidence;
        }

        // Construir las consultas finales con permisos actuales, incluso si caducan durante la inferencia.
        $union = DB::query()->fromSub($this->records($actor, $term, $terms), 'direct')
            ->selectRaw('direct.*, false as semantic');
        $hits = [];
        foreach ($ranking?->results() ?? [] as $key => $hit) {
            [$source, $id] = explode(':', $key);
            if ($source !== 'documents') {
                $hits[] = ['source' => $source, 'id' => (int) $id, 'rank' => $hit['rank']];
            }
        }
        if ($hits) {
            $union->unionAll(DB::query()
                ->fromRaw('jsonb_to_recordset(?::jsonb) as hit(source text, id bigint, rank real)', [json_encode($hits, JSON_THROW_ON_ERROR)])
                ->joinSub($this->records($actor, $term, $terms, true), 'r', fn ($join) => $join
                    ->on('r.source', '=', 'hit.source')->on('r.id', '=', 'hit.id'))
                ->selectRaw('r.id, r.target_id, r.source, hit.rank, r.title, r.exact_code, r.company_id, true as semantic'));
        }

        // El texto privado y los fragmentos quedan en memoria. PostgreSQL ordena y pagina todas las fuentes juntas.
        if ($documents) {
            $scores = [];
            foreach ($documents as $id => $match) {
                $scores[] = ['id' => $id, 'rank' => $match['rank'], 'exact_code' => $match['exact_code'], 'semantic' => $match['semantic'] ?? false, 'source' => isset($match['page']) ? 'evidence_files' : 'documents'];
            }
            $union->unionAll(DB::query()
                ->fromRaw('jsonb_to_recordset(?::jsonb) as hit(id bigint, rank real, exact_code boolean, semantic boolean, source text)', [json_encode($scores, JSON_THROW_ON_ERROR)])
                ->join('document_versions as v', 'v.id', 'hit.id')
                ->selectRaw('v.id, v.id as target_id, hit.source, hit.rank, v.title, hit.exact_code, v.company_id, hit.semantic'));
        }

        return [DB::query()->fromSub($union, 'matches'), $documents];
    }

    private function records(User $actor, string $term, SearchTerms $terms, bool $remaining = false): Builder
    {
        $union = null;
        foreach (self::SOURCES as $table => [, $resource]) {
            if (in_array($table, ['documents', 'evidence_files'], true)) {
                continue;
            }
            $source = $this->matches($actor, $term, $table, $resource, $terms->words, $remaining);
            $union = $union ? $union->unionAll($source) : $source;
        }

        return $union;
    }

    private function ordered(Builder $matches): Builder
    {
        return $matches->orderByDesc('exact_code')->orderBy('semantic')->orderByDesc('rank')->orderBy('source')->orderBy('id')->orderBy('company_id');
    }

    /**
     * @param  array<int,DocumentMatch>  $documents
     * @return array{label: string, name: string, url: string, company: ?string, status?:string, snippet?:list<array{text:string,match:bool}>}
     */
    private function summary(object $item, ?string $company, array $documents): array
    {
        [$label, $resource, $destination] = self::SOURCES[$item->source];

        if ($item->source === 'evidence_files') {
            $doc = $documents[$item->id];

            return ['label' => $label, 'company' => $company, 'name' => $doc['name'], 'status' => $doc['status'],
                'page' => $doc['page'], 'unit' => $doc['unit'], 'method' => $doc['method'], 'control' => $doc['control'] ?? null, 'period' => $doc['period'],
                'url' => $doc['url'], 'snippet' => $doc['snippet'], ...($item->semantic ? ['semantic' => true] : [])];
        }

        if ($item->source === 'documents') {
            $doc = $documents[$item->id];

            return [
                ...($item->semantic ? ['semantic' => true] : []),
                'label' => $label, 'name' => $item->title, 'company' => $company, 'url' => $doc['url'],
                'status' => $doc['status'], 'snippet' => $doc['snippet'],
            ];
        }

        return [
            ...($item->semantic ? ['semantic' => true] : []),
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
        $actor->refresh();
        $grouped = [];
        foreach ($refs as $ref) {
            [$table,$id] = explode(':', $ref);
            if (isset(self::SOURCES[$table])) {
                $grouped[$table][] = (int) $id;
            }
        }
        $visible = [];
        foreach ($grouped as $table => $ids) {
            if ($table === 'evidence_files') {
                foreach ($this->evidence->references($actor, $ids) as $id => $file) {
                    $ref = "evidence_files:$id:".$file['company_id'];
                    if (in_array($ref, $refs, true)) {
                        $visible[$ref] = ['label' => 'Evidencia', 'name' => $file['name'], 'url' => $file['url']];
                    }
                }

                continue;
            }
            if ($table === 'documents') {
                $visible += $this->documents->references($actor, $refs);

                continue;
            }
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

    /** @param list<string> $words */
    private function matches(User $actor, string $term, string $table, string $resource, array $words = [], bool $remaining = false): Builder
    {
        $field = $table === 'evidence_requests' ? 'title' : 'name';
        $name = "unaccent(lower($table.$field))";
        $search = 'unaccent(lower(?))';
        $source = $resource === 'inventory' ? InventoryQuery::visible($actor, $table) : DB::table($table);
        $target = $table === 'findings' ? 'findings.audit_id' : "$table.id";
        $code = 'unaccent(lower(controls.code))';
        $query = $source->select("$table.id", "$target as target_id")
            ->selectRaw('?::text as source', [$table])
            ->selectRaw("similarity($name, $search) as rank", [$term]);
        $direct = function (Builder $match) use ($table, $name, $code, $search, $term, $words) {
            $match->whereRaw("strpos($name, $search) > 0 OR word_similarity($search, $name) >= 0.52", [$term, $term]);
            if (count($words) > 1) {
                $match->orWhere(function (Builder $all) use ($words, $name) {
                    foreach ($words as $word) {
                        $all->whereRaw("strpos($name, ?) > 0", [$word]);
                    }
                });
            }
            if ($table === 'controls') {
                $match->orWhereRaw("strpos($code, $search) > 0", [$term]);
            }
        };
        if ($remaining) {
            $query->whereNot($direct);
        } else {
            $query->where($direct);
        }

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
