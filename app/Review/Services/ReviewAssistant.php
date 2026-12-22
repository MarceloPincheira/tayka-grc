<?php

namespace App\Review\Services;

use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Review\Models\ReviewCut;
use App\Review\Models\ReviewSuggestion;
use App\Review\Policies\ReviewPolicy;
use App\Review\Queries\DocumentReview;
use App\Review\Queries\HistoricalReview;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ReviewAssistant
{
    /** @return array{company_id:int,classification:string,version:string,text:string} */
    public function share(User $actor, string $type, int $id): array
    {
        if ($type === 'revision') {
            $v = ReviewPolicy::version($actor, $id);

            return ['company_id' => $v->company_id, 'classification' => $v->classification ?? 'restricted', 'version' => (string) $v->number, 'text' => DocumentReview::text($v)];
        }
        if ($type === 'decision') {
            $d = Coverage::decisions()->where('d.id', $id)->first();
            abort_unless($d && Coverage::visibleTo($actor, $d->control_id, $d->company_id), 403);
            $text = "$d->code · $d->name · $d->service · $d->justification";

            return ['company_id' => $d->company_id, 'classification' => 'restricted', 'version' => hash('sha256', $text), 'text' => $text];
        }
        abort_unless($type === 'corte', 403);
        $cut = ReviewCut::query()->find($id);
        abort_unless($cut !== null, 403);
        $audit = ReviewPolicy::audit($actor, $cut->audit_id);
        $view = HistoricalReview::read($actor, $audit, $cut, true);
        unset($view['metrics'],$view['suggestions']);

        return ['company_id' => $audit->company_id, 'classification' => 'restricted', 'version' => (string) $id, 'text' => json_encode($view, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
    }

    /**
     * @param  array<int,array<string,mixed>>  $sources
     * @return array{id:int}
     */
    public function propose(User $actor, string $type, int $id, array $sources, string $text): array
    {
        abort_unless(in_array($type, ['revision', 'corte'], true) && trim($text) !== '' && mb_strlen($text) <= 12000, 422);
        $target = $this->share($actor, $type, $id);
        $safe = [];
        $distinct = [];
        foreach ($sources as $source) {
            abort_unless($type === 'revision' ? in_array($source['type'], ['decision', 'revision'], true) : ($source['type'] === 'corte' && (int) $source['id'] === $id), 422);
            $fresh = $this->share($actor, $source['type'], $source['id']);
            abort_unless($target['company_id'] === $fresh['company_id'] && $fresh['version'] === $source['version'] && $source['fragment'] !== '' && str_contains($fresh['text'], $source['fragment']), 403);
            $distinct[$source['type'].'.'.$source['id']] = true;
            $safe[] = array_intersect_key($source, array_flip(['type', 'id', 'version', 'fragment']));
        }
        abort_if($type === 'revision' && (! isset($distinct["revision.$id"]) || count($distinct) < 2), 422);

        return DB::transaction(function () use ($actor, $type, $id, $safe, $text) {
            $row = new ReviewSuggestion;
            $row->forceFill(['type' => $type, 'target' => $id, 'user_id' => $actor->id, 'sources' => $safe, 'text' => $text, 'created_at' => now()])->saveOrFail();
            Audit::record('review.suggestion', $type, $id, ['id' => $row->id]);

            return ['id' => $row->id];
        });
    }

    /** @return list<array<string,mixed>> */
    public static function visible(User $actor, string $type, int $id): array
    {
        $result = [];
        foreach (ReviewSuggestion::query()->where(['user_id' => $actor->id, 'type' => $type, 'target' => $id])->get() as $row) {
            try {
                foreach ($row->sources as $source) {
                    $fresh = (new self)->share($actor, $source['type'], $source['id']);
                    if ($fresh['version'] !== $source['version'] || ! str_contains($fresh['text'], $source['fragment'])) {
                        continue 2;
                    }
                }
                $result[] = $row->only(['id', 'sources', 'text', 'accepted', 'decision', 'decided_at']) + ['unsupported' => ! $row->sources];
            } catch (HttpExceptionInterface) {
                continue;
            }
        }

        return $result;
    }

    /** @param array<string,mixed> $f */
    public static function decide(User $actor, string $type, int $id, array $f): void
    {
        $row = ReviewSuggestion::query()->where(['user_id' => $actor->id, 'type' => $type, 'target' => $id])->whereNull('accepted')->lockForUpdate()->findOrFail($f['id']);
        abort_unless(collect(self::visible($actor, $type, $id))->contains('id', $row->id), 403);
        abort_if($f['accept'] && ! $row->sources, 422);
        $row->forceFill(['decision' => $f['text'], 'accepted' => $f['accept'], 'decided_at' => now()])->saveOrFail();
    }
}
