<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\DocumentVersion;
use DateTimeImmutable;

final class DocumentVersionRows
{
    /** La versión ya está autorizada. El historial solo aporta datos públicos de publicaciones previas.
     *
     * @return list<array{number:int,author:string,approver:string,approved_on:string,classification:string,published:bool}>
     */
    public static function forVersion(object $version): array
    {
        $versions = DocumentVersion::query()
            ->leftJoin('users as authors', 'authors.id', '=', 'document_versions.author_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'document_versions.reviewer_id')
            ->where('document_versions.document_id', $version->document_id)
            ->whereNotNull('document_versions.confirmed_at')
            ->where(fn ($q) => $q->where('document_versions.id', $version->id)
                ->orWhere(fn ($prior) => $prior->where('document_versions.number', '<', $version->number)
                    ->whereIn('document_versions.status', ['published', 'obsolete'])
                    ->whereNotNull('document_versions.published_at')))
            ->orderByDesc('document_versions.number')
            ->toBase()->get([
                'document_versions.number', 'document_versions.status', 'document_versions.classification',
                'document_versions.reviewed_at', 'document_versions.published_at',
                'authors.name as author', 'reviewers.name as reviewer',
            ]);

        return $versions->map(function (object $row): array {
            // Una observación también guarda el revisor y la fecha, pero no acredita aprobación.
            $approved = in_array($row->status, ['approved', 'published', 'obsolete'], true);

            return [
                'number' => (int) $row->number,
                'author' => self::name($row->author),
                'approver' => $approved ? self::name($row->reviewer) : 'Pendiente',
                'approved_on' => ! $approved ? 'Pendiente' : ($row->reviewed_at ? (new DateTimeImmutable($row->reviewed_at))->format('d/m/Y') : 'Sin registrar'),
                'classification' => match ($row->classification) {
                    'public' => 'Pública', 'internal' => 'Interna', 'confidential' => 'Confidencial',
                    'restricted' => 'Restringida', default => 'Sin clasificar',
                },
                'published' => $row->published_at !== null && in_array($row->status, ['published', 'obsolete'], true),
            ];
        })->values()->all();
    }

    private static function name(?string $name): string
    {
        $text = trim((string) preg_replace('/[\p{Cc}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $name ?? ''));

        return $text !== '' ? $text : 'Sin registrar';
    }
}
