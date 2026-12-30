<?php

namespace App\Diligence\Services;

use App\Compliance\Policies\DocumentPolicy;
use App\Diligence\Models\Answer;
use App\Diligence\Models\AnswerProposal;
use App\Diligence\Models\Questionnaire;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class QuestionnaireAssistant
{
    /** @param list<array<string,mixed>> $sources
     * @return array{id:int}
     */
    public function propose(User $actor, int $id, array $sources, string $text): array
    {
        return DB::transaction(function () use ($actor, $id, $sources, $text) {
            abort_if(! trim($text) || mb_strlen($text) > 5000, 422);
            abort_unless($this->context($actor, $id, $sources) !== null, 403);
            $proposal = AnswerProposal::create(['user_id' => $actor->id, 'answer_id' => $id, 'proposal' => $text, 'sources' => $sources]);
            Audit::record('diligence.proposed', 'answer', $id, ['proposal_id' => $proposal->id]);

            return ['id' => $proposal->id];
        });
    }

    /** @param list<array<string,mixed>> $sources */
    private function context(User $actor, int $id, array $sources): ?Answer
    {
        $answer = Answer::find($id);
        $form = $answer ? Questionnaire::find($answer->questionnaire_id) : null;
        if (! $answer || ! $form || ! $sources || $form->reviewed_at || ! $form->accessible($actor) || ! $form->canAnswer($actor, $answer)) {
            return null;
        }
        foreach ($sources as $source) {
            if ($source['company_id'] !== $form->company_id) {
                return null;
            }
            if ($source['type'] === 'evidence') {
                $file = Backing::current($source['id']);
                if (! $file || ! $file->request_id || (string) $file->number !== (string) $source['version'] || $file->company_id !== $form->company_id || ! DocumentPolicy::download($actor, $file)) {
                    return null;
                }
            } elseif ($source['type'] === 'answer') {
                $entry = Answer::find($source['id']);
                $origin = $entry ? Questionnaire::find($entry->questionnaire_id) : null;
                if (! $origin || ! $origin->reviewed_at || (string) $origin->reviewed_at !== (string) $source['version'] || $origin->company_id !== $form->company_id || ! $origin->accessible($actor)
                    || ! $entry->answer || Backing::expired($entry->versions)) {
                    return null;
                }
            } else {
                return null;
            }
        }

        return $answer;
    }

    /** @return list<array<string,mixed>> */
    public function visible(User $actor, ?int $answerId = null): array
    {
        $items = [];
        foreach (AnswerProposal::where('user_id', $actor->id)->when($answerId !== null, fn ($query) => $query->where('answer_id', $answerId))->latest('id')->get() as $proposal) {
            $answer = $this->context($actor, $proposal->answer_id, $proposal->sources);
            if (! $answer) {
                continue;
            }
            $items[] = ['id' => $proposal->id, 'question' => $answer->question, 'text' => $proposal->proposal, 'form' => $answer->questionnaire_id,
                'sources' => array_map(fn ($s) => ['id' => $s['id'], 'type' => $s['type'], 'version' => $s['version']], $proposal->sources)];
        }

        return $items;
    }

    public function edit(User $actor, int $id, ?string $text): void
    {
        DB::transaction(function () use ($actor, $id, $text) {
            $item = AnswerProposal::where('user_id', $actor->id)->lockForUpdate()->findOrFail($id);
            if ($text === null) {
                $item->delete();
            } else {
                abort_unless($this->context($actor, $item->answer_id, $item->sources) !== null, 404);
                $item->update(['proposal' => $text]);
            }
            Audit::record($text === null ? 'diligence.discarded' : 'diligence.edited', 'answer_proposal', $id);
        });
    }
}
