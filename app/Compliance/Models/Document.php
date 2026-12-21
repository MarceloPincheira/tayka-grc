<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Document extends Model
{
    public $timestamps = false;

    /** @return HasMany<DocumentVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    public static function pendingCreation(int $company, string $kind, string $title, int $author): ?self
    {
        // Serializa las altas de la misma empresa incluso cuando todavía no existe un documento que bloquear.
        DB::table('companies')->where('id', $company)->lockForUpdate()->firstOrFail(['id']);
        $matches = self::query()->whereNull('request_id')->where('company_id', $company)->where('kind', $kind)
            ->whereRaw("lower(btrim(regexp_replace(normalize(title, NFKC), '[[:space:]]+', ' ', 'g'))) =
                lower(btrim(regexp_replace(normalize(?, NFKC), '[[:space:]]+', ' ', 'g')))", [$title])
            ->limit(2)->lockForUpdate()->get();
        if ($matches->isEmpty()) {
            return null;
        }
        // El autor puede reintentar una primera carga interrumpida sin duplicar la ficha pendiente.
        $doc = $matches->first();
        if ($matches->count() === 1 && $doc->title === $title && $doc->versions()->exists()
            && ! $doc->versions()->where(fn ($q) => $q->whereNotNull('confirmed_at')->orWhere('author_id', '!=', $author))->exists()) {
            return $doc;
        }

        throw ValidationException::withMessages(['title' => 'Ya existe un documento de ese tipo y título en la empresa. Abre su historial para crear una nueva versión.']);
    }

    /** Se llama con el documento bloqueado, tanto al reservar el número como al confirmar la carga. */
    public function requireLatestVersion(?int $base): void
    {
        $latest = $this->versions()->whereNotNull('confirmed_at')->orderByDesc('number')->value('id');
        if ($latest !== $base) {
            throw ValidationException::withMessages(['base_version_id' => 'El documento cambió. Revisa la última versión antes de guardar tus cambios.']);
        }
    }
}
