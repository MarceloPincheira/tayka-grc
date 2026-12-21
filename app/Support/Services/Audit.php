<?php

namespace App\Support\Services;

use Illuminate\Support\Facades\DB;

final class Audit
{
    /** @param array<string, mixed> $changes */
    public static function record(string $event, string $type, int|string $id, array $changes = [], ?string $result = null): void
    {
        array_walk_recursive($changes, static function (&$value, $key) {
            if (preg_match('/password|token|secret|recovery|credential|private_note|object_key/i', (string) $key)) {
                $value = '[reservado]';
            }
        });
        DB::table('audit_events')->insert([
            'user_id' => auth()->id(), 'event' => $event, 'object_type' => $type, 'object_id' => (string) $id,
            'result' => $result ?? (preg_match('/\.(failed|disabled|denied|damaged|revoked)$/', $event) ? 'denied' : 'ok'),
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
