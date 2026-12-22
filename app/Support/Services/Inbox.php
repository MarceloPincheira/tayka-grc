<?php

namespace App\Support\Services;

use App\Models\User;
use App\Support\DeliverNotice;
use App\Support\Queries\NoticeDestinations;
use App\Support\Queries\NoticeVisibility;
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

    /** El destino se obtiene del aviso autorizado, incluso si ya estaba leído. */
    public static function read(User $user, int $id): string
    {
        return DB::transaction(function () use ($user, $id) {
            $query = self::visible($user, id: $id);
            $message = (clone $query)->lockForUpdate()->first(['key', 'url', 'read_at']);
            abort_if($message === null, 404);
            if ($message->read_at === null) {
                $query->update(['read_at' => now()]);
                Audit::record('notice.read', 'notice', $id);
            }

            NoticeDestinations::resolve($user, collect([$message]));

            return $message->url ?? '/bandeja';
        });
    }

    public static function internal(string $url): bool
    {
        return str_starts_with($url, '/') && ! str_starts_with($url, '//')
            && ! str_contains($url, '\\') && ! preg_match('/[\x00-\x1F\x7F]/', $url);
    }

    public static function send(int $userId, string $key, string $message, ?string $url = null): void
    {
        if ($url !== null && ! self::internal($url)) {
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
