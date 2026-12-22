<?php

namespace App\Compliance\Models;

use App\Compliance\Services\DocumentExport;
use App\Compliance\Services\DocumentLogo;
use App\Compliance\Services\TemplatePresentation;
use App\Compliance\Services\VersionVault;
use Illuminate\Database\Eloquent\Model;
use LengthException;
use RuntimeException;
use UnexpectedValueException;
use ZipStream\ZipStream;

/**
 * @phpstan-type IssueKey array{
 *     version_id: int, format: string, status: string, label: string,
 *     valid_from: string, valid_until: ?string, logo_fingerprint: string
 * }
 */
final class DocumentIssue extends Model
{
    public $timestamps = false;

    private const MAX_BYTES = 10 * 1024 * 1024;

    protected $hidden = ['content', 'source_sha256', 'sha256', 'logo_fingerprint'];

    protected function casts(): array
    {
        return ['content' => 'encrypted'];
    }

    /** @return IssueKey */
    public static function identity(object $version, string $format, ?DocumentLogo $logo, ?TemplatePresentation $sheet = null): array
    {
        return [
            'version_id' => $version->id, 'format' => $format,
            'status' => $version->status, 'label' => DocumentExport::label($version),
            'valid_from' => $version->valid_from, 'valid_until' => $version->valid_until,
            // El índice existente distingue también el diseño completo y sus valores resueltos.
            'logo_fingerprint' => $sheet->fingerprint ?? $logo->fingerprint ?? '',
        ];
    }

    /**
     * Con la versión bloqueada, una segunda solicitud recoge el ejemplar de la primera.
     *
     * @param  IssueKey  $identity
     */
    public static function obtain(array $identity, string $sourceHash, ?string $candidate, int $actor): self
    {
        $existing = self::query()->where($identity)->first();
        if ($existing) {
            return $existing;
        }
        if ($candidate === null) {
            throw new UnexpectedValueException('No se encontró el ejemplar emitido.');
        }
        if (strlen($candidate) > self::MAX_BYTES) {
            throw new LengthException;
        }

        $issue = new self;
        $issue->forceFill($identity + [
            'source_sha256' => $sourceHash, 'sha256' => hash('sha256', $candidate),
            'bytes' => strlen($candidate), 'content' => $candidate,
            'issued_by' => $actor, 'issued_at' => now(),
        ])->saveOrFail();

        return $issue;
    }

    public function verifiedBytes(string $sourceHash): string
    {
        $bytes = $this->content;
        if (! hash_equals($sourceHash, $this->source_sha256) || $this->bytes > self::MAX_BYTES
            || strlen($bytes) !== $this->bytes || ! hash_equals($this->sha256, hash('sha256', $bytes))) {
            throw new UnexpectedValueException('No se pudo verificar el ejemplar emitido.');
        }

        return $bytes;
    }

    public static function bundle(string $prefix, string $format, string $source, string $bytes): string
    {
        if (strlen($source) > VersionVault::MAX_TEXT_BYTES || strlen($bytes) > self::MAX_BYTES) {
            throw new LengthException;
        }

        // Solo dos entradas con nombres internos. El ZIP nunca se escribe en disco.
        $stream = fopen('php://memory', 'w+b');
        if ($stream === false) {
            throw new RuntimeException('No se pudo preparar la descarga.');
        }
        try {
            $zip = new ZipStream(outputStream: $stream, sendHttpHeaders: false, enableZip64: false);
            $zip->addFile("$prefix.md", $source);
            $zip->addFile("$prefix.$format", $bytes);
            $length = $zip->finish();
            rewind($stream);
            $result = stream_get_contents($stream);
            if ($result === false || strlen($result) !== $length) {
                throw new RuntimeException('El ZIP está incompleto.');
            }

            return $result;
        } finally {
            fclose($stream);
        }
    }
}
