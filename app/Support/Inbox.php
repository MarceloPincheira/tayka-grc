<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

final class Inbox
{
    /** El filtro se aplica antes del límite, el contador o la paginación. */
    public static function visible(User $user, bool $unread = false, ?int $id = null): Builder
    {
        $query = DB::table('inbox_messages')->where('user_id', $user->id)
            ->when($unread, fn ($q) => $q->whereNull('read_at'))
            ->when($id !== null, fn ($q) => $q->where('id', $id));
        $keys = (clone $query)->pluck('key', 'id');
        $allowed = NoticeVisibility::filter($user, $keys);

        return $query->whereIntegerInRaw('id', $allowed->keys());
    }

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
