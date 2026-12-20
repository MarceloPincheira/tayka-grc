<?php

namespace App\Compliance;

use App\Models\User;
use App\Support\Audit;
use App\Support\Inbox;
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

    /** La carga pendiente se conserva para conciliación si falla el almacenamiento o la confirmación. */
    public static function store(User $user, UploadedFile $file, array $document, array $version, callable $confirm): void
    {
        $content = $file->get();
        if ($content === false || $content === '') {
            throw ValidationException::withMessages(['file' => 'El archivo no puede estar vacío.']);
        }
        $key = 'compliance/'.Str::uuid();
        $id = DB::transaction(function () use ($user, $document, $version, $content, $key, $file) {
            if (isset($document['id'])) {
                $doc = DB::table('documents')->lockForUpdate()->where('id', $document['id'])->firstOrFail();
                abort_unless($doc->company_id === $document['company_id'] && $doc->kind === $document['kind'], 403);
            } elseif (isset($document['request_id'])) {
                DB::table('evidence_requests')->where('id', $document['request_id'])->lockForUpdate()->firstOrFail();
                $doc = DB::table('documents')->where('request_id', $document['request_id'])->lockForUpdate()->first();
            }
            if (! isset($doc)) {
                unset($document['id']);
                $doc = DB::table('documents')->where('id', DB::table('documents')->insertGetId($document))->firstOrFail();
            }
            $number = 1 + (int) DB::table('document_versions')->where('document_id', $doc->id)->max('number');
            $id = DB::table('document_versions')->insertGetId($version + [
                'document_id' => $doc->id, 'company_id' => $doc->company_id, 'title' => $doc->title, 'number' => $number,
                'author_id' => $user->id, 'created_at' => now(), 'object_key' => $key, 'bytes' => strlen($content),
                'mime' => $file->getMimeType(), 'sha256' => hash('sha256', $content),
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
            throw ValidationException::withMessages(['file' => 'No se pudo verificar la carga. La versión sigue pendiente de conciliación.']);
        }
        DB::transaction(function () use ($pending, $id, $confirm) {
            $status = $confirm($pending);
            DB::table('document_versions')->where('id', $id)->update(['status' => $status, 'confirmed_at' => now()]);
            Audit::record('version.confirmed', 'document_version', $id, ['status' => $status]);
        });
    }

    public static function verifiedBytes(object $version): string
    {
        $disk = Storage::disk('private');
        try {
            $encrypted = $disk->get($version->object_key);
        } catch (UnableToReadFile $error) {
            // Una caída temporal del almacenamiento no debe invalidar todos los objetos.
            if (! $disk->exists($version->object_key)) {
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
            self::markDamaged($version);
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
                $owner = DB::table('evidence_requests')->where('id', $request)->value('owner_id');
                Inbox::send($owner, "evidence.damaged.$version->id", "No se pudo comprobar la integridad de la versión $version->number. Presenta una corrección.", "/evidencias?request_id=$request");
            }
            foreach (User::role('oficial')->where('active', true)->get() as $officer) {
                if ($officer->enabled()) {
                    Inbox::send($officer->id, "version.damaged.$version->id", "Se detectó un problema de integridad en la versión #$version->id.", '/evidencias');
                }
            }
        });
    }

    /** Comprueba el contenido antes de decidir. El rechazo por integridad debe sobrevivir a la transacción de revisión. */
    public static function verifyForDecision(object $version): void
    {
        abort_unless($version->confirmed_at && ! $version->damaged_at, 409);
        try {
            self::verifiedBytes($version);
        } catch (Throwable $e) {
            report($e);
            abort(409, 'La versión no se puede verificar.');
        }
    }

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
                self::verifiedBytes($version);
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
