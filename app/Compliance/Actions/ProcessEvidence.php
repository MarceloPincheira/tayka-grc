<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\ScheduleData;
use App\Compliance\Data\ScheduleReviewData;
use App\Compliance\Models\EvidenceSchedule;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\Coverage;
use App\Compliance\Services\EvidenceNotices;
use App\Compliance\Services\Participants;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProcessEvidence
{
    public static function schedule(User $actor, ScheduleData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            Position::require($data->owner_position_id);
            $schedule = EvidenceSchedule::create([
                ...$data->toArray(), 'decision_ids' => array_map('intval', $data->decision_ids),
                'next_start' => $data->period_from, 'requested_by' => $actor->id,
            ]);
            self::generate($schedule->id, true);
        });
    }

    public static function review(User $actor, int $id, ScheduleReviewData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $schedule = EvidenceSchedule::lockForUpdate()->findOrFail($id);
            $officer = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless($officer->enabled() && $officer->hasRole('oficial'), 403);
            if (! $schedule->next_start || ($schedule->paused_reason !== null) !== ($data->action === 'resume')) {
                throw ValidationException::withMessages(['action' => 'La programación cambió. Actualiza la vista.']);
            }
            $previous = $schedule->only('requested_by', 'owner_position_id', 'paused_reason');
            if ($data->action === 'resume') {
                Position::require($data->owner_position_id);
                $schedule->owner_id = null;
                $schedule->fill(['owner_position_id' => $data->owner_position_id, 'requested_by' => $officer->id, 'paused_reason' => null]);
                self::authorizedDecisions($schedule, true);
            } else {
                $schedule->paused_reason = 'manual';
            }
            $schedule->save();
            Audit::record('evidence.schedule.'.$data->action, 'evidence_schedule', $id, [
                'before' => $previous, 'after' => $schedule->only('requested_by', 'owner_position_id', 'paused_reason'),
            ]);
        });
    }

    /**
     * Se autoriza el grupo completo antes de crear la primera solicitud del intervalo.
     *
     * @return Collection<int, \stdClass>
     */
    private static function authorizedDecisions(EvidenceSchedule $schedule, bool $interactive): Collection
    {
        $decisions = Coverage::decisions()->whereIn('d.id', $schedule->decision_ids)->get();
        $companies = $decisions->pluck('company_id')->unique();
        Participants::lockPositionHolders($schedule->owner_position_id, $companies->all(), $schedule->requested_by);
        $actor = Participants::eligible()->find($schedule->requested_by);
        $authorized = $actor && $decisions->isNotEmpty() && $decisions->count() === count($schedule->decision_ids)
            && $decisions->every(fn ($cell) => EvidencePolicy::request($actor, $cell) && (! $schedule->interval_days || $actor->allows('create', 'evidence', null, $cell->company_id, 'evidence.schedule')));
        if ($authorized && $schedule->owner_position_id !== null && $companies
            ->every(fn ($company) => Position::holders($company, $schedule->owner_position_id) !== [])) {
            return $decisions;
        }
        if ($interactive) {
            abort_unless($authorized, 403);
            throw ValidationException::withMessages(['owner_position_id' => 'El cargo debe tener al menos un titular con cuenta habilitada en cada empresa seleccionada.']);
        }
        $schedule->update(['paused_reason' => $authorized ? 'owner' : 'permission']);
        Audit::record('evidence.schedule.denied', 'evidence_schedule', $schedule->id,
            $schedule->only('requested_by', 'owner_position_id', 'paused_reason', 'next_start'));
        foreach (Participants::eligible()->role('oficial')->get() as $officer) {
            Inbox::send($officer->id, "evidence.paused.$schedule->id.$schedule->next_start.$schedule->paused_reason",
                "Revisa la programación de evidencias #$schedule->id. Se pausó antes del período del $schedule->next_start.",
                '/evidencias?view=programaciones');
        }

        return collect();
    }

    public static function generate(int $id, bool $initial = false): void
    {
        DB::transaction(function () use ($id, $initial) {
            $schedule = EvidenceSchedule::lockForUpdate()->findOrFail($id);
            if ($schedule->paused_reason || ! $schedule->next_start || (! $initial && $schedule->next_start > today()->toDateString())) {
                return;
            }
            $decisions = self::authorizedDecisions($schedule, $initial);
            if ($decisions->isEmpty()) {
                return;
            }
            $period = CarbonImmutable::parse($schedule->next_start);
            $offset = (int) CarbonImmutable::parse($schedule->period_from)->diffInDays($period);
            $until = CarbonImmutable::parse($schedule->period_until)->addDays($offset)->toDateString();
            $due = CarbonImmutable::parse($schedule->due_on)->addDays($offset)->toDateString();
            $created = 0;
            foreach ($decisions as $cell) {
                if (! $cell->applicable || $schedule->next_start < $cell->period_from || $until > $cell->period_until) {
                    if ($initial) {
                        throw ValidationException::withMessages(['period_from' => 'El período debe estar comprendido en cada alcance aplicable.']);
                    }

                    continue;
                }
                $request = DB::table('evidence_requests')->insertGetId([
                    'owner_position_id' => $schedule->owner_position_id, 'decision_id' => $cell->id, 'company_id' => $cell->company_id, 'schedule_id' => $id,
                    'period_from' => $schedule->next_start, 'period_until' => $until, 'title' => $schedule->title,
                    'original_due_on' => $due, 'due_on' => $due,
                ]);
                $created++;
                Audit::record('evidence.request', 'evidence_request', $request, [
                    'schedule_id' => $id, 'decision_id' => $cell->id, 'requested_by' => $schedule->requested_by, 'owner_position_id' => $schedule->owner_position_id,
                ]);
            }
            $nextUntil = CarbonImmutable::parse($until)->addDays($schedule->interval_days)->toDateString();
            $next = $created && $schedule->interval_days && $nextUntil <= $decisions->max('period_until')
                ? $period->addDays($schedule->interval_days)->toDateString() : null;
            if ($created) {
                EvidenceNotices::pending($id, $schedule->next_start);
            }
            $schedule->update(['next_start' => $next]);
        });
    }

    public static function run(): void
    {
        $today = today()->toDateString();
        EvidenceNotices::pending();
        foreach (EvidenceSchedule::whereNull('paused_reason')->where('next_start', '<=', $today)->pluck('id') as $id) {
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
                Inbox::send($user->id, "evidence.expired.$file->id", "Venció el respaldo $file->title · versión $file->number", "/evidencias?request_id=$file->request_id");
            }
        }
    }
}
