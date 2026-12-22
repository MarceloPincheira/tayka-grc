<?php

namespace App\Extension\Models;

use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToReadFile;
use Throwable;

final class ExtensionProof extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['object_key', 'sha256'];

    public static function store(User $actor, UploadedFile $file): int
    {
        $bytes = $file->get();
        if (! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages(['evidence' => 'Selecciona un archivo con contenido.']);
        }

        return self::storeBytes($actor, $bytes, (string) $file->extension(), (string) $file->getMimeType());
    }

    public static function text(User $actor, string $text): int
    {
        return self::storeBytes($actor, $text, 'txt', 'text/plain');
    }

    private static function storeBytes(User $actor, string $bytes, string $extension, string $mime): int
    {
        $disk = Storage::disk('private');
        $key = 'extension/'.Str::uuid();
        $proof = self::create(['extension' => $extension, 'author_id' => $actor->id, 'mime' => $mime,
            'bytes' => strlen($bytes), 'object_key' => $key, 'sha256' => hash('sha256', $bytes)]);
        DB::afterRollBack(static function () use ($disk, $key) {
            try {
                $disk->delete($key);
            } catch (Throwable $error) {
                report($error);
            }
        });
        $disk->put($key, Crypt::encryptString(base64_encode($bytes)), ['visibility' => 'private']);
        if ($proof->verified() === null) {
            throw ValidationException::withMessages(['evidence' => 'No se pudo verificar el respaldo privado. Vuelve a intentarlo.']);
        }

        return $proof->id;
    }

    public function verified(): ?string
    {
        try {
            $encrypted = Storage::disk('private')->get($this->object_key);
            if (! is_string($encrypted)) {
                return null;
            }
            $bytes = base64_decode(Crypt::decryptString($encrypted), true);
        } catch (DecryptException|UnableToReadFile) {
            return null;
        }

        return $bytes !== false && strlen($bytes) === $this->bytes && hash_equals($this->sha256, hash('sha256', $bytes)) ? $bytes : null;
    }

    /** @param 'respaldo'|'asistencia'|'evaluacion' $prefix */
    public static function download(?int $id, string $prefix = 'respaldo'): Response
    {
        $proof = self::find($id);
        abort_unless($proof !== null, 403);
        $bytes = $proof->verified();
        if ($bytes === null) {
            Audit::record('extension.damaged', 'extension_proof', $id);
            abort(409);
        }
        Audit::record('extension.download', 'extension_proof', $id);

        return response($bytes, 200, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="'.$prefix.'-'.$id.'.'.$proof->extension.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
