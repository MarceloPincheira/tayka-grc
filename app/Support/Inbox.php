<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

final class Inbox
{
    public static function send(int $userId, string $key, string $message, ?string $url = null): void
    {
        if ($url !== null && (! str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url))) {
            throw new \InvalidArgumentException('El aviso requiere una ruta interna.');
        }
        $new = DB::table('notice_outbox')->insertOrIgnore(['user_id' => $userId, 'key' => $key, 'message' => $message, 'url' => $url, 'created_at' => now()]);
        if (! $new) {
            return;
        }
        $id = DB::table('notice_outbox')->where(['user_id' => $userId, 'key' => $key])->value('id');
        DB::afterCommit(static function () use ($id) {
            try {
                dispatch(new DeliverNotice($id));
            } catch (Throwable $error) {
                // El registro se conserva. El programador vuelve a encolarlo tras la recuperación.
                report($error);
            }
        });
    }

    public static function retry(): void
    {
        DB::table('notice_outbox')->whereNull('delivered_at')->where('created_at', '<=', now()->subMinutes(5))
            ->orderBy('id')->chunkById(100, static function ($batch) {
                foreach ($batch as $notice) {
                    dispatch(new DeliverNotice($notice->id));
                }
            });
    }
}
