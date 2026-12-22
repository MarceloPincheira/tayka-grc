<?php

namespace App\Extension\Http\Controllers;

use App\Extension\Actions\Changes;
use App\Extension\Data\ChangeDecisionData;
use App\Extension\Data\ChangeRequestData;
use App\Extension\Data\ChangeReviewData;
use App\Extension\Data\ChangeStepData;
use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Data\VersionData;
use App\Extension\Queries\ChangesQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

final class ChangesController
{
    public function index(Request $request, ChangesQuery $query): \Inertia\Response
    {
        $filters = ExtensionFiltersData::validateAndCreate($request->query());

        return Inertia::render('Extension/Changes', $query->page($request->user(), $filters));
    }

    public function save(Request $request, Changes $action, ?int $id = null): RedirectResponse
    {
        $id = $action->save($request->user(), ChangeRequestData::validateAndCreate($request->all()), $id);

        return redirect("/cambios?id=$id")->with('success', 'Registro guardado.');
    }

    public function decision(Request $request, Changes $action, int $id): RedirectResponse
    {
        $action->decision($request->user(), $id, ChangeDecisionData::validateAndCreate($request->all()));

        return redirect("/cambios?id=$id")->with('success', 'Registro guardado.');
    }

    public function step(Request $request, Changes $action, int $id): RedirectResponse
    {
        $action->step($request->user(), $id, ChangeStepData::validateAndCreate($request->all()));

        return redirect("/cambios?id=$id")->with('success', 'Registro guardado.');
    }

    public function review(Request $request, Changes $action, int $id): RedirectResponse
    {
        $action->review($request->user(), $id, ChangeReviewData::validateAndCreate($request->all()));

        return redirect("/cambios?id=$id")->with('success', 'Registro guardado.');
    }

    public function close(Request $request, Changes $action, int $id): RedirectResponse
    {
        $action->close($request->user(), $id, VersionData::validateAndCreate($request->all()));

        return redirect("/cambios?id=$id")->with('success', 'Registro guardado.');
    }

    public function proof(Request $request, Changes $action, int $id, int $item): Response
    {
        return $action->proof($request->user(), $id, $item);
    }
}
