<?php

namespace App\Workspace\Http\Controllers;

use App\Workspace\Actions\SaveIndicator;
use App\Workspace\Data\IndicatorData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class IndicatorController
{
    public function store(Request $request, SaveIndicator $action): RedirectResponse
    {
        $action->execute($request->user(), IndicatorData::validateAndCreate($request->all()));

        return back()->with('success', 'Indicador registrado.');
    }

    public function update(Request $request, int $id, SaveIndicator $action): RedirectResponse
    {
        $action->execute($request->user(), IndicatorData::validateAndCreate($request->all()), $id);

        return back()->with('success', 'Indicador actualizado.');
    }

    public function measure(Request $request, int $id, SaveIndicator $action): RedirectResponse
    {
        $action->measure($request->user(), $id, $request->only('period', 'value', 'period_from'));

        return back();
    }
}
