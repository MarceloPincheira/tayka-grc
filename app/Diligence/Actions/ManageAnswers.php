<?php

namespace App\Diligence\Actions;

use App\Diligence\Data\AssignmentData;
use App\Diligence\Data\CommitmentData;
use App\Diligence\Data\LibraryData;
use App\Diligence\Data\ResponseData;
use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\Backing;
use App\Models\User;
use App\Risk\Actions\Treatment;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageAnswers
{
    public function __construct(
        private RiskPolicy $policy,
        private Treatment $treatment,
    ) {}

    /** @param Closure(): AssignmentData $validate */
    public function assign(User $actor, int $id, Closure $validate): void
    {
        DB::transaction(function () use ($actor, $id, $validate) {
            [$item, $answer] = $this->lockedAnswer($actor, $id, 'manage', 'diligence.assign');
            abort_if($item->reviewed_at !== null, 409);
            AnswerResponsibilities::assign($item, $answer, $validate());
        });
    }

    /** @param Closure(): ResponseData $validate */
    public function answer(User $actor, int $id, Closure $validate): void
    {
        DB::transaction(function () use ($actor, $id, $validate) {
            [$item, $answer] = $this->lockedAnswer($actor, $id, 'view');
            abort_unless($item->canAnswer($actor, $answer), 403);
            abort_if($item->reviewed_at !== null, 409);

            $response = $validate();
            $versions = array_map('intval', $response->versions);
            $controls = array_map('intval', $response->controls);
            Backing::validate($actor, $item->company_id, $versions, $controls);

            $answer->update([
                'answer' => $response->answer,
                'metric' => $response->metric,
                'value' => $response->value,
                'versions' => $versions,
                'controls' => $controls,
                'author_id' => $actor->id,
                'answered_at' => now(),
            ]);
            Audit::record('pregunta.respondida', 'diligence_answers', $id, [
                'versions' => $versions,
                'controls' => $controls,
            ]);
        });
    }

    /** @param Closure(bool): array{clarification?: ?string} $validate */
    public function review(User $actor, int $id, Closure $validate): void
    {
        abort_unless($actor->hasRole('oficial'), 403);
        DB::transaction(function () use ($actor, $id, $validate) {
            $item = Questionnaire::query()->lockForUpdate()->findOrFail($id);
            abort_if($item->reviewed_at !== null, 409);
            $this->verifyAnswers($item, $actor);

            $conflicts = PrepareQuestionnaire::discrepancies($item);
            $data = $validate((bool) $conflicts);
            $item->update($data + ['reviewed_at' => now(), 'reviewer_id' => $actor->id]);
            Audit::record('cuestionario.revisado', 'diligence_questionnaires', $id, [
                'discrepancias' => count($conflicts),
            ]);
        });
    }

    private function verifyAnswers(Questionnaire $item, User $actor): void
    {
        $answers = $item->answers()->lockForUpdate()->get();
        if ($answers->isEmpty() || $answers->contains(fn ($row) => ! $row->answered_at)) {
            throw ValidationException::withMessages([
                'answer' => 'Completa y confirma todas las respuestas antes de revisar el conjunto.',
            ]);
        }

        foreach ($answers as $answer) {
            Backing::validate($actor, $item->company_id, $answer->versions, $answer->controls);
        }
    }

    /** @param Closure(): LibraryData $validate */
    public function library(User $actor, int $id, Closure $validate): void
    {
        abort_unless($actor->hasRole('oficial'), 403);
        DB::transaction(function () use ($actor, $id, $validate) {
            [$item, $answer] = $this->lockedAnswer($actor, $id);
            abort_unless($item->reviewed_at !== null, 409);
            AnswerResponsibilities::library($actor, $item, $answer, $validate());
        });
    }

    /** @param Closure(): CommitmentData $validate */
    public function commit(User $actor, int $id, Closure $validate): void
    {
        DB::transaction(function () use ($actor, $id, $validate) {
            [$item, $answer] = $this->lockedAnswer($actor, $id, 'manage', 'diligence.commit');
            abort_unless($answer->answered_at !== null, 409);

            $data = $validate();
            $action = $data->action_id !== null
                ? $this->policy->manage($actor, 'actions', $data->action_id)
                : $this->treatment->create($actor, $data->toArray() + ['company_id' => $item->company_id]);
            abort_unless($item->company_id === $action->company_id, 403);

            $this->recordCommitment($item->recipient, $id, $action->id, $data->external_due);
            Treatment::checkCommitments($action->id);
        });
    }

    private function recordCommitment(string $recipient, int $answerId, int $actionId, string $due): void
    {
        $key = ['action_id' => $actionId, 'recipient' => $recipient];
        $previous = DB::table('action_commitments')->where($key)->value('due_on');
        if ($previous && $previous !== $due) {
            throw ValidationException::withMessages([
                'external_due' => "La acción ya tiene otro plazo acordado con este destinatario. Se conserva $previous.",
            ]);
        }

        DB::table('action_origins')->insertOrIgnore([
            'action_id' => $actionId,
            'origin_type' => 'answer',
            'origin_id' => $answerId,
            'created_at' => now(),
        ]);
        DB::table('action_commitments')->insertOrIgnore($key + ['due_on' => $due, 'created_at' => now()]);
        Audit::record('accion.comprometida', 'actions', $actionId, [
            'answer_id' => $answerId,
            'external_due' => $due,
        ]);
    }

    /**
     * Todas las escrituras bloquean primero el cuestionario. La validación viene después de autorizar el cambio.
     *
     * @return array{Questionnaire, Answer}
     */
    private function lockedAnswer(User $actor, int $id, string $permission = 'manage', ?string $code = null): array
    {
        $questionnaireId = Answer::query()->whereKey($id)->value('questionnaire_id');
        $item = Questionnaire::query()->lockForUpdate()->findOrFail($questionnaireId);
        abort_unless($item->accessible($actor, $permission, $code), 403);

        return [$item, $item->answers()->lockForUpdate()->findOrFail($id)];
    }
}
