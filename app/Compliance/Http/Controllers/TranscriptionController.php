<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ManageTranscription;
use App\Compliance\Data\TranscriptionCorrectionData;
use App\Identity\Models\GroupLogo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class TranscriptionController
{
    public function __construct(private ManageTranscription $transcriptions) {}

    public function show(Request $request, int $id, ?int $revision = null): JsonResponse
    {
        return $this->result($request, $id, $revision, 200);
    }

    public function generate(Request $request, int $id): JsonResponse
    {
        $revision = $this->transcriptions->save($request->user(), $id);

        return $this->result($request, $id, $revision, 201);
    }

    public function correct(Request $request, int $id): JsonResponse
    {
        $data = TranscriptionCorrectionData::validateAndCreate($request->all());
        $revision = $this->transcriptions->save($request->user(), $id, $data);

        return $this->result($request, $id, $revision, 201);
    }

    private function result(Request $request, int $id, ?int $revision, int $status): JsonResponse
    {
        $data = $this->transcriptions->read($request->user(), $id, $revision);
        if ($data['current'] !== null && GroupLogo::configured()) {
            $data['logo_available'] = true;
        }

        return response()->json($data, $status, ['Cache-Control' => 'private, no-store']);
    }

    public function download(Request $request, int $id, int $revision): Response
    {
        $request->validate(['logo' => 'sometimes|boolean']);
        $data = $this->transcriptions->read($request->user(), $id, $revision, download: true, withLogo: $request->boolean('logo'));

        return response($data['markdown'], 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$data['name'].'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
