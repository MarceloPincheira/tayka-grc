<?php

namespace App\Risk\Actions;

use App\Models\User;
use App\Risk\Data\MeetingMinutesData;
use App\Risk\Models\Topic;
use App\Risk\Queries\CommitteeQuery;
use App\Risk\Queries\RiskQuery;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class ManageMinutes
{
    public function draft(int $meetingId, MeetingMinutesData $data): void
    {
        DB::transaction(function () use ($meetingId, $data) {
            $meeting = DB::table('committee_meetings')->lockForUpdate()->find($meetingId);
            abort_unless(is_object($meeting), 404);
            $prior = $this->latestVersion($meetingId);
            abort_if($prior?->official_at || $meeting->starts_at > now()->toDateTimeString(), 409);
            abort_if(Topic::where('meeting_id', $meetingId)->whereNull('resolved_at')->exists(), 409);

            Topic::where('urgent', true)
                ->whereNull('meeting_id')
                ->where('resolved_at', '<=', $meeting->starts_at)
                ->update(['meeting_id' => $meetingId]);

            $version = ($prior->version ?? 0) + 1;
            $key = ['meeting_id' => $meetingId, 'version' => $version];
            $id = DB::table('committee_minutes')->insertGetId($key + [
                'attendees' => json_encode(array_map('intval', $data->attendees)),
                'signers' => json_encode(array_map('intval', $data->signers)),
                'agreements' => $this->agreements($meetingId),
                'deliberations' => $data->deliberations,
                'created_at' => now(),
            ]);

            Audit::record('comite.acta', 'committee_minutes', $id, $key);
        });
    }

    private function agreements(int $meetingId): string
    {
        $topics = Topic::where('meeting_id', $meetingId)->get();
        $votes = CommitteeQuery::votesFor($topics->modelKeys());

        foreach ($topics as $topic) {
            $topic->votes = $votes->get($topic->id, collect());
            if ($topic->snapshot) {
                $topic->snapshot = RiskQuery::committeeSummary($topic->snapshot);
            }
        }

        return $topics->toJson(JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function latestVersion(int $meetingId): ?object
    {
        return DB::table('committee_minutes')
            ->where('meeting_id', $meetingId)
            ->orderByDesc('version')
            ->first();
    }

    public function process(User $actor, int $id, string $operation, mixed $correction): void
    {
        DB::transaction(function () use ($id, $actor, $operation, $correction) {
            $meeting = DB::table('committee_minutes')->where('id', $id)->value('meeting_id');
            abort_unless($meeting, 404);
            DB::table('committee_meetings')->lockForUpdate()->find($meeting);
            $minute = $this->latestVersion($meeting);

            abort_unless($minute?->id === $id, 409);
            abort_unless((bool) $minute->official_at === ($operation === 'enmiendas'), 409);

            $signers = json_decode($minute->signers, true);
            if (in_array($operation, ['oficializar', 'enmiendas'], true)) {
                abort_unless($actor->hasRole('oficial'), 403);
                if ($operation === 'oficializar') {
                    $this->publish($id, $signers);
                } else {
                    $this->amend($id, $actor, $correction);
                }
            } else {
                abort_unless($actor->hasRole('comite') && in_array($actor->id, $signers, true), 403);
                $this->signature($id, $actor, $operation);
            }

            Audit::record("comite.$operation", 'committee_minutes', $id);
        });
    }

    /** @param list<int> $signers */
    private function publish(int $id, array $signers): void
    {
        $signed = DB::table('minute_signatures')
            ->where('minute_id', $id)
            ->whereNotNull('signed_at')
            ->pluck('user_id')
            ->all();
        abort_if(array_diff($signers, $signed) !== [], 409);
        DB::table('committee_minutes')->where('id', $id)->update(['official_at' => now()]);
    }

    private function amend(int $id, User $actor, mixed $correction): void
    {
        $fields = validator(['correction' => $correction], ['correction' => 'required|string|max:5000'])->validate();
        DB::table('minute_amendments')->insert($fields + [
            'minute_id' => $id,
            'user_id' => $actor->id,
            'created_at' => now(),
        ]);
    }

    private function signature(int $id, User $actor, string $operation): void
    {
        $key = ['minute_id' => $id, 'user_id' => $actor->id];
        $signature = DB::table('minute_signatures')->where($key);
        if ($operation === 'revisar') {
            abort_if($signature->exists(), 409);
            DB::table('minute_signatures')->insert($key + ['reviewed_at' => now()]);

            return;
        }
        $updated = $signature->whereNull('signed_at')->update(['signed_at' => now()]);
        abort_unless($updated === 1, 409);
    }
}
