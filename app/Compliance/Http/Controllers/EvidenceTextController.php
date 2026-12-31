<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ManageEvidenceText;
use App\Compliance\Actions\ReadDocumentVersion;
use App\Compliance\Data\EvidenceTextReviewData;
use App\Compliance\Queries\EvidenceTextQuery;
use App\Support\Services\Audit;
use App\Workspace\Queries\EvidenceSearchQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use stdClass;
use Symfony\Component\HttpFoundation\Response as PageResponse;

final class EvidenceTextController
{
    public function __construct(private EvidenceTextQuery $files) {}

    private function allowed(Request $request, int $id): stdClass
    {
        $file = $this->files->forUser($request->user(), $id)->get($id);
        abort_if($file === null, 404);

        return $file;
    }

    public function show(Request $request, int $id): PageResponse
    {
        $file = $this->allowed($request, $id);
        /** @var list<array{page:int,text:string,method:string}> $units */
        $units = $file->pages;
        $numbers = array_column($units, 'page');
        $number = $request->integer('pagina', $numbers[0] ?? 1);
        $unit = collect($units)->firstWhere('page', $number);
        abort_unless($unit || (! $numbers && $number === 1), 404);
        $citation = EvidenceSearchQuery::citation($file, $number, $unit['method'] ?? '');
        Audit::record('evidence.text.read', 'document_version', $id, ['revision' => $file->revision, 'page' => $number]);

        $response = Inertia::render('Compliance/Evidence/ReadFile', [
            'id' => $id, 'name' => $citation['name'], 'control' => $citation['control'],
            'period' => $citation['period'], 'status' => $citation['status'], 'requestId' => $file->request_id,
            'page' => $number, 'pageNumbers' => $numbers, 'pages' => count($numbers),
            'method' => $unit['method'] ?? null, 'text' => $unit['text'] ?? '',
            'revision' => $file->revision, 'reviewed' => $file->reviewed, 'canManage' => $file->can_manage,
            'processing' => $file->processing_status, 'mime' => $file->mime,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function original(Request $request, int $id, ReadDocumentVersion $reader): Response
    {
        $file = $this->allowed($request, $id);
        abort_unless(in_array($file->mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 415);
        $original = $reader->download($request->user(), $id, false, false);

        return response($original['bytes'], 200, [
            'Content-Type' => $file->mime, 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => 'inline; filename="'.$original['filename'].'"',
        ]);
    }

    public function review(Request $request, int $id, ManageEvidenceText $manager): RedirectResponse
    {
        $data = EvidenceTextReviewData::validateAndCreate($request->only('revision'));
        $manager->review($request->user(), $id, $data->revision);

        return back();
    }

    public function reprocess(Request $request, int $id, ManageEvidenceText $manager): RedirectResponse
    {
        $manager->reprocess($request->user(), $id);

        return redirect("/evidencias/versiones/$id/lectura-archivo");
    }
}
