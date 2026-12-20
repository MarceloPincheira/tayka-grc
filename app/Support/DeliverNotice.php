<?php

namespace App\Support;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class DeliverNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [10, 60, 180];

    public function __construct(public int $noticeId) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $item = DB::table('notice_outbox')->where('id', $this->noticeId)->whereNull('delivered_at')->lockForUpdate()->first();
            if (! $item) {
                return;
            }
            DB::table('inbox_messages')->insertOrIgnore([
                'user_id' => $item->user_id, 'key' => $item->key, 'message' => $item->message,
                'url' => $item->url, 'created_at' => $item->created_at,
            ]);
            DB::table('notice_outbox')->where('id', $item->id)->update(['delivered_at' => now()]);
        });
    }
}
