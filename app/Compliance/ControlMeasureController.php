<?php

namespace App\Compliance;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ControlMeasureController
{
    public function store(Request $request, ManageControlMeasures $action): RedirectResponse
    {
        $action->create($request->user(), ControlMeasureData::validateAndCreate($request->all()));

        return back()->with('success', 'Medida registrada.');
    }

    public function run(Request $request, int $id, ManageControlMeasures $action): RedirectResponse
    {
        $action->run($request->user(), $id, MeasureRunData::validateAndCreate($request->all()));

        return back()->with('success', 'Prueba registrada. Otra persona debe revisar el registro.');
    }

    public function review(Request $request, int $id, ManageControlMeasures $action): RedirectResponse
    {
        $action->review($request->user(), $id, MeasureReviewData::validateAndCreate($request->all()));

        return back()->with('success', 'Revisión registrada.');
    }
}
