<?php

namespace App\Compliance\Actions;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Compliance\Queries\DocumentVersionRows;
use App\Compliance\Services\DocumentDesign;
use App\Compliance\Services\DocumentLogo;
use App\Compliance\Services\TemplatePresentation;
use App\Compliance\Services\VersionVault;
use App\Identity\Models\GroupLogo;
use App\Models\User;
use App\Support\Services\Audit;
use LengthException;
use Symfony\Component\Mime\MimeTypes;
use Throwable;

final class ReadDocumentVersion
{
    /** @return array<string, mixed> */
    public function preview(User $actor, int $id): array
    {
        [$version, $bytes] = $this->verifiedContent($actor, $id, preview: true);
        if (! mb_check_encoding($bytes, 'UTF-8') || str_contains($bytes, "\0")) {
            Audit::record('version.preview.failed', 'document_version', $id);
            abort(415, 'La vista requiere texto UTF-8.');
        }

        $presentation = $this->previewDesign($actor, $version);
        Audit::record('version.preview', 'document_version', $id);

        return [
            'id' => $version->id,
            'title' => $version->title,
            'number' => $version->number,
            'mime' => $version->mime,
            'content' => $bytes,
            ...($version->sgsi_group_name !== null ? ['sgsi_group_name' => $version->sgsi_group_name] : []),
            ...$presentation,
        ];
    }

    /** @return array<string, mixed> */
    private function previewDesign(User $actor, object $version): array
    {
        if (! $this->supportsDesign($version)) {
            return [];
        }

        $design = DocumentDesign::forVersion($version->id);
        if ($design === null) {
            return GroupLogo::configured() ? ['logo_available' => true] : [];
        }

        $layout = array_replace($design['template']['layout'], $design['page_sections'] ?? []);
        $before = TemplatePresentation::displayBefore($version->sgsi_group_name, $layout, $design['editor_json']);
        if ($before !== null) {
            $design['display_before'] = $before;
        }
        $design['fields'] = TemplatePresentation::fields($version);
        $design['classification'] = $version->classification;
        $design['version_rows'] = DocumentVersionRows::forVersion($version);
        $design['logo_url'] = TemplatePresentation::logo($design['template']['layout'])['src'] ?? null;
        $this->authorizedVersion($actor->refresh(), $version->id, preview: true);

        if (! in_array($version->kind, DocumentTemplatePolicy::types($actor), true)) {
            unset($design['template']['body']);
        }

        return $design;
    }

    /** @return array{bytes: string, filename: string} */
    public function download(User $actor, int $id, bool $template, bool $withLogo): array
    {
        [$version, $bytes] = $this->verifiedContent($actor, $id, preview: false);
        $suffix = '';
        $options = [];

        if ($template) {
            $bytes = $this->designedMarkdown($version);
            $suffix = '-con-plantilla';
            $options = ['template' => true];
        } elseif ($withLogo && $this->supportsDesign($version)) {
            $logo = DocumentLogo::current();
            if ($logo) {
                $bytes = $logo->markdown($bytes);
                $suffix = '-con-logo';
                $options = ['logo' => true];
            }
        }

        if ($options) {
            $this->authorizedVersion($actor->refresh(), $id, preview: false);
        }
        Audit::record('version.download', 'document_version', $id, $options);

        $extension = $version->mime === VersionVault::MARKDOWN
            ? 'md'
            : (MimeTypes::getDefault()->getExtensions($version->mime)[0] ?? 'bin');

        return [
            'bytes' => $bytes,
            'filename' => "documento-$version->document_id-v$version->number$suffix.$extension",
        ];
    }

    private function supportsDesign(object $version): bool
    {
        return $version->mime === VersionVault::MARKDOWN && $version->request_id === null;
    }

    private function designedMarkdown(object $version): string
    {
        abort_unless($this->supportsDesign($version), 404);

        try {
            $sheet = TemplatePresentation::forVersion($version);
            abort_unless($sheet !== null, 404);

            return $sheet->markdown();
        } catch (LengthException) {
            abort(422, 'Demasiado contenido para esta presentación.');
        }
    }

    private function authorizedVersion(User $user, int $id, bool $preview): object
    {
        $version = DocumentPolicy::versions()->where('v.id', $id)->firstOrFail();
        if (! DocumentPolicy::download($user, $version, $preview ? 'file' : 'download')) {
            Audit::record($preview ? 'version.preview.denied' : 'version.download.denied', 'document_version', $id);
            abort(403);
        }
        if ($preview && ! DocumentPolicy::previewable($version)) {
            Audit::record('version.preview.failed', 'document_version', $id);
            abort(415, 'El formato o el tamaño no permite la lectura en línea.');
        }

        return $version;
    }

    /** @return array{object, string} */
    private function verifiedContent(User $user, int $id, bool $preview): array
    {
        $version = $this->authorizedVersion($user, $id, $preview);
        try {
            $bytes = VersionVault::verifiedBytes($version);
        } catch (Throwable $e) {
            report($e);
            if ($preview) {
                Audit::record('version.preview.failed', 'document_version', $id);
            }
            abort(409, 'No se pudo verificar la integridad de la versión.');
        }
        // La concesión o la vigencia pueden haber cambiado mientras se consultaba el almacén privado.
        $this->authorizedVersion($user->refresh(), $id, $preview);

        return [$version, $bytes];
    }
}
