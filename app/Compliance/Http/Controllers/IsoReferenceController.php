<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Policies\IsoReferencePolicy;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $reference = DB::table('iso_references as r')
            ->join('control_editions as e', 'e.id', 'r.edition_id')
            ->join('controls as c', 'c.id', 'e.control_id')
            ->where('r.edition_id', $edition)->firstOrFail([
                'c.code', 'c.name', 'e.framework', 'e.edition', 'r.section',
                'r.statement', 'r.page', 'r.end_page', 'r.guide_title', 'r.purpose',
                'r.guidance', 'r.additional', 'r.guide_page', 'r.guide_end_page',
            ]);
        Audit::record('iso.reference.view', 'control_edition', $edition, ['date' => $date]);

        return response()->json($reference)->header('Cache-Control', 'private, no-store');
    }
}
