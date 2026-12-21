<?php

namespace App\Diligence\Http\Controllers;

use App\Diligence\Actions\ManageAnswers;
use App\Diligence\Actions\PrepareQuestionnaire;
use App\Diligence\Data\AssignmentData;
use App\Diligence\Data\CommitmentData;
use App\Diligence\Data\LibraryData;
use App\Diligence\Data\QuestionnaireData;
use App\Diligence\Data\ResponseData;
use App\Diligence\Queries\DiligenceQuery;
use App\Risk\Data\RiskTitleData;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function assign(Request $request, int $id, ManageAnswers $answers): RedirectResponse
    {
        $answers->assign(
            $request->user(),
            $id,
            fn () => AssignmentData::validateAndCreate($request->all()),
        );

        return back();
    }

    public function answer(Request $request, int $id, ManageAnswers $answers): RedirectResponse
    {
        $answers->answer(
            $request->user(),
            $id,
            fn () => ResponseData::validateAndCreate($request->all()),
        );

        return back();
    }

    public function review(Request $request, int $id, ManageAnswers $answers): RedirectResponse
    {
        $answers->review(
            $request->user(),
            $id,
            fn (bool $hasConflicts) => $request->validate([
                'clarification' => ($hasConflicts ? 'required' : 'nullable').'|string|max:5000',
            ]),
        );

        return back();
    }

    public function library(Request $request, int $id, ManageAnswers $answers): RedirectResponse
    {
        $answers->library(
            $request->user(),
            $id,
            fn () => LibraryData::validateAndCreate($request->all()),
        );

        return back();
    }

    public function commit(Request $request, int $id, ManageAnswers $answers): RedirectResponse
    {
        $answers->commit(
            $request->user(),
            $id,
            fn () => CommitmentData::validateAndCreate($request->all()),
        );

        return back();
    }
}
