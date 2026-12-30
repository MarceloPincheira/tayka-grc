<?php

namespace App\Compliance\Services;

use App\Compliance\Models\DocumentIssue;
use App\Compliance\Models\DocumentVersion;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;
use UnexpectedValueException;

final class DocumentManifest
{
    private const STATUSES = ['draft', 'review', 'approved', 'observed', 'published', 'obsolete'];

    /** El corte abarca todas las empresas de la instalación. Uso exclusivo de consola. */
    public function snapshot(): string
    {
        return DB::transaction(function (): string {
            if (DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            }
            DB::statement("SET LOCAL TIME ZONE 'UTC'");

            // Retener solo el manifiesto para que un fallo tardío no entregue un corte parcial.
            $output = $this->line(['schema' => 'tayka-documentos-v1']);
            $versions = $issues = 0;
            $originals = DocumentVersion::query()
                ->leftJoin('documents as d', 'd.id', '=', 'document_versions.document_id')
                ->select(['document_versions.*', 'd.company_id as owner_id', 'd.title as document_title', 'd.kind', 'd.request_id']);
            foreach ($originals->lazyById(100, 'document_versions.id', 'id') as $version) {
                try {
                    $output .= $this->version($version);
                    $versions++;
                } catch (Throwable) {
                    throw new DomainException("No se pudo verificar la versión #$version->id.");
                }
            }

            $exports = DocumentIssue::query()
                ->leftJoin('document_versions as v', 'v.id', '=', 'document_issues.version_id')
                ->select(['document_issues.*', 'v.sha256 as original_sha256']);
            // Cada fila incluye un ejemplar cifrado de hasta 10 MiB antes del cifrado.
            foreach ($exports->lazyById(1, 'document_issues.id', 'id') as $issue) {
                try {
                    $output .= $this->issue($issue);
                    $issues++;
                } catch (Throwable) {
                    throw new DomainException("No se pudo verificar la emisión #$issue->id.");
                }
            }

            return $output.$this->line(compact('versions', 'issues'));
        });
    }

    private function version(DocumentVersion $version): string
    {
        if (! $version->confirmed_at || $version->damaged_at || $version->getAttribute('owner_id') !== $version->company_id
            || ! in_array($version->status, self::STATUSES, true)) {
            throw new UnexpectedValueException;
        }
        VersionVault::verifiedBytes($version, markDamaged: false);
        $design = DocumentDesign::forVersion($version->id);
        // El nombre de perfil del autor de la plantilla puede cambiar después del corte.
        unset($design['template']['author']);
        $metadata = $version->only([
            'company_id', 'document_title', 'kind', 'request_id', 'title', 'mime', 'classification',
            'author_id', 'created_at', 'confirmed_at', 'reviewer_id', 'reviewed_at', 'published_at', 'obsolete_at',
            'valid_from', 'valid_until', 'source_note', 'comment', 'organization_wide', 'confirmation',
            'reading_days', 'target_company_id', 'area_id', 'position_id',
        ]);
        // Mantener idéntico el manifiesto de las versiones anteriores al SGSI común.
        if ($version->sgsi_group_name !== null) {
            $metadata['sgsi_group_name'] = $version->sgsi_group_name;
        }

        return $this->line([
            'version_id' => $version->id, 'document_id' => $version->document_id, 'number' => $version->number,
            'status' => $version->status, 'bytes' => $version->bytes, 'sha256' => $version->sha256,
            'metadata_sha256' => hash('sha256', json_encode([$metadata, $design], JSON_THROW_ON_ERROR)),
        ]);
    }

    private function issue(DocumentIssue $issue): string
    {
        if (! in_array($issue->format, ['pdf', 'docx'], true)) {
            throw new UnexpectedValueException;
        }
        $issue->verifiedBytes($issue->getAttribute('original_sha256'));
        $metadata = $issue->only([
            'source_sha256', 'status', 'label', 'valid_from', 'valid_until', 'logo_fingerprint', 'issued_at', 'issued_by',
        ]);

        return $this->line([
            'issue_id' => $issue->id, 'version_id' => $issue->version_id, 'format' => $issue->format,
            'bytes' => $issue->bytes, 'sha256' => $issue->sha256,
            'metadata_sha256' => hash('sha256', json_encode($metadata, JSON_THROW_ON_ERROR)),
        ]);
    }

    /** @param  array<string, int|string>  $values */
    private function line(array $values): string
    {
        return json_encode($values, JSON_THROW_ON_ERROR)."\n";
    }
}
