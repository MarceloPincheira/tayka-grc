<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Actions\SaveIndicator;
use App\Workspace\Data\IndicatorData;
use App\Workspace\Queries\MeasurementSourceQuery;
use Illuminate\Http\JsonResponse;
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

    public function source(Request $request, int $id, int $measurement, MeasurementSourceQuery $query): JsonResponse
    {
        $request->validate(['page' => 'sometimes|required|integer|min:1|max:2147483647']);
        $data = $query->read($request->user(), $id, $measurement, $request->integer('page', 1));
        Audit::record('indicator.source_read', 'indicators', $id, ['measurement' => $measurement, 'page' => $data['page']]);

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
