<?php

namespace App\Compliance\Services;

use App\Compliance\Models\DocumentTemplateRevision;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Compliance\Queries\DocumentVersionRows;
use App\Identity\Models\GroupLogo;
use App\Models\User;

/** @phpstan-import-type Layout from DocumentSections */
final class TranscriptionSheet
{
    /**
     * La fuente está autorizada. Solo se entrega el diseño, sin el cuerpo de ejemplo.
     *
     * @return array<string, mixed>
     */
    public static function forVersion(object $version, User $actor): array
    {
        $design = self::design($version->kind);
        $fields = TemplatePresentation::fields($version);
        $fields['pagina.actual'] = $fields['pagina.total'] = '…';

        return [
            'title' => $version->title,
            'number' => $version->number,
            'template' => $design,
            'fields' => $fields,
            'logo_url' => $design ? self::logo($design['layout'], $actor) : null,
            'version_rows' => DocumentVersionRows::forVersion($version),
        ];
    }

    /** @param Layout $layout */
    private static function logo(array $layout, User $actor): ?string
    {
        if ($layout['logoPosition'] === 'none') {
            return null;
        }

        return DocumentTemplatePolicy::manage($actor)
            ? GroupLogo::settings()['url']
            : (TemplatePresentation::logo($layout)['src'] ?? null);
    }

    /**
     * Preferir el modelo general a otros del mismo tipo, como actas o manuales.
     *
     * @return array{revision_id:int,revision:int,name:string,kind:string,layout:Layout}|null
     */
    private static function design(string $kind): ?array
    {
        $preferred = match ($kind) {
            'procedure' => 'Procedimiento',
            'policy' => 'Política',
            'annex' => 'Anexo',
            default => null,
        };

        $design = DocumentTemplateRevision::current()
            ->where('kind', $kind)
            ->orderByRaw('case when name = ? then 0 else 1 end', [$preferred])
            ->orderBy('template_id')
            ->first(['id', 'revision', 'name', 'kind', 'layout']);

        if (! $design) {
            return null;
        }

        return [
            'revision_id' => $design->id,
            'revision' => $design->revision,
            'name' => $design->name,
            'kind' => $design->kind,
            'layout' => $design->layout,
        ];
    }
}
