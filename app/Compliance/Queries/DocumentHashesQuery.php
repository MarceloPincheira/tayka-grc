<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\DocumentIssue;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentExport;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * @phpstan-type Issue array{id:int,format:string,issued_at:string,sha256:string}
 * @phpstan-type Publication array{number:int,sha256:string}
 */
final class DocumentHashesQuery
{
    private const SHA256 = '/\A[a-f0-9]{64}\z/';

    /** @return array{id:int,number:int,mime:string,sha256:string,issues:list<Issue>,history:list<Publication>} */
    public function forVersion(User $actor, int $id): array
    {
        $version = $this->authorized($actor, $id);
        $manage = DocumentPolicy::manage($actor, $version, 'history');
        $issues = $this->issues($version, $manage);
        $history = $this->history($actor, $version, $manage);

        // Una revocación puede dejar acceso solo a la publicación vigente durante la consulta.
        $latest = $this->authorized($actor->refresh(), $id);
        abort_if($manage && ! DocumentPolicy::manage($actor, $latest, 'history'), 403);
        abort_if($version->status !== $latest->status || $version->sha256 !== $latest->sha256, 409);

        return [
            'id' => $id, 'number' => $version->number, 'mime' => $version->mime, 'sha256' => $version->sha256,
            'issues' => $issues, 'history' => $history,
        ];
    }

    private function authorized(User $actor, int $id): object
    {
        $version = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')
            ->whereColumn('v.company_id', 'doc.company_id')->firstOrFail();
        abort_unless(DocumentPolicy::download($actor, $version), 403);
        abort_unless(preg_match(self::SHA256, $version->sha256), 409, 'La huella del contenido no es válida.');

        return $version;
    }

    /** @return list<Issue> */
    private function issues(object $version, bool $manage): array
    {
        $issues = DocumentIssue::query()->where('version_id', $version->id)
            ->where('source_sha256', $version->sha256)->whereIn('format', ['docx', 'pdf']);
        if (! $manage) {
            $version->current = DocumentPolicy::current()->where('v.id', $version->id)->exists();
            $version->superseded = DocumentPolicy::superseded($version);
            $issues->where('status', $version->status)->where('label', DocumentExport::label($version))
                ->where('valid_from', $version->valid_from)->where('valid_until', $version->valid_until);
        }

        return $issues->orderByDesc('issued_at')->orderByDesc('id')->get(['id', 'format', 'issued_at', 'sha256'])
            ->filter(fn ($issue) => preg_match(self::SHA256, $issue->sha256))
            ->map(fn ($issue) => [
                'id' => $issue->id, 'format' => $issue->format, 'sha256' => $issue->sha256,
                'issued_at' => CarbonImmutable::parse($issue->issued_at)->toIso8601String(),
            ])->values()->all();
    }

    /** @return list<Publication> */
    private function history(User $actor, object $version, bool $manage): array
    {
        // La gestión cubre la misma ficha y empresa. Los demás permisos dependen de cada publicación vigente.
        $publications = $manage
            ? DocumentPolicy::versions()->select('v.number', 'v.sha256')
                ->whereNull('doc.request_id')->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
                ->whereIn('v.status', ['published', 'obsolete'])->whereNotNull('v.published_at')
            : DocumentPolicy::current();
        $prior = $publications->where('v.document_id', $version->document_id)->where('v.company_id', $version->company_id)
            ->where('v.number', '<', $version->number)->orderByDesc('v.number')->get();
        if (! $manage && $prior->isNotEmpty()) {
            $access = new DocumentReadingBatch(collect([$actor]), $prior);
            $prior = $prior->filter(fn ($row) => $access->granted($actor, $row) !== null);
        }

        return $prior->filter(fn ($row) => preg_match(self::SHA256, $row->sha256))
            ->map(fn ($row) => ['number' => $row->number, 'sha256' => $row->sha256])->values()->all();
    }
}
