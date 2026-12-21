<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Models\DocumentIssue;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentExport;
use App\Compliance\Services\VersionVault;
use App\Support\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LengthException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ExportDocumentController
{
    public function __invoke(Request $request, int $id, string $format): Response
    {
        $request->validate(['markdown' => 'sometimes|boolean']);
        $bundle = $request->boolean('markdown');
        try {
            $version = $this->authorizedVersion($request, $id);
            $identity = DocumentIssue::identity($version, $format);
            $name = substr(Str::slug($version->title), 0, 90) ?: 'documento';
            $prefix = "$name-$version->document_id-v$version->number";
            $source = VersionVault::verifiedBytes($version);
            $candidate = DocumentIssue::query()->where($identity)->exists() ? null : DocumentExport::render($version, $source, $format);
            $bytes = DB::transaction(function () use ($request, $id, $format, $version, $identity, $source, $candidate, $prefix, $bundle) {
                $latest = $this->authorizedVersion($request, $id, lock: true);
                abort_if($identity !== DocumentIssue::identity($latest, $format) || $version->sha256 !== $latest->sha256,
                    409, 'Cambió el estado del documento. Actualiza la ficha y vuelve a exportar.');
                $issue = DocumentIssue::obtain($identity, $latest->sha256, $candidate, $request->user()->id);
                $copy = $issue->verifiedBytes($latest->sha256);
                $delivery = $bundle ? DocumentIssue::bundle($prefix, $format, $source, $copy) : $copy;
                abort_unless(DocumentPolicy::download($request->user()->refresh(), $latest), 403);
                if ($issue->wasRecentlyCreated) {
                    Audit::record('document.export.issued', 'document_version', $id, ['format' => $format, 'issue_id' => $issue->id]);
                }
                Audit::record($bundle ? 'document.export.bundle' : 'document.export', 'document_version', $id,
                    ['format' => $format, 'number' => $version->number]);

                return $delivery;
            });
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() === 403) {
                Audit::record('document.export.denied', 'document_version', $id);
            }
            throw $e;
        } catch (LengthException) {
            abort(422, 'El documento es demasiado complejo para este formato. Descarga el Markdown.');
        } catch (Throwable $e) {
            report($e);
            Audit::record('document.export.failed', 'document_version', $id, ['format' => $format]);
            abort(409, 'No se pudo verificar o exportar esta versión.');
        }
        $filename = $bundle ? "$prefix-$format.zip" : "$prefix.$format";
        $mime = $format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

        return response($bytes, 200, [
            'Content-Type' => $bundle ? 'application/zip' : $mime,
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizedVersion(Request $request, int $id, bool $lock = false): object
    {
        $version = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_if($version === null, 404);
        abort_unless(DocumentPolicy::download($request->user()->refresh(), $version), 403);
        abort_unless($version->mime === VersionVault::MARKDOWN, 404);

        $version->current = DocumentPolicy::current()->where('v.id', $id)->exists();
        $version->superseded = DocumentPolicy::superseded($version);

        return $version;
    }
}
