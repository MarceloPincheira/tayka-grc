<?php

namespace App\Compliance\Services;

use App\Compliance\Models\Document;
use App\Compliance\Models\DocumentVersion;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToReadFile;
use Throwable;

final class VersionVault
{
    public const FILE = 'required|file|max:10240|mimes:txt,csv,pdf,jpg,jpeg,png,docx,xlsx';

    public const MARKDOWN = 'text/markdown';

    public const MAX_TEXT_BYTES = 256 * 1024;

    /**
     * La carga pendiente se conserva para conciliación si falla el almacenamiento o la confirmación.
     *
     * @param  array{company_id: int, kind: string, title: string, id?: int|null, request_id?: int}  $document
     * @param  array<string, scalar|\DateTimeInterface|null>  $version
     * @param  callable(object): string  $confirm
     */
    public static function store(User $user, UploadedFile|string $file, array $document, array $version, callable $confirm, ?int $baseVersionId = null): void
    {
        $markdown = is_string($file);
        if ($markdown) {
            self::validateMarkdown($file);
        }
        $content = $markdown ? $file : $file->get();
        $mime = $markdown ? self::MARKDOWN : $file->getMimeType();
        if ($content === false || $content === '') {
            throw ValidationException::withMessages(['file' => 'El archivo no puede estar vacío.']);
        }
        $key = 'compliance/'.Str::uuid();
        $id = DB::transaction(function () use ($user, $document, $version, $content, $key, $mime, $baseVersionId) {
            if (isset($document['id'])) {
                $doc = Document::query()->lockForUpdate()->findOrFail($document['id']);
                abort_unless($doc->request_id === null && $doc->company_id === $document['company_id'] && $doc->kind === $document['kind'], 403);
                $doc->requireLatestVersion($baseVersionId);
            } elseif (isset($document['request_id'])) {
                DB::table('evidence_requests')->where('id', $document['request_id'])->lockForUpdate()->firstOrFail();
                $doc = Document::query()->where('request_id', $document['request_id'])->lockForUpdate()->first();
            } else {
                $doc = Document::pendingCreation($document['company_id'], $document['kind'], $document['title'], $user->id);
            }
            if (! isset($doc)) {
                unset($document['id']);
                $doc = Document::query()->findOrFail(Document::query()->insertGetId($document));
            }
            $number = 1 + (int) $doc->versions()->max('number');
            $id = DocumentVersion::query()->insertGetId($version + [
                'document_id' => $doc->id, 'company_id' => $doc->company_id, 'title' => $doc->title, 'number' => $number,
                'author_id' => $user->id, 'created_at' => now(), 'object_key' => $key, 'bytes' => strlen($content),
                'mime' => $mime, 'sha256' => hash('sha256', $content),
            ]);
            Audit::record('version.pending', 'document_version', $id, ['document_id' => $doc->id, 'number' => $number]);

            return $id;
        });
        $pending = DB::table('document_versions')->where('id', $id)->firstOrFail();
        try {
            Storage::disk('private')->put($key, Crypt::encryptString(base64_encode($content)), ['visibility' => 'private']);
            self::verifiedBytes($pending);
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages([($markdown ? 'markdown' : 'file') => 'No se pudo verificar la carga. La versión sigue pendiente de conciliación.']);
        }
        DB::transaction(function () use ($pending, $id, $confirm, $baseVersionId, $document) {
            if (! isset($document['request_id'])) {
                $doc = Document::query()->lockForUpdate()->findOrFail($pending->document_id);
                $doc->requireLatestVersion($baseVersionId);
            }
            $status = $confirm($pending);
            DB::table('document_versions')->where('id', $id)->update(['status' => $status, 'confirmed_at' => now()]);
            Audit::record('version.confirmed', 'document_version', $id, ['status' => $status]);
        });
    }

