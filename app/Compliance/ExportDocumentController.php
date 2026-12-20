<?php

namespace App\Compliance;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use LengthException;
use Throwable;

final class ExportDocumentController
{
    public function __invoke(Request $request, int $id, string $format): Response
    {
        $version = $this->authorizedVersion($request, $id);
        try {
            $source = VersionVault::verifiedBytes($version);
            $bytes = DocumentExport::render($version, $source, $format);
        } catch (LengthException) {
            abort(422, 'El documento es demasiado complejo para este formato. Descarga el Markdown.');
        } catch (Throwable $e) {
            report($e);
            Audit::record('document.export.failed', 'document_version', $id, ['format' => $format]);
            abort(409, 'No se pudo verificar o exportar esta versión.');
        }
        $latest = $this->authorizedVersion($request, $id);
        abort_if($version->status !== $latest->status || $version->current !== $latest->current || $version->superseded !== $latest->superseded,
            409, 'Cambió el estado del documento. Actualiza la ficha y vuelve a exportar.');
        Audit::record('document.export', 'document_version', $id, ['format' => $format, 'number' => $version->number]);
        $name = substr(Str::slug($version->title), 0, 90) ?: 'documento';

        return response($bytes, 200, [
            'Content-Type' => $format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"$name-$version->document_id-v$version->number.$format\"",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizedVersion(Request $request, int $id): object
    {
        $version = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')->firstOrFail();
        if (! DocumentPolicy::download($request->user()->refresh(), $version)) {
            Audit::record('document.export.denied', 'document_version', $id);
            abort(403);
        }
        abort_unless($version->mime === VersionVault::MARKDOWN, 404);

        $version->current = DocumentPolicy::current()->where('v.id', $id)->exists();
        $version->superseded = DocumentPolicy::superseded($version);

        return $version;
    }
}
