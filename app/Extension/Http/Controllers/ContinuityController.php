<?php

namespace App\Extension\Http\Controllers;

use App\Extension\Actions\Continuity;
use App\Extension\Data\BusinessAnalysisData;
use App\Extension\Data\ExerciseData;
use App\Extension\Data\ExerciseResultData;
use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Data\RecoveryPlanData;
use App\Extension\Queries\ContinuityQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

final class ContinuityController
{
    public function index(Request $request, ContinuityQuery $query): \Inertia\Response
    {
        $filters = ExtensionFiltersData::validateAndCreate($request->query());

        return Inertia::render('Extension/Continuity', $query->page($request->user(), $filters));
    }

    public function save(Request $request, Continuity $action, ?int $id = null): RedirectResponse
    {
        $id = $action->save($request->user(), BusinessAnalysisData::validateAndCreate($request->all()), $id);

        return redirect("/continuidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function plan(Request $request, Continuity $action, int $id): RedirectResponse
    {
        $action->plan($request->user(), $id, RecoveryPlanData::validateAndCreate($request->all()));

        return redirect("/continuidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function schedule(Request $request, Continuity $action, int $id): RedirectResponse
    {
        $action->schedule($request->user(), $id, ExerciseData::validateAndCreate($request->all()));

        return redirect("/continuidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function complete(Request $request, Continuity $action, int $id, int $item): RedirectResponse
    {
        $action->complete($request->user(), $id, $item, ExerciseResultData::validateAndCreate($request->all()));

        return redirect("/continuidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function attachment(Request $request, Continuity $action, int $id, int $item): Response
    {
        return $action->proof($request->user(), $id, $item, true);
    }

    public function evidence(Request $request, Continuity $action, int $id, int $item): Response
    {
        return $action->proof($request->user(), $id, $item, false);
    }
}
