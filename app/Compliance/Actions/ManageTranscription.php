<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\TranscriptionCorrectionData;
use App\Compliance\Models\DocumentTranscription;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentLogo;
use App\Compliance\Services\ExtractDocumentText;
use App\Compliance\Services\RichDocument;
use App\Compliance\Services\RichMarkdown;
use App\Compliance\Services\TranscriptionSheet;
use App\Compliance\Services\VersionVault;
use App\Compliance\Services\WordTranscription;
use App\Identity\Models\GroupLogo;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * @phpstan-import-type EditorNode from RichDocument
 *
 * @phpstan-type Revision array{revision: int, date: string, author: string, automatic: bool, ...}
 */
final class ManageTranscription
{
    public function __construct(private ExtractDocumentText $converter) {}

    private function authorize(User $user, int $id, bool $write, bool $lock = false, bool $download = false): object
    {
        $query = DocumentPolicy::versions()->whereNull('doc.request_id')
            ->whereColumn('v.company_id', 'doc.company_id')->where('v.id', $id);
        $version = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        $user->refresh();
        if (! DocumentPolicy::download($user, $version)
            || ($download && ! DocumentPolicy::download($user, $version, 'download'))
            || ($write && ! DocumentPolicy::manage($user, $version, 'transcribe'))) {
            Audit::record('transcription.denied', 'document_version', $id);
            abort(403);
        }
        if (! in_array($version->mime, [ExtractDocumentText::DOCX, ExtractDocumentText::PDF], true)) {
            throw ValidationException::withMessages(['file' => 'Esta versión no es un archivo Word DOCX ni PDF.']);
        }

        return $version;
    }

    private function original(object $version): string
    {
        try {
            return VersionVault::verifiedBytes($version);
        } catch (Throwable) {
            abort(409, 'No se pudo comprobar la integridad del archivo original.');
        }
    }

    /** @return array{EditorNode|null, string, string} */
    private function extract(string $mime, string $bytes): array
    {
        if ($mime === ExtractDocumentText::DOCX) {
            $word = WordTranscription::extract($bytes);
            if ($word !== null) {
                $markdown = RichMarkdown::render($word['body']);
                VersionVault::validateMarkdown($markdown);

                return [$word['body'], $markdown, 'Coteja imágenes, notas, campos y distribución con el Word original.'];
            }
        }
        [$markdown, $notice] = $this->converter->extract($mime, $bytes);

        return [null, $markdown, $notice];
    }

    /** @return array{EditorNode|null, string, string} */
    private function correction(TranscriptionCorrectionData $data): array
    {
        $body = $data->editor_json !== null ? RichDocument::decode($data->editor_json) : null;
        $markdown = $body === null ? ($data->markdown ?? '') : RichMarkdown::render($body);
        VersionVault::validateMarkdown($markdown);

        return [$body, $markdown, ''];
    }

    public function save(User $user, int $id, ?TranscriptionCorrectionData $correction = null): int
    {
        $version = $this->authorize($user, $id, true);
        $bytes = $this->original($version);
        $base = $correction->base_revision ?? 0;
        if (! $correction) {
            abort_if(DocumentTranscription::where('version_id', $id)->exists(), 409, 'Ya existe una transcripción.');
            [$body, $markdown, $notice] = $this->extract($version->mime, $bytes);
        } else {
            [$body, $markdown, $notice] = $this->correction($correction);
        }

        return DB::transaction(function () use ($user, $id, $version, $base, $body, $markdown, $notice) {
            $source = $this->authorize($user, $id, true, true);
            $previous = DocumentTranscription::where('version_id', $id)->latest('revision')->first();
            abort_if(($previous->revision ?? 0) !== $base || $source->sha256 !== $version->sha256 ||
                ($previous && $previous->source_sha256 !== $source->sha256), 409, 'La versión o la transcripción cambió. Actualiza la ficha.');
            $record = new DocumentTranscription;
            $record->version_id = $id;
            $record->revision = $base + 1;
            $record->source_sha256 = $source->sha256;
            $record->markdown = $markdown;
            $record->editor_json = $body;
            $record->notice = $previous->notice ?? $notice;
            $record->author_id = $user->id;
            $record->created_at = now();
            $record->save();
            Audit::record($base ? 'transcription.correct' : 'transcription.extract', 'document_version', $id, ['revision' => $record->revision]);

            return $record->revision;
        });
    }

    /**
     * @return array{name: string, markdown: string}|array{
     *     current: (Revision&array{markdown: string, notice: ?string, ...})|null,
     *     history: Collection<int, covariant Revision>|array{}, can_manage: bool, logo_available?: true,
     *     sheet?: array<string, mixed>
     * }
     */
    public function read(User $user, int $id, ?int $revision = null, bool $download = false, bool $withLogo = false): array
    {
        $version = $this->authorize($user, $id, false, download: $download);
        $records = DocumentTranscription::query()->where('version_id', $id)->latest('revision');
        $record = (clone $records)->when($revision !== null, fn ($q) => $q->where('revision', $revision))->first();
        $manage = DocumentPolicy::manage($user, $version, 'transcribe');
        abort_if(! $record && ($revision !== null || $download || ! $manage), 404);
        if (! $record) {
            return ['current' => null, 'history' => [], 'can_manage' => true];
        }
        $bytes = $this->original($version);
        $word = ! $download && $version->mime === ExtractDocumentText::DOCX ? WordTranscription::extract($bytes) : null;
        $logo = $download && $withLogo ? DocumentLogo::current() : null;
        $version = $this->authorize($user, $id, false, download: $download);
        abort_unless(hash_equals($version->sha256, $record->source_sha256), 409);
        if ($download) {
            $suffix = $logo ? '-con-logo' : '';
            $markdown = $logo ? $logo->markdown($record->markdown) : $record->markdown;
            Audit::record('transcription.download', 'document_version', $id, ['revision' => $record->revision] + ($logo ? ['logo' => true] : []));

            return ['name' => "documento-$version->document_id-v$version->number-r$revision$suffix.md", 'markdown' => $markdown];
        }
        $manage = DocumentPolicy::manage($user, $version, 'transcribe');
        $history = $records->leftJoin('users', 'users.id', '=', 'document_transcriptions.author_id')
            ->get(['revision', 'document_transcriptions.created_at', 'users.name as author'])
            ->map(fn ($row) => [
                'revision' => $row->revision,
                'date' => $row->created_at,
                'author' => $row->author ?? 'Cuenta eliminada',
                'automatic' => $row->revision === 1,
            ]);
        $notice = $record->notice;
        if ($version->mime === ExtractDocumentText::DOCX && $word === null) {
            $notice = 'Formato limitado. Se conserva el texto disponible. '.$notice;
        }
        $current = $history->firstWhere('revision', $record->revision) + [
            'markdown' => $record->markdown,
            // Solo la extracción automática anterior puede reconstruirse desde el original.
            'editor_json' => $record->editor_json ?? ($record->revision === 1 ? ($word['body'] ?? null) : null),
            'header' => $word['header'] ?? '',
            'footer' => $word['footer'] ?? '',
            'notice' => $notice,
        ];
        Audit::record('transcription.view', 'document_version', $id, ['revision' => $record->revision]);

        return [
            'current' => $current,
            'history' => $history,
            'sheet' => TranscriptionSheet::forVersion($version, $user),
            'can_manage' => $manage,
            ...GroupLogo::configured() ? ['logo_available' => true] : [],
        ];
    }
}
