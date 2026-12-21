<?php

namespace App\Diligence\Queries;

use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\Backing;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Queries\RiskQuery;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final readonly class QuestionnaireAnswersQuery
{
    public function __construct(
        private User $actor,
        private Questionnaire $item,
        private QuestionnaireBackingQuery $backing,
    ) {}

    /**
     * @param  Collection<int, Answer>  $answers
     * @return Collection<int, covariant array{id: int, question: string, editable: bool, stale: list<int>, ...}>
     */
    public function rows(Collection $answers, ?Questionnaire $previous, bool $manage): Collection
    {
        $positionIds = $answers->pluck('owner_position_id')->filter()->unique()->all();
        $owners = Position::options($positionIds)->pluck('name', 'id');
        $areas = DB::table('areas')->whereIn('id', $answers->pluck('area_id'))->pluck('name', 'id');
        $questions = $previous?->answers()->pluck('question', 'id');
        $actions = $this->commitments($answers);
        $library = $this->library($answers);
        $suggestions = $library->filter(fn ($entry) => ! $entry->invalidated_at
            && ! Backing::expired(json_decode($entry->versions, true)));

        $rows = [];
        foreach ($answers as $answer) {
            $published = $library->where('answer_id', $answer->id);
            $rows[] = $answer->only([
                'id', 'code', 'question', 'comparison', 'answer', 'metric', 'value', 'answered_at',
                'owner_position_id', 'due_on',
            ]) + [
                'owner' => $owners->get($answer->owner_position_id) ?? ($answer->owner_id ? 'Cargo pendiente' : null),
                'area' => $areas->get($answer->area_id),
                'area_id' => $manage && ! $this->item->reviewed_at ? $answer->area_id : null,
                'editable' => ! $this->item->reviewed_at && ($manage || $this->item->canAnswer($this->actor, $answer)),
                'suggestions' => $this->suggestions($answer, $suggestions),
                'actions' => $actions->get($answer->id, collect()),
                'previous_question' => $questions?->get($answer->previous_id),
                'published' => $published->pluck('scope')->values(),
                'libraryOwners' => $published->pluck('owner', 'scope'),
                ...$this->references($answer),
            ];
        }

        return collect($rows);
    }

    /**
     * @return array{
     *     versions: list<int>, controls: list<int>, previewable_versions: list<int>, stale: list<int>,
     *     replacements: list<array{from: int, to: int}>
     * }
     */
    private function references(Answer $answer): array
    {
        $versions = $this->backing->visibleVersions($answer->versions);
        $stale = Backing::expired($versions);

        return [
            'versions' => $versions,
            'controls' => $this->backing->visibleControls($answer->controls),
            'previewable_versions' => $this->backing->previewableVersions($versions),
            'stale' => $stale,
            'replacements' => $this->backing->replacements($stale),
        ];
    }

    /**
     * @param  Collection<int, Answer>  $answers
     * @return Collection<array-key, Collection<int, stdClass>>
     */
    private function commitments(Collection $answers): Collection
    {
        $company = $this->item->company_id;
        $tasks = RiskQuery::actions()
            ->join('action_origins as o', 'actions.id', 'o.action_id')
            ->join('action_commitments as c', 'actions.id', 'c.action_id')
            ->where('o.origin_type', 'answer')
            ->whereIn('o.origin_id', $answers->pluck('id'))
            ->where('c.recipient', $this->item->recipient)
            ->where('actions.company_id', $company)
            ->addSelect('c.due_on as external_due', 'o.origin_id as answer_id')
            ->get()
            ->filter(fn ($task) => $this->actor->allows('view', 'actions', $task->id, $company));

        $byAnswer = $tasks->groupBy('answer_id');
        foreach ($tasks as $task) {
            unset($task->answer_id);
        }

        return $byAnswer;
    }

    /**
     * @param  Collection<int, Answer>  $answers
     * @return Collection<int, stdClass>
     */
    private function library(Collection $answers): Collection
    {
        return DB::table('diligence_library as l')
            ->join('diligence_answers as a', 'a.id', 'l.answer_id')
            ->join('diligence_questionnaires as q', 'q.id', 'a.questionnaire_id')
            ->leftJoin('positions as p', 'p.id', 'l.owner_position_id')
            ->where(fn ($query) => $query->where('q.company_id', $this->item->company_id)
                ->orWhere('l.scope', 'corporativo'))
            ->where('q.direction', $this->item->direction)
            ->whereIn('a.question', $answers->pluck('question'))
            ->orderByDesc('l.id')
            ->get([
                'l.id', 'l.answer_id', 'l.scope', 'l.invalidated_at', 'p.name as owner', 'a.question',
                'a.answer', 'a.versions', 'a.controls', 'q.company_id',
            ]);
    }

    /**
     * @param  Collection<int, stdClass>  $available
     * @return list<array{id: int, scope: string, answer: ?string, versions: list<int>, controls: list<int>}>
     */
    private function suggestions(Answer $answer, Collection $available): array
    {
        $choices = $available->where('question', $answer->question)->where('answer_id', '!=', $answer->id);
        $permitted = array_column($this->backing->available, 'id');
        $result = [];
        foreach ($choices as $entry) {
            // Las sugerencias corporativas comparten la respuesta, nunca referencias de otra empresa.
            $sameCompany = $entry->company_id === $this->item->company_id;
            $result[] = [
                'id' => $entry->id,
                'scope' => $entry->scope,
                'answer' => $entry->answer,
                'versions' => $sameCompany
                    ? array_values(array_intersect(json_decode($entry->versions, true), $permitted))
                    : [],
                'controls' => $sameCompany ? $this->backing->visibleControls(json_decode($entry->controls, true)) : [],
            ];
        }

        return $result;
    }
}
