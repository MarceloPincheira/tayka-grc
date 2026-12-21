<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\SaveDocumentTemplate;
use App\Compliance\Data\DocumentTemplateData;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Compliance\Queries\DocumentTemplateQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class DocumentTemplateController
{
    private const PRIVATE_HEADERS = [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function index(Request $request, DocumentTemplateQuery $templates): JsonResponse
    {
        return response()->json($templates->forUser($request->user()), 200, self::PRIVATE_HEADERS);
    }

    public function history(Request $request, int $id, DocumentTemplateQuery $templates): JsonResponse
    {
        $revisions = $templates->history($request->user(), $id);

        return response()->json(['revisions' => $revisions], 200, self::PRIVATE_HEADERS);
    }

    public function store(Request $request, SaveDocumentTemplate $action): JsonResponse
    {
        $template = $action->execute($request->user(), $this->data($request));

        return response()->json(['template' => $template->present()], 201, self::PRIVATE_HEADERS);
    }

    public function preview(Request $request, DocumentTemplateQuery $templates): Response
    {
        $pdf = $templates->preview($request->user(), $this->data($request));

        return response($pdf, 200, self::PRIVATE_HEADERS + [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="plantilla.pdf"',
        ]);
    }

    private function data(Request $request): DocumentTemplateData
    {
        abort_unless(DocumentTemplatePolicy::manage($request->user()), 403);
        $allowed = ['name', 'kind', 'layout', 'body', 'id', 'base_revision_id', '_token'];
        if (array_diff(array_keys($request->all()), $allowed)) {
            throw ValidationException::withMessages([
                'template' => 'Envía solo los campos editables de la plantilla.',
            ]);
        }

        return DocumentTemplateData::validateAndCreate($request->all());
    }
}
