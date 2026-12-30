<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ExportDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ExportDocumentController
{
    public function __invoke(Request $request, int $id, string $format, ExportDocument $action): Response
    {
        $request->validate([
            'markdown' => 'sometimes|boolean',
            'vista' => 'sometimes|boolean',
        ]);
        $bundle = $request->boolean('markdown');
        $preview = $request->boolean('vista');
        abort_if($preview && ($format !== 'pdf' || $bundle), 422, 'La vista previa solo está disponible para PDF.');

        $file = $action->execute($request->user(), $id, $format, $bundle, $preview);
        $mime = $format === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        $disposition = $preview ? 'inline' : 'attachment';

        return response($file['bytes'], 200, [
            'Content-Type' => $bundle ? 'application/zip' : $mime,
            'Content-Disposition' => $disposition.'; filename="'.$file['filename'].'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            ...($file['issue_id'] === null ? [] : ['X-Document-Issue-Id' => (string) $file['issue_id']]),
        ]);
    }
}
