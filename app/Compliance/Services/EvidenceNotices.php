<?php

namespace App\Compliance\Services;

use App\Identity\Models\Position;
use App\Support\Services\Inbox;
use Illuminate\Support\Facades\DB;

final class EvidenceNotices
{
    public static function batchKey(object $batch): string
    {
        $key = "evidence.batch.$batch->schedule_id.$batch->period_from";

        return $batch->owner_position_id === null ? $key : "$key.$batch->company_id.$batch->owner_position_id";
    }

    public static function notify(object $task, string $key, string $message, ?string $url = null): void
    {
        $recipients = $task->owner_position_id === null
            ? Participants::eligible()->whereKey($task->owner_id)->pluck('id')->all()
            : Position::holders($task->company_id, $task->owner_position_id);
        if (! $recipients) {
            self::vacant($task->id);
        }
        foreach ($recipients as $recipient) {
            Inbox::send($recipient, $key, $message, $url ?? "/evidencias?request_id=$task->id");
        }
    }

    /** La clave por empresa, período y cargo entrega los pendientes al relevo sin repetirlos a los demás titulares. */
    public static function pending(?int $scheduleId = null, ?string $period = null): void
    {
        $batches = DB::table('evidence_requests')->whereNotNull('owner_position_id')
            ->whereIn('status', ['open', 'observed'])
            ->when($scheduleId !== null, fn ($query) => $query->where('schedule_id', $scheduleId)->where('period_from', $period))
            ->select('schedule_id', 'period_from', 'company_id', 'owner_position_id', 'title')
            ->selectRaw('min(id) as id, count(*) as total, min(due_on) as due_on')
            ->groupBy('schedule_id', 'period_from', 'company_id', 'owner_position_id', 'title')->get();
        $holders = [];
        foreach ($batches as $batch) {
            $recipients = $holders[$batch->company_id][$batch->owner_position_id] ??= Position::holders($batch->company_id, $batch->owner_position_id);
            if (! $recipients) {
                self::vacant($batch->id);
            }
            foreach ($recipients as $recipient) {
                Inbox::send($recipient, self::batchKey($batch),
                    "$batch->title · Evidencias pendientes ($batch->total) · Primer vencimiento $batch->due_on", '/evidencias');
            }
        }
    }

    private static function vacant(int $id): void
    {
        foreach (Participants::eligible()->role('oficial')->pluck('id') as $officer) {
            Inbox::send($officer, "evidence.vacant.$id", "La solicitud #$id no tiene un titular habilitado. Revisa el cargo en la empresa.", "/evidencias?request_id=$id");
        }
    }
}
