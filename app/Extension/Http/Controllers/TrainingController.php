<?php

namespace App\Extension\Http\Controllers;

use App\Extension\Actions\Training;
use App\Extension\Data\AttemptData;
use App\Extension\Data\AttendanceData;
use App\Extension\Data\CampaignData;
use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Data\MaterialData;
use App\Extension\Data\VersionData;
use App\Extension\Queries\TrainingQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

final class TrainingController
{
    public function index(Request $request, TrainingQuery $query): \Inertia\Response
    {
        $filters = ExtensionFiltersData::validateAndCreate($request->query());

        return Inertia::render('Extension/Training', $query->page($request->user(), $filters));
    }

    public function create(Request $request, Training $action): RedirectResponse
    {
        $id = $action->create($request->user(), CampaignData::validateAndCreate($request->all()));

        return redirect("/capacitacion?id=$id")->with('success', 'Registro guardado.');
    }

    public function material(Request $request, Training $action, int $id): RedirectResponse
    {
        $action->material($request->user(), $id, MaterialData::validateAndCreate($request->all()));

        return redirect("/capacitacion?id=$id")->with('success', 'Registro guardado.');
    }

    public function read(Request $request, Training $action, int $id, int $item): RedirectResponse
    {
        $version = VersionData::validateAndCreate($request->all());
        $action->read($request->user(), $id, $item, $version->version);

        return redirect("/capacitacion?id=$id")->with('success', 'Registro guardado.');
    }

    public function attendance(Request $request, Training $action, int $id, int $item): RedirectResponse
    {
        $action->attendance($request->user(), $id, $item, AttendanceData::validateAndCreate($request->all()));

        return redirect("/capacitacion?id=$id")->with('success', 'Registro guardado.');
    }

    public function attempt(Request $request, Training $action, int $id, int $item): RedirectResponse
    {
        $action->attempt($request->user(), $id, $item, AttemptData::validateAndCreate($request->all()));

        return redirect("/capacitacion?id=$id")->with('success', 'Registro guardado.');
    }

    public function certificate(Request $request, Training $action, int $id, int $item): Response
    {
        return $action->certificate($request->user(), $id, $item);
    }

    public function proof(Request $request, Training $action, int $id, int $item): Response
    {
        return $action->proof($request->user(), $id, $item);
    }

    public function attemptProof(Request $request, Training $action, int $id, int $item, int $event): Response
    {
        return $action->proof($request->user(), $id, $item, $event);
    }
}
