<?php

namespace App\Review\Http\Controllers;

use App\Review\Actions\ManageDirection;
use App\Review\Data\ReviewData;
use App\Review\Policies\ReviewPolicy;
use App\Review\Queries\DirectionRecords;
use App\Review\Queries\HistoricalReview;
use App\Review\Services\AuditDossier;
use App\Review\Services\ReviewReport;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class DirectionController
{
    public function index(Request $request, RiskPolicy $policy): \Inertia\Response
    {
        $actor = $request->user();
        $audits = DirectionRecords::visible($actor, $policy);

        return Inertia::render('Review/Direction', ['audits' => $audits, 'today' => today()->toDateString()]);
    }

    public function read(Request $request, int $auditId, string $operation, ?int $id = null, ?string $download = null): JsonResponse|Response
    {
        try {
            $actor = $request->user();
            $audit = ReviewPolicy::audit($actor, $auditId, false, $operation === 'expedientes', $operation === 'informes' ? 'direction.download' : 'direction.view');
            $result = match ($operation) {
                'diagnostico' => HistoricalReview::capture($actor, $audit, ReviewData::validateAndCreate(['operation' => $operation, 'fields' => $request->query()])->fields),
                'catalogo' => DirectionRecords::catalog($actor, $audit),
                'seguimiento' => DirectionRecords::follow($actor, $audit),
                'listas' => DirectionRecords::checklist($actor, $audit, $id ?? abort(404)),
                'cortes' => DirectionRecords::cut($actor, $audit, $id ?? abort(404)),
                'expedientes' => AuditDossier::open($actor, $audit, $id ?? abort(404), $download === 'descarga'),
                'informes' => ReviewReport::download($actor, $audit, $id ?? abort(404)),
                default => abort(404)
            };
            $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
            if ($operation === 'informes' || is_string($result)) {
                [$bytes,$name] = is_string($result) ? [$result, "expediente-$id.zip"] : $result;

                return response($bytes, 200, $headers + ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="'.$name.'"']);
            }

            return response()->json($result, 200, $headers);
        } catch (HttpExceptionInterface $e) {
            Audit::record($operation.'.denied', 'audits', $auditId, ['id' => $id]);
            throw $e;
        }
    }

    public function save(Request $request, int $auditId, string $operation, ManageDirection $action): JsonResponse
    {
        try {
            $data = ReviewData::validateAndCreate(['operation' => $operation, 'fields' => $request->all()]);

            return response()->json($action->execute($request->user(), $auditId, $data), 201);
        } catch (HttpExceptionInterface $e) {
            Audit::record($operation.'.denied', 'audits', $auditId);
            throw $e;
        }
    }
}
