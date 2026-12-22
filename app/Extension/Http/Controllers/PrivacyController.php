<?php

namespace App\Extension\Http\Controllers;

use App\Extension\Actions\Privacy;
use App\Extension\Data\ActivityData;
use App\Extension\Data\ExtensionFiltersData;
use App\Extension\Data\ImpactData;
use App\Extension\Data\PrivacyIncidentData;
use App\Extension\Data\RetentionData;
use App\Extension\Data\RetentionDecisionData;
use App\Extension\Data\SubjectRequestData;
use App\Extension\Data\SubjectResponseData;
use App\Extension\Queries\PrivacyQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

final class PrivacyController
{
    public function index(Request $request, PrivacyQuery $query): \Inertia\Response
    {
        $filters = ExtensionFiltersData::validateAndCreate($request->query());

        return Inertia::render('Extension/Privacy', $query->page($request->user(), $filters));
    }

    public function save(Request $request, Privacy $action, ?int $id = null): RedirectResponse
    {
        $id = $action->save($request->user(), ActivityData::validateAndCreate($request->all()), $id);

        return redirect("/privacidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function assess(Request $request, Privacy $action, int $id): RedirectResponse
    {
        $action->assess($request->user(), $id, ImpactData::validateAndCreate($request->all()));

        return redirect("/privacidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function request(Request $request, Privacy $action, int $id): RedirectResponse
    {
        $action->request($request->user(), $id, SubjectRequestData::validateAndCreate($request->all()));

        return redirect("/privacidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function respond(Request $request, Privacy $action, int $id, int $item): RedirectResponse
    {
        $action->respond($request->user(), $id, $item, SubjectResponseData::validateAndCreate($request->all()));

        return redirect("/privacidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function retain(Request $request, Privacy $action, int $id): RedirectResponse
    {
        $action->retain($request->user(), $id, RetentionData::validateAndCreate($request->all()));

        return redirect("/privacidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function dispose(Request $request, Privacy $action, int $id, int $item): RedirectResponse
    {
        $action->dispose($request->user(), $id, $item, RetentionDecisionData::validateAndCreate($request->all()));

        return redirect("/privacidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function incident(Request $request, Privacy $action, int $id): RedirectResponse
    {
        $action->incident($request->user(), $id, PrivacyIncidentData::validateAndCreate($request->all()));

        return redirect("/privacidad?id=$id")->with('success', 'Registro guardado.');
    }

    public function requestProof(Request $request, Privacy $action, int $id, int $item): Response
    {
        return $action->requestProof($request->user(), $id, $item);
    }

    public function incidentProof(Request $request, Privacy $action, int $id, int $item): Response
    {
        return $action->incidentProof($request->user(), $id, $item);
    }

    public function retentionProof(Request $request, Privacy $action, int $id, int $item): Response
    {
        return $action->retentionProof($request->user(), $id, $item);
    }
}
