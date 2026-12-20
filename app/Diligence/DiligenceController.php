<?php

namespace App\Diligence;

use App\Models\User;
use App\Risk\RiskPolicy;
use App\Risk\Treatment;
use App\Support\Audit;
use App\Support\Inbox;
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
            $data = $request->validate(['owner_id' => 'required|integer', 'area_id' => 'required|integer', 'due_on' => 'required|date_format:Y-m-d']);
            $owner = User::findOrFail($data['owner_id']);
            $member = DB::table('assignments')->where(['person_id' => $owner->person_id, 'company_id' => $item->company_id, 'area_id' => $data['area_id']])
                ->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->exists();
            if (! $member || ! $item->accessible($owner) || ! $item->accessible($owner, 'update')) {
                throw ValidationException::withMessages(['owner_id' => 'Selecciona una persona asignada al área y empresa con permisos de consulta y actualización de terceros.']);
            }
            $answer->update($data + ['answered_at' => null]);
            Audit::record('pregunta.asignada', 'diligence_answers', $id, $data);
            Inbox::send($owner->id, "pregunta.$id.$owner->id.{$data['due_on']}", "Pregunta $answer->code asignada hasta {$data['due_on']}.", "/terceros?id=$item->id#pregunta-$id");
        });

        return back();
    }

    public function answer(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $actor = $request->user();
            [$item,$answer] = $this->locked($id, $actor, false);
            abort_unless($item->accessible($actor, 'manage') || ($answer->owner_id === $actor->id && $item->accessible($actor, 'update')), 403);
            abort_if($item->reviewed_at !== null, 409);
            $data = $request->validate([
                'answer' => 'required|string|max:20000', 'metric' => 'nullable|required_with:value|string|max:255', 'value' => 'nullable|required_with:metric|string|max:255',
                'versions' => 'array|list|max:100', 'versions.*' => 'integer|distinct',
                'controls' => 'array|list|max:100', 'controls.*' => 'integer|distinct',
            ]);
            $data['versions'] = array_map('intval', $data['versions'] ?? []);
            $data['controls'] = array_map('intval', $data['controls'] ?? []);
            Backing::validate($actor, $item->company_id, $data['versions'], $data['controls']);
            $answer->update($data + ['author_id' => $actor->id, 'answered_at' => now(), 'metric' => null, 'value' => null]);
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
            $scope = $request->validate(['scope' => 'required|in:empresa,corporativo'])['scope'];
            Backing::validate($actor, $item->company_id, $answer->versions, $answer->controls);
            $key = ['answer_id' => $id, 'scope' => $scope];
            if (DB::table('diligence_library')->where($key)->exists()) {
                throw ValidationException::withMessages(['scope' => 'Esta respuesta ya se incorporó a ese ámbito.']);
            }
            $library = DB::table('diligence_library')->insertGetId($key + ['owner_id' => $answer->owner_id ?? $answer->author_id, 'approved_by' => $actor->id, 'created_at' => now()]);
            Audit::record('biblioteca.aprobada', 'diligence_library', $library, $key);
        });

        return back();
    }

    public function commit(Request $request, int $id, RiskPolicy $policy, Treatment $treatment): RedirectResponse
    {
        $actor = $request->user();
        DB::transaction(function () use ($request, $id, $actor, $policy, $treatment) {
            [$item,$answer] = $this->locked($id, $actor);
            abort_unless($answer->answered_at !== null, 409);
            $data = $request->validate([
                'action_id' => 'nullable|integer|min:1', 'name' => 'required_without:action_id|nullable|string|max:255',
                'owner_id' => 'required_without:action_id|nullable|integer', 'due_on' => 'required_without:action_id|nullable|date_format:Y-m-d',
                'external_due' => 'required|date_format:Y-m-d',
            ]);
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
