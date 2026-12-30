<?php

namespace App\Review\Http\Controllers;

use App\Review\Actions\ReviewDocument;
use App\Review\Data\ReviewData;
use App\Review\Policies\ReviewPolicy;
use App\Review\Queries\DocumentReview;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DocumentReviewController
{
    public function index(Request $request): RedirectResponse
    {
        $query = ['view' => 'documentos'];
        $version = $request->query('version_id');
        if (is_string($version) && preg_match('/^[1-9][0-9]*$/D', $version)) {
            $query += ['version_id' => $version, 'panel' => 'aprobaciones'];
        }

        return redirect('/evidencias?'.http_build_query($query));
    }

    public function approvals(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $version = ReviewPolicy::version($actor, $id, operation: 'approvals');

        return response()->json(DocumentReview::approvals($actor, $version), 200, ['Cache-Control' => 'private, no-store']);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();

        return response()->json(DocumentReview::details($actor, ReviewPolicy::version($actor, $id)), 200, ['Cache-Control' => 'private, no-store']);
    }

    public function compare(Request $request, int $id, int $other): JsonResponse
    {
        $actor = $request->user();
        $a = ReviewPolicy::version($actor, $id, operation: 'compare');
        $b = ReviewPolicy::version($actor, $other, operation: 'compare');
        abort_unless($a->document_id === $b->document_id, 403);
        $side = fn ($v) => ['id' => $v->id, 'number' => $v->number, 'format' => DocumentReview::format($v), 'text' => DocumentReview::text($v)];

        return response()->json(['left' => $side($a), 'right' => $side($b)], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function download(Request $request, int $id, string $kind, int $file): Response
    {
        $v = ReviewPolicy::version($request->user(), $id, operation: 'download');
        [$bytes,$format] = DocumentReview::download($v, $kind, $file);
        Audit::record('review.download', 'document_version', $id, ['file' => $file, 'kind' => $kind]);

        return response($bytes, 200, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Disposition' => "attachment; filename=version-$id-$file.$format"]);
    }

    public function save(Request $request, int $id, string $operation, ReviewDocument $action): JsonResponse
    {
        $data = ReviewData::validateAndCreate(['operation' => $operation, 'fields' => $request->all()]);

        return response()->json($action->execute($request->user(), $id, $data), 201, ['Cache-Control' => 'private, no-store']);
    }
}
