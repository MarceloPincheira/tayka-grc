<?php

namespace App\Workspace\Actions;

use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\SearchData;
use App\Workspace\Models\SavedEvidenceSearch;
use App\Workspace\Queries\EvidenceSearchQuery;
use App\Workspace\Queries\SemanticRanking;
use Illuminate\Support\Facades\DB;

final class SavedEvidenceSearches
{
    public function __construct(private EvidenceSearchQuery $evidence) {}

    /** @return list<array{id:int, q:string, company:?int, created:string}> */
    public function listing(User $actor): array
    {
        $searches = SavedEvidenceSearch::owned($actor)->latest('id')
            ->get(['id', 'criteria', 'created_at'])
            ->map(fn (SavedEvidenceSearch $item) => $item->summary());
        Audit::record('evidence_search.listed', 'saved_evidence_search', 'list');

        return $searches->values()->all();
    }

    public function save(User $actor, SearchData $criteria): SavedEvidenceSearch
    {
        $semantic = SemanticRanking::forQuery($criteria->q) !== null;
        $matches = $this->evidence->matches($actor, $criteria->q, $criteria->company, $semantic);
        $reference = array_map(static fn (array $item) => $item['revision'], $matches);

        return DB::transaction(function () use ($actor, $criteria, $reference, $semantic) {
            $saved = SavedEvidenceSearch::create([
                'user_id' => $actor->id,
                'criteria' => ['q' => $criteria->q, 'company' => $criteria->company, 'semantic' => $semantic],
                'reference' => $reference,
            ]);
            Audit::record('evidence_search.saved', 'saved_evidence_search', $saved->id);

            return $saved;
        });
    }

    /** @return array<string, list<array{name:string, url:string}>> */
    public function compare(User $actor, int $id): array
    {
        $saved = SavedEvidenceSearch::owned($actor)->findOrFail($id);
        $criteria = $saved->criteria;
        $before = $saved->reference;
        $after = $this->evidence->matches($actor, $criteria['q'], $criteria['company'], $criteria['semantic']);

        // Una pérdida de acceso nunca se cuenta como una baja de coincidencia.
        $visible = $this->evidence->references($actor, array_keys($before + $after));
        if ($criteria['company'] !== null) {
            $visible = array_filter($visible, fn ($item) => $item['company_id'] === $criteria['company']);
        }
        $changes = ['added' => [], 'changed' => [], 'removed' => [], 'unchanged' => []];
        foreach ($after as $version => $match) {
            if (! isset($visible[$version])) {
                continue;
            }
            $group = match (true) {
                ! isset($before[$version]) => 'added',
                $match['revision'] !== $before[$version] => 'changed',
                default => 'unchanged',
            };
            $changes[$group][] = ['name' => $visible[$version]['name'], 'url' => $match['url']];
        }
        foreach (array_diff_key($before, $after) as $version => $revision) {
            if (isset($visible[$version])) {
                $changes['removed'][] = ['name' => $visible[$version]['name'], 'url' => $visible[$version]['url']];
            }
        }
        Audit::record('evidence_search.compared', 'saved_evidence_search', $saved->id);

        return $changes;
    }

    public function remove(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            SavedEvidenceSearch::owned($actor)->lockForUpdate()->findOrFail($id)->delete();
            Audit::record('evidence_search.deleted', 'saved_evidence_search', $id);
        });
    }
}
