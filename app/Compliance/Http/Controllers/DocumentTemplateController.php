<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\SaveDocumentTemplate;
use App\Compliance\Data\DocumentTemplateData;
use App\Compliance\Models\DocumentTemplate;
use App\Compliance\Models\DocumentTemplateRevision;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Compliance\Services\TemplatePresentation;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\GroupLogo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use LengthException;

final class DocumentTemplateController
{
    private const PRIVATE_HEADERS = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $types = DocumentTemplatePolicy::types($actor);
        abort_unless($types !== [], 403);
        $templates = DocumentTemplateRevision::current()->with('author:id,name')
            ->whereIn('kind', $types)->orderBy('template_id')->get()->map(fn ($template) => $template->present());

        $logo = null;
        if (DocumentTemplatePolicy::manage($actor)) {
            $logo = GroupLogo::settings()['url'];
        } elseif ($visible = $templates->first(fn (array $template) => $template['layout']['logoPosition'] !== 'none')) {
            $logo = TemplatePresentation::logo($visible['layout'])['src'] ?? null;
        }
        abort_unless(DocumentTemplatePolicy::types($actor->refresh()) === $types, 403);

        return response()->json([
            'templates' => $templates, 'group_name' => CorporateGroup::current()['name'],
            'logo_url' => $logo,
        ], 200, self::PRIVATE_HEADERS);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        abort_unless(DocumentTemplatePolicy::manage($request->user()), 403);
        $revisions = DocumentTemplate::query()->findOrFail($id)->revisions()->with('author:id,name')
            ->orderByDesc('revision')->get()->map(fn ($revision) => $revision->present());

        return response()->json(['revisions' => $revisions], 200, self::PRIVATE_HEADERS);
    }

    public function store(Request $request, SaveDocumentTemplate $action): JsonResponse
    {
        $template = $action->execute($request->user(), $this->data($request));

        return response()->json(['template' => $template->present()], 201, self::PRIVATE_HEADERS);
    }

    public function preview(Request $request): Response
    {
        $data = $this->data($request);
        try {
            $pdf = TemplatePresentation::sample($data->layout, $data->body, $data->name, $data->kind);
        } catch (LengthException) {
            throw ValidationException::withMessages(['body' => 'La plantilla es demasiado compleja para la vista previa.']);
        }
        abort_unless(DocumentTemplatePolicy::manage($request->user()->refresh()), 403);

        return response($pdf, 200, self::PRIVATE_HEADERS + ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="plantilla.pdf"']);
    }

    private function data(Request $request): DocumentTemplateData
    {
        abort_unless(DocumentTemplatePolicy::manage($request->user()), 403);
        if (array_diff(array_keys($request->all()), ['name', 'kind', 'layout', 'body', 'id', 'base_revision_id', '_token'])) {
            throw ValidationException::withMessages(['template' => 'Envía solo los campos editables de la plantilla.']);
        }

        return DocumentTemplateData::validateAndCreate($request->all());
    }
}
