<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ApplyControlScope;
use App\Compliance\Actions\AssessControl;
use App\Compliance\Actions\AssignPendingOwner;
use App\Compliance\Actions\IsoImport;
use App\Compliance\Actions\ManageControlCatalog;
use App\Compliance\Actions\ReuseControlEvidence;
use App\Compliance\Data\AssessmentData;
use App\Compliance\Data\ControlEditionData;
use App\Compliance\Data\ControlEquivalenceData;
use App\Compliance\Data\ControlFiltersData;
use App\Compliance\Data\ControlScopeData;
use App\Compliance\Data\DecisionData;
use App\Compliance\Data\IsoBatchData;
use App\Compliance\Data\OwnerPositionData;
use App\Compliance\Queries\ControlPageQuery;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ControlController
{
    public function index(Request $request, ControlPageQuery $page): Response
    {
        $actor = $request->user();
        $filters = ControlFiltersData::validateAndCreate($request->all());
        $props = $page->read($actor, $filters);

        Audit::record('control.view', 'control', $filters->company() ?? 'group', $filters->toArray());

        return Inertia::render('Compliance/Controls', $props);
    }

    public function import(Request $request, IsoImport $import): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.import'), 403);
        $import->install($actor, IsoBatchData::validateAndCreate($request->all()));

        return back()->with('success', 'Catálogo verificado e instalado.');
    }

    public function catalog(Request $request, ManageControlCatalog $catalog): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.catalog'), 403);

        $catalog->addEdition($actor, ControlEditionData::validateAndCreate($request->all()));

        return back();
    }

    public function scope(Request $request, ApplyControlScope $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.scope'), 403);

        $scopeId = $action->create($actor, ControlScopeData::validateAndCreate($request->all()));
        Inertia::flash('created_scope_id', $scopeId);

        return back();
    }

    public function decide(Request $request, ApplyControlScope $action): RedirectResponse
    {
        $actor = $request->user();

        $action->decide($actor, DecisionData::validateAndCreate($request->all()));

        return back();
    }

    public function assignOwner(Request $request, int $id, AssignPendingOwner $assign): RedirectResponse
    {
        $owner = OwnerPositionData::validateAndCreate($request->all());
        $assign->decision($request->user(), $id, $owner);

        return back()->with('success', 'Cargo asignado a la decisión.');
    }

    public function equivalent(Request $request, ManageControlCatalog $catalog): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.map'), 403);

        $catalog->linkEquivalent($actor, ControlEquivalenceData::validateAndCreate($request->all()));

        return back();
    }

    public function reuse(Request $request, int $id, ReuseControlEvidence $reuse): RedirectResponse
    {
        $actor = $request->user();

        $data = $request->validate(['version_id' => 'required|integer']);
        $reuse->execute($actor, $id, (int) $data['version_id']);

        return back();
    }

    public function assess(Request $request, int $id, AssessControl $action): RedirectResponse
    {
        $assessment = AssessmentData::validateAndCreate($request->all());
        $action->execute($request->user(), $id, $assessment);

        return back();
    }
}
