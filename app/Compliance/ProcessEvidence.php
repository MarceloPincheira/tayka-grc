<?php

namespace App\Compliance;

use App\Models\User;
use App\Support\Audit;
use App\Support\Inbox;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProcessEvidence
{
    public static function generate(int $id, bool $initial = false): void
    {
        DB::transaction(function () use ($id, $initial) {
            $schedule = DB::table('evidence_schedules')->lockForUpdate()->where('id', $id)->firstOrFail();
            if (! $schedule->next_start || (! $initial && $schedule->next_start > today()->toDateString())) {
                return;
            }
            $period = CarbonImmutable::parse($schedule->next_start);
            $offset = (int) CarbonImmutable::parse($schedule->period_from)->diffInDays($period);
            $until = CarbonImmutable::parse($schedule->period_until)->addDays($offset)->toDateString();
            $due = CarbonImmutable::parse($schedule->due_on)->addDays($offset)->toDateString();
            $decisions = Coverage::decisions()->whereIn('d.id', json_decode($schedule->decision_ids, true))->get();
            $created = 0;
            foreach ($decisions as $cell) {
                if (! $cell->applicable || $schedule->next_start < $cell->period_from || $until > $cell->period_until) {
                    if ($initial) {
                        throw ValidationException::withMessages(['period_from' => 'El período debe estar comprendido en cada alcance aplicable.']);
                    }

                    continue;
                }
                $request = DB::table('evidence_requests')->insertGetId([
                    'owner_id' => $schedule->owner_id, 'decision_id' => $cell->id, 'company_id' => $cell->company_id, 'schedule_id' => $id,
                    'period_from' => $schedule->next_start, 'period_until' => $until, 'title' => $schedule->title,
                    'original_due_on' => $due, 'due_on' => $due,
                ]);
                $created++;
                Audit::record('evidence.request', 'evidence_request', $request, ['schedule_id' => $id, 'decision_id' => $cell->id]);
            }
            $next = $created && $schedule->interval_days ? $period->addDays($schedule->interval_days)->toDateString() : null;
            DB::table('evidence_schedules')->where('id', $id)->update(['next_start' => $next]);
            if ($created && User::find($schedule->owner_id)?->enabled()) {
                Inbox::send($schedule->owner_id, "evidence.batch.$id.$schedule->next_start", "$schedule->title · $created evidencias para el $due", '/evidencias');
            }
        });
    }

    public static function run(): void
    {
        $today = today()->toDateString();
        foreach (DB::table('evidence_schedules')->where('next_start', '<=', $today)->pluck('id') as $id) {
            self::generate($id);
        }
        $officers = User::role('oficial')->where('active', true)->get()->filter(fn (User $user) => $user->enabled());
        $overdue = DB::table('evidence_requests')->whereIn('status', ['open', 'observed'])->where('due_on', '<', $today)->get();
        $expired = DocumentPolicy::versions()->whereNotNull('doc.request_id')
            ->where('v.status', 'approved')->where('v.valid_until', '<', $today)->get();
        foreach ($officers as $user) {
            foreach ($overdue as $task) {
                Inbox::send($user->id, "evidence.late.$task->id.$task->due_on", "Solicitud #$task->id atrasada desde el $task->due_on", "/evidencias?request_id=$task->id");
            }
            foreach ($expired as $file) {
                Inbox::send($user->id, "evidence.expired.$file->id", "Venció el respaldo $file->title · versión $file->number", '/evidencias');
            }
        }
    }
}
