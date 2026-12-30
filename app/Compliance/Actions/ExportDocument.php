<?php

namespace App\Compliance\Actions;

use App\Compliance\Models\DocumentIssue;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentExport;
use App\Compliance\Services\DocumentLogo;
use App\Compliance\Services\TemplatePresentation;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LengthException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * @phpstan-import-type IssueKey from DocumentIssue
 *
 * @phpstan-type PreparedExport array{
 *     identity: IssueKey, hash: string, prefix: string, source: string, candidate: ?string, number: int
 * }
 */
final class ExportDocument
{
    /** @return array{bytes: string, filename: string, issue_id: ?int} */
    public function execute(User $actor, int $id, string $format, bool $bundle, bool $preview): array
    {
        try {
            // La conversión puede tardar. Bloqueamos la versión solo al verificar y entregar la copia.
            $prepared = $this->prepare($actor, $id, $format, $bundle);
            $delivery = DB::transaction(fn () => $this->deliver($actor, $prepared, $bundle, $preview));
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

        $prefix = $prepared['prefix'];

        return $delivery + [
            'filename' => $bundle ? "$prefix-$format.zip" : "$prefix.$format",
        ];
    }

    /** @return PreparedExport */
    private function prepare(User $actor, int $id, string $format, bool $bundle): array
    {
        $version = $this->authorizedVersion($actor, $id, $bundle);
        $sheet = TemplatePresentation::forVersion($version);
        $logo = ! $sheet && $format === 'docx' ? DocumentLogo::current() : null;
        $identity = DocumentIssue::identity($version, $format, $logo, $sheet);
        $name = substr(Str::slug($version->title), 0, 90) ?: 'documento';
        $source = VersionVault::verifiedBytes($version);

        $candidate = null;
        if (! DocumentIssue::query()->where($identity)->exists()) {
            $candidate = $sheet?->render($format) ?? DocumentExport::render($version, $source, $format, $logo);
        }

        return [
            'identity' => $identity,
            'hash' => $version->sha256,
            'prefix' => "$name-$version->document_id-v$version->number",
            'number' => $version->number,
            'source' => $source,
            'candidate' => $candidate,
        ];
    }

    /**
     * @param  PreparedExport  $prepared
     * @return array{bytes:string, issue_id:?int}
     */
    private function deliver(User $actor, array $prepared, bool $bundle, bool $preview): array
    {
        $identity = $prepared['identity'];
        $id = $identity['version_id'];
        $format = $identity['format'];
        $latest = $this->authorizedVersion($actor, $id, $bundle, lock: true);
        $this->verifyPresentation($prepared, $latest);

        if ($preview) {
            $existing = DocumentIssue::query()->where($identity)->first();
            $copy = $existing?->verifiedBytes($latest->sha256) ?? $prepared['candidate'];
            abort_if($copy === null, 409);
            $this->authorizeFiles($actor, $latest, $bundle);
            Audit::record('document.export.preview', 'document_version', $id);

            return ['bytes' => $copy, 'issue_id' => null];
        }

        $issue = DocumentIssue::obtain($identity, $latest->sha256, $prepared['candidate'], $actor->id);
        $copy = $issue->verifiedBytes($latest->sha256);
        $delivery = $bundle ? DocumentIssue::bundle($prepared['prefix'], $format, $prepared['source'], $copy) : $copy;
        $this->authorizeFiles($actor, $latest, $bundle);

        if ($issue->wasRecentlyCreated) {
            Audit::record('document.export.issued', 'document_version', $id, [
                'format' => $format,
                'issue_id' => $issue->id,
            ]);
        }
        Audit::record($bundle ? 'document.export.bundle' : 'document.export', 'document_version', $id, [
            'format' => $format,
            'number' => $prepared['number'],
        ]);

        return ['bytes' => $delivery, 'issue_id' => $issue->id];
    }

    /** @param PreparedExport $prepared */
    private function verifyPresentation(array $prepared, object $latest): void
    {
        $format = $prepared['identity']['format'];
        $sheet = TemplatePresentation::forVersion($latest, lock: true);
        $logo = ! $sheet && $format === 'docx' ? DocumentLogo::current(lock: true) : null;
        $identity = DocumentIssue::identity($latest, $format, $logo, $sheet);

        abort_if(
            $prepared['identity'] !== $identity || $prepared['hash'] !== $latest->sha256,
            409,
            'Cambió el estado del documento o su presentación. Actualiza la ficha y vuelve a exportar.',
        );
    }

    private function authorizeFiles(User $actor, object $version, bool $bundle): void
    {
        abort_unless(DocumentPolicy::download($actor->refresh(), $version, 'export'), 403);
        abort_if($bundle && ! DocumentPolicy::download($actor, $version, 'download'), 403);
    }

    private function authorizedVersion(User $actor, int $id, bool $bundle, bool $lock = false): object
    {
        $version = DocumentPolicy::versions()
            ->where('v.id', $id)
            ->whereNull('doc.request_id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
        abort_if($version === null, 404);
        $this->authorizeFiles($actor, $version, $bundle);
        abort_unless($version->mime === VersionVault::MARKDOWN, 404);

        $version->current = DocumentPolicy::current()->where('v.id', $id)->exists();
        $version->superseded = DocumentPolicy::superseded($version);

        return $version;
    }
}
