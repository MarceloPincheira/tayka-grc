<?php

namespace App\Extension\Http\Controllers;

use App\Extension\Actions\TrainingCertificate;
use App\Extension\Data\CertificateVerificationData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class TrainingCertificateController
{
    public function pdf(Request $request, TrainingCertificate $action, int $id, int $item): Response
    {
        return $action->download($request->user(), $id, $item, pdf: true);
    }

    public function html(Request $request, TrainingCertificate $action, int $id, int $item): Response
    {
        return $action->download($request->user(), $id, $item, pdf: false);
    }

    public function verify(Request $request, TrainingCertificate $action, int $id, int $item): JsonResponse
    {
        abort_if($request->allFiles() !== [], 422);
        $data = CertificateVerificationData::validateAndCreate($request->all());

        return response()->json($action->verify($request->user(), $id, $item, $data), 200, ['Cache-Control' => 'private, no-store']);
    }
}
