<?php

namespace App\Workspace\Queries;

use App\Compliance\Queries\SearchableDocuments;
use App\Compliance\Services\DocumentSearchText;
use App\Models\User;

final class DocumentSearchQuery
{
    private const STATUSES = [
        'draft' => 'Borrador', 'review' => 'En revisión', 'approved' => 'Aprobado', 'published' => 'Publicado',
    ];

    public function __construct(private SearchableDocuments $library, private DocumentSearchText $texts) {}

    /**
     * @return array<int,array{rank:float, exact_code:bool, url:string, status:string, semantic?:bool, snippet:list<array{text:string,match:bool}>}>
     */
    public function matches(User $actor, SearchTerms $terms, ?SemanticRanking $ranking): array
    {
        $matches = [];
        $versions = $this->library->forUser($actor);
        foreach ($this->texts->texts($versions) as $id => $text) {
            $version = $versions->get($id);
            if (! $version) {
                continue;
            }
            $match = $terms->document($version->title, $text, $version->document_id);
            if ($match) {
                $matches[$id] = $match;
            } else {
                $ranking?->add("documents:$id", $version->title, $text);
            }
        }

        if ($ranking) {
            $scores = $ranking->results();
            $versions = $this->library->forUser($actor->refresh());
            foreach ($versions as $id => $version) {
                $hit = $scores["documents:$id"] ?? null;
                if ($hit) {
                    $matches[$id] = [
                        'rank' => $hit['rank'], 'exact_code' => false, 'semantic' => true,
                        'snippet' => [['text' => $hit['passage'], 'match' => false]],
                    ];
                }
            }
        }
        foreach ($matches as $id => $match) {
            $version = $versions->get($id);
            if ($version) {
                $matches[$id] += ['url' => $version->search_url, 'status' => self::STATUSES[$version->status]];
            } else {
                unset($matches[$id]);
            }
        }

        return $matches;
    }

    /**
     * @param  list<string>  $refs
     * @return array<string,array{name:string,url:string,label:string}>
     */
    public function references(User $actor, array $refs): array
    {
        $records = [];
        foreach ($this->library->forUser($actor) as $v) {
            $ref = "documents:$v->id:$v->company_id";
            if (in_array($ref, $refs, true)) {
                $records[$ref] = ['name' => $v->title, 'url' => $v->search_url, 'label' => 'Documento'];
            }
        }

        return $records;
    }
}
