<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ManageDocument;
use App\Compliance\Actions\ReadDocumentVersion;
use App\Compliance\Actions\RecordDocumentReading;
use App\Compliance\Actions\TransitionDocument;
use App\Compliance\Data\DocumentTransitionData;
use App\Compliance\Data\DocumentVersionData;
use App\Compliance\Data\ExternalReadingData;
use App\Compliance\Data\ReaderAccessData;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\DocumentHashesQuery;
use App\Identity\Rbac\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DocumentController
{
    private const PRIVATE_HEADERS = [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function create(Request $request, ManageDocument $documents): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'document') || array_intersect(['document.create', 'document.update'], Permissions::operationsFor($actor)), 403);

        $requiresOfficer = in_array($request->input('kind'), DocumentPolicy::READING_KINDS, true);
        abort_if($requiresOfficer && ! $actor->hasRole('oficial'), 403);

        $documents->create($actor, DocumentVersionData::validateAndCreate($request->all()));

        return back();
    }

    public function access(Request $request, int $id, ManageDocument $documents): RedirectResponse
    {
        $documents->changeAccess($request->user(), $id, fn () => ReaderAccessData::validateAndCreate($request->all()));

        return back();
    }

    public function transition(Request $request, int $id, TransitionDocument $transition): RedirectResponse
    {
        $transition->execute($request->user(), $id, DocumentTransitionData::validateAndCreate($request->all()));

        return back();
    }

    public function read(Request $request, int $id, RecordDocumentReading $readings): RedirectResponse
    {
        $readings->confirm($request->user(), $id);

        return back();
    }

    public function external(Request $request, int $id, RecordDocumentReading $readings): RedirectResponse
    {
        $readings->external(
            $request->user(),
            $id,
            fn () => ExternalReadingData::validateAndCreate($request->all()),
        );

        return back();
    }

    public function hashes(Request $request, int $id, DocumentHashesQuery $hashes): JsonResponse
    {
        return response()->json($hashes->forVersion($request->user(), $id), 200, self::PRIVATE_HEADERS);
    }

    public function preview(Request $request, int $id, ReadDocumentVersion $reader): JsonResponse
    {
        return response()->json($reader->preview($request->user(), $id), 200, self::PRIVATE_HEADERS);
    }

    public function download(Request $request, int $id, ReadDocumentVersion $reader): Response
    {
        $request->validate([
            'logo' => 'sometimes|boolean',
            'plantilla' => 'sometimes|boolean',
        ]);

        $template = $request->boolean('plantilla');
        $logo = $request->boolean('logo');
        abort_if($template && $logo, 422);

        $file = $reader->download($request->user(), $id, $template, $logo);

        return response($file['bytes'], 200, self::PRIVATE_HEADERS + [
            'Content-Type' => 'application/octet-stream',
            ...($template || $logo ? ['X-Document-SHA256' => hash('sha256', $file['bytes'])] : []),
            'Content-Disposition' => "attachment; filename={$file['filename']}",
        ]);
    }
}
