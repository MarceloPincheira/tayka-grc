<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Policies\IsoReferencePolicy;
use App\Compliance\Queries\ControlCatalogQuery;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class IsoReferenceController
{
    public function __invoke(Request $request, int $edition, IsoReferencePolicy $policy): JsonResponse
    {
        $filters = $request->validate(['date' => 'nullable|date_format:Y-m-d']);
        $date = $filters['date'] ?? today()->toDateString();
        if (! $policy->view($request->user(), $edition, $date)) {
            Audit::record('iso.reference.denied', 'control_edition', $edition);
            abort(403);
        }

        $reference = ControlCatalogQuery::reference($edition);
        Audit::record('iso.reference.view', 'control_edition', $edition, ['date' => $date]);

        return response()->json($reference)->header('Cache-Control', 'private, no-store');
    }
}