    public static function validateMarkdown(string $text): void
    {
        if (strlen($text) > self::MAX_TEXT_BYTES) {
            throw ValidationException::withMessages(['markdown' => 'El contenido Markdown admite hasta 256 KiB.']);
        }
        if (! mb_check_encoding($text, 'UTF-8') || ! preg_match('/[^\s\p{Cf}]/u', $text)
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F-\x{9F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $text)) {
            throw ValidationException::withMessages(['markdown' => 'Escribe texto UTF-8 no vacío y sin caracteres de control.']);
        }
    }

    public static function verifiedBytes(object $version, bool $markDamaged = true): string
    {
        $disk = Storage::disk('private');
        try {
            $encrypted = $disk->get($version->object_key);
        } catch (UnableToReadFile $error) {
            // Una caída temporal del almacenamiento no debe invalidar todos los objetos.
            if ($markDamaged && ! $disk->exists($version->object_key)) {
                self::markDamaged($version);
            }
            throw $error;
        }
        try {
            $bytes = base64_decode(Crypt::decryptString($encrypted), true);
            if ($bytes === false || ! hash_equals($version->sha256, hash('sha256', $bytes)) || strlen($bytes) !== $version->bytes) {
                throw new \UnexpectedValueException('La integridad del archivo no coincide.');
            }

            return $bytes;
        } catch (Throwable $exception) {
            if ($markDamaged) {
                self::markDamaged($version);
            }
            throw $exception;
        }
    }

    private static function markDamaged(object $version): void
    {
        if (! $version->confirmed_at || $version->damaged_at) {
            return;
        }
        DB::transaction(function () use ($version) {
            $updated = DB::table('document_versions')->where('id', $version->id)->whereNull('damaged_at')->update(['damaged_at' => now()]);
            if (! $updated) {
                return;
            }
            Audit::record('version.damaged', 'document_version', $version->id);
            $request = DB::table('documents')->where('id', $version->document_id)->value('request_id');
            if ($request && $version->status === 'review') {
                DB::table('evidence_requests')->where('id', $request)->where('status', 'review')->update(['status' => 'observed']);
                $task = DB::table('evidence_requests')->where('id', $request)->firstOrFail();
                EvidenceNotices::notify($task, "evidence.damaged.$version->id", "No se pudo comprobar la integridad de la versión $version->number. Presenta una corrección.");
            }
            foreach (User::role('oficial')->where('active', true)->get() as $officer) {
                if ($officer->enabled()) {
                    Inbox::send($officer->id, "version.damaged.$version->id", "Se detectó un problema de integridad en la versión #$version->id.", $request ? "/evidencias?request_id=$request" : null);
                }
            }
        });
    }

    /** Comprueba el contenido antes de decidir. El rechazo por integridad debe sobrevivir a la transacción de revisión. */
    public static function verifyForDecision(object $version): void
    {
        abort_unless($version->confirmed_at && ! $version->damaged_at, 409);
        try {
            self::verifyContent($version);
        } catch (Throwable $e) {
            report($e);
            abort(409, 'La versión no se puede verificar.');
        }
    }

    private static function verifyContent(object $version): void
    {
        self::verifiedBytes($version);
        if ($version->mime === self::MARKDOWN) {
            DocumentDesign::forVersion($version->id);
        }
    }

    /** @return list<string> */
    public static function reconcile(): array
    {
        $issues = [];
        $known = [];
        foreach (DB::table('document_versions')->orderBy('id')->cursor() as $version) {
            $known[$version->object_key] = true;
            if (! $version->confirmed_at || $version->damaged_at) {
                $issues[] = "Versión $version->id incompleta o dañada";

                continue;
            }
            try {
                self::verifyContent($version);
            } catch (Throwable) {
                $issues[] = "No se pudo verificar la versión $version->id";
            }
        }
        foreach (Storage::disk('private')->allFiles('compliance') as $key) {
            if (! isset($known[$key])) {
                $issues[] = "Objeto sin referencia · $key";
            }
        }

        return $issues;
    }
}
