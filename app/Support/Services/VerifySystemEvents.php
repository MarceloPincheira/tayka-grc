<?php

namespace App\Support\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class VerifySystemEvents
{
    public function run(?string $seal, ?string $verify): string
    {
        $pin = $verify === null ? null : $this->read($verify);
        $chain = DB::transaction(function () use ($pin) {
            $this->checkCoverage();
            // to_jsonb convierte occurred_at con la zona de la sesión, igual que al agregar el evento.
            DB::statement("SET LOCAL timezone='UTC'");

            return DB::selectOne(<<<'SQL'
                WITH chain AS (
                    SELECT id, event_hash, prev_hash,
                        lag(event_hash,1,repeat('0',64)) OVER (ORDER BY id) AS expected,
                        encode(sha256(convert_to((to_jsonb(e)-'event_hash')::text,'UTF8')),'hex') AS actual
                    FROM public.system_events e
                )
                SELECT count(*) AS total, coalesce(max(id),0) AS last_id,
                    coalesce((SELECT event_hash FROM public.system_events ORDER BY id DESC LIMIT 1),repeat('0',64)) AS last_hash,
                    min(id) FILTER (WHERE prev_hash <> expected OR event_hash <> actual) AS broken,
                    max(event_hash) FILTER (WHERE id = ?) AS pinned
                FROM chain
                SQL, [$pin['id'] ?? 0]);
        });

        if ($chain->broken !== null) {
            throw new RuntimeException("Huella o enlace incoherente desde el evento #{$chain->broken}.");
        }
        if ($pin !== null && $pin['id'] !== 0 && $chain->pinned !== $pin['hash']) {
            throw new RuntimeException('El historial no coincide con el comprobante guardado.');
        }
        if ($seal !== null) {
            $this->save($seal, (int) $chain->last_id, $chain->last_hash);
        }

        return "Cobertura y cadena verificadas. Eventos revisados {$chain->total}. Último identificador {$chain->last_id}."
            .($pin !== null ? ' Comprobante válido.' : ' Sin contraste externo.')
            .($seal !== null ? ' Comprobante creado.' : '');
    }

    private function checkCoverage(): void
    {
        $triggers = DB::select(<<<'SQL'
            SELECT c.relname, t.tgname, t.tgtype, p.proname
            FROM pg_catalog.pg_trigger t
            JOIN pg_catalog.pg_class c ON c.oid = t.tgrelid
            JOIN pg_catalog.pg_proc p ON p.oid = t.tgfoid
            WHERE c.relnamespace = 'public'::regnamespace AND p.pronamespace = c.relnamespace
                AND NOT t.tgisinternal AND t.tgenabled IN ('O','A') AND t.tgqual IS NULL
                AND t.tgattr = ''::int2vector
            SQL);
        $seen = [];
        foreach ($triggers as $trigger) {
            $seen[$trigger->relname][$trigger->tgname] = [$trigger->proname, (int) $trigger->tgtype];
        }
        // Tipos pg_trigger: BEFORE UPDATE/DELETE/TRUNCATE, AFTER ROW I/U/D y AFTER TRUNCATE.
        if (($seen['system_events']['tayka_immutable'] ?? null) !== ['tayka_immutable', 58]) {
            throw new RuntimeException('Falta protección en system_events.');
        }
        foreach (SystemEventCoverage::tables() as $table) {
            if (($seen[$table]['tayka_changes'] ?? null) !== ['tayka_capture_change', 29]
                || ($seen[$table]['tayka_truncate'] ?? null) !== ['tayka_capture_change', 32]) {
                throw new RuntimeException("Falta cobertura en la tabla $table.");
            }
        }
    }

    private function signature(int $id, string $hash): string
    {
        $key = config('app.system_events_key') ?: config('app.key');
        if (! is_string($key) || $key === '') {
            throw new RuntimeException('Falta la clave del comprobante.');
        }

        return hash_hmac('sha256', "tayka/system-events/v1/$id/$hash", $key);
    }

    /** @return array{id:int,hash:string} */
    private function read(string $path): array
    {
        if (str_contains($path, '://') || ! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('No se pudo abrir el comprobante local.');
        }
        $contents = file_get_contents($path, false, null, 0, 1025);
        $data = is_string($contents) && strlen($contents) <= 1024 ? json_decode($contents, true, 4) : null;
        if (! is_array($data) || array_keys($data) !== ['version', 'id', 'hash', 'signature'] || $data['version'] !== 1
            || ! is_int($data['id']) || $data['id'] < 0 || ! is_string($data['hash']) || ! preg_match('/^[0-9a-f]{64}$/D', $data['hash'])
            || ! is_string($data['signature']) || ! hash_equals($this->signature($data['id'], $data['hash']), $data['signature'])) {
            throw new RuntimeException('El comprobante no es auténtico o su formato es inválido.');
        }

        return ['id' => $data['id'], 'hash' => $data['hash']];
    }

    private function save(string $path, int $id, string $hash): void
    {
        $contents = json_encode(['version' => 1, 'id' => $id, 'hash' => $hash, 'signature' => $this->signature($id, $hash)], JSON_THROW_ON_ERROR)."\n";
        $mask = umask(0077);
        try {
            $file = $path !== '' && ! str_contains($path, '://') ? @fopen($path, 'xb') : false;
        } finally {
            umask($mask);
        }
        if ($file === false) {
            throw new RuntimeException('Se requiere un archivo local nuevo para guardar el comprobante.');
        }
        try {
            if (fwrite($file, $contents) !== strlen($contents) || ! fflush($file) || ! fsync($file)) {
                throw new RuntimeException('No se pudo guardar el comprobante completo.');
            }
        } finally {
            fclose($file);
        }
    }
}
