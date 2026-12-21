<?php

namespace App\Support;

use App\Models\User;
use App\Support\Queries\NoticeVisibility;
use App\Support\Services\Audit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class DeliverNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [10, 60, 180];

    public function __construct(public int $noticeId) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $item = DB::table('notice_outbox')->where('id', $this->noticeId)->whereNull('delivered_at')->lockForUpdate()->first();
            if (! $item) {
                return;
            }
            $recipient = User::findOrFail($item->user_id);
            if (NoticeVisibility::filter($recipient, collect([$item->key]))->isNotEmpty()) {
                DB::table('inbox_messages')->insertOrIgnore([
                    'user_id' => $item->user_id, 'key' => $item->key, 'message' => $item->message,
                    'url' => $item->url, 'created_at' => $item->created_at,
                ]);
            } else {
                // El aviso caducado se consume una vez, sin reintentar tras una futura concesión.
                Audit::record('notice.delivery.denied', 'notice_outbox', $item->id);
            }
            DB::table('notice_outbox')->where('id', $item->id)->update(['delivered_at' => now()]);
        });
    }
}
