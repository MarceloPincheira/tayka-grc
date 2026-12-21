<?php

namespace App\Diligence\Http\Controllers;

use App\Diligence\Actions\AnswerResponsibilities;
use App\Diligence\Actions\PrepareQuestionnaire;
use App\Diligence\Data\AssignmentData;
use App\Diligence\Data\CommitmentData;
use App\Diligence\Data\LibraryData;
use App\Diligence\Data\QuestionnaireData;
use App\Diligence\Data\ResponseData;
use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Queries\DiligenceQuery;
use App\Diligence\Services\Backing;
use App\Models\User;
use App\Risk\Actions\Treatment;
use App\Risk\Data\RiskTitleData;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class DiligenceController
{
    public function index(Request $request, DiligenceQuery $query): Response
    {
        $id = $request->validate(['id' => 'sometimes|integer|min:1'])['id'] ?? null;
        $page = $query->page($request->user(), $id);
        Audit::record('cuestionario.consulta', 'diligence_questionnaires', $id ?? 'lista');

        return Inertia::render('Diligence/Index', $page);
    }

    public function store(Request $request, PrepareQuestionnaire $action): RedirectResponse
    {
        $item = $action->create($request->user(), QuestionnaireData::validateAndCreate($request->all()));

        return redirect('/terceros?id='.$item->id);
    }

    public function rename(Request $request, int $id, PrepareQuestionnaire $action): RedirectResponse
    {
        $action->rename($request->user(), $id, RiskTitleData::validateAndCreate($request->all()));

        return back();
    }

    private function locked(int $id, User $actor, bool $manage = true): array
    {
        $item = Questionnaire::lockForUpdate()->findOrFail(Answer::whereKey($id)->value('questionnaire_id'));
        abort_unless($item->accessible($actor, $manage ? 'manage' : 'view'), 403);

        return [$item, Answer::lockForUpdate()->findOrFail($id)];
    }

    public function assign(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            [$item,$answer] = $this->locked($id, $request->user());
            abort_if($item->reviewed_at !== null, 409);
            AnswerResponsibilities::assign($item, $answer, AssignmentData::validateAndCreate($request->all()));
        });

        return back();
    }

    public function answer(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $actor = $request->user();
            [$item,$answer] = $this->locked($id, $actor, false);
            abort_unless($item->canAnswer($actor, $answer), 403);
            abort_if($item->reviewed_at !== null, 409);
            $data = ResponseData::validateAndCreate($request->all())->toArray();
            $data['versions'] = array_map('intval', $data['versions'] ?? []);
            $data['controls'] = array_map('intval', $data['controls'] ?? []);
            Backing::validate($actor, $item->company_id, $data['versions'], $data['controls']);
            $answer->update($data + ['author_id' => $actor->id, 'answered_at' => now()]);
            Audit::record('pregunta.respondida', 'diligence_answers', $id, ['versions' => $data['versions'], 'controls' => $data['controls']]);
        });

        return back();
    }

    public function review(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('oficial'), 403);
        DB::transaction(function () use ($request, $id, $actor) {
            $item = Questionnaire::lockForUpdate()->findOrFail($id);
            abort_if($item->reviewed_at !== null, 409);
            $answers = Answer::where('questionnaire_id', $id)->lockForUpdate()->get();
            if ($answers->isEmpty() || $answers->contains(fn ($row) => ! $row->answered_at)) {
                throw ValidationException::withMessages(['answer' => 'Completa y confirma todas las respuestas antes de revisar el conjunto.']);
            }
            foreach ($answers as $answer) {
                Backing::validate($actor, $item->company_id, $answer->versions, $answer->controls);
            }
            $conflicts = PrepareQuestionnaire::discrepancies($item);
            $data = $request->validate(['clarification' => ($conflicts ? 'required' : 'nullable').'|string|max:5000']);
            $item->update($data + ['reviewed_at' => now(), 'reviewer_id' => $actor->id]);
            Audit::record('cuestionario.revisado', 'diligence_questionnaires', $id, ['discrepancias' => count($conflicts)]);
        });

        return back();
    }

    public function library(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('oficial'), 403);
        DB::transaction(function () use ($request, $id, $actor) {
            [$item,$answer] = $this->locked($id, $actor);
            abort_unless($item->reviewed_at !== null, 409);
            $data = LibraryData::validateAndCreate($request->all());
            AnswerResponsibilities::library($actor, $item, $answer, $data);
        });

        return back();
    }

    public function commit(Request $request, int $id, RiskPolicy $policy, Treatment $treatment): RedirectResponse
    {
        $actor = $request->user();
        DB::transaction(function () use ($request, $id, $actor, $policy, $treatment) {
            [$item,$answer] = $this->locked($id, $actor);
            abort_unless($answer->answered_at !== null, 409);
            $data = CommitmentData::validateAndCreate($request->all())->toArray();
            $action = isset($data['action_id']) ? $policy->manage($actor, 'actions', $data['action_id']) : $treatment->create($actor, $data + ['company_id' => $item->company_id]);
            abort_unless($item->company_id === $action->company_id, 403);
            $key = ['action_id' => $action->id, 'recipient' => $item->recipient];
            $previous = DB::table('action_commitments')->where($key)->value('due_on');
            if ($previous && $previous !== $data['external_due']) {
                throw ValidationException::withMessages(['external_due' => 'La acción ya tiene otro plazo acordado con este destinatario. Se conserva '.$previous.'.']);
            }
            DB::table('action_origins')->insertOrIgnore(['action_id' => $action->id, 'origin_type' => 'answer', 'origin_id' => $id, 'created_at' => now()]);
            DB::table('action_commitments')->insertOrIgnore($key + ['due_on' => $data['external_due'], 'created_at' => now()]);
            Audit::record('accion.comprometida', 'actions', $action->id, ['answer_id' => $id, 'external_due' => $data['external_due']]);
            Treatment::checkCommitments($action->id);
        });

        return back();
    }
}
