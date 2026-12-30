<?php

namespace App\Risk\Actions;

use App\Models\User;
use App\Risk\Data\CommitteeProposalData;
use App\Risk\Data\CommitteeRuleData;
use App\Risk\Models\Topic;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class ManageAgenda
{
    public function rules(CommitteeRuleData $data): void
    {
        DB::transaction(function () use ($data) {
            DB::table('committee_rules')->upsert([$data->toArray()], ['origin_type'], ['quorum', 'majority']);
            Audit::record('comite.regla', 'committee_rules', $data->origin_type, $data->toArray());
        });
    }

    public function propose(CommitteeProposalData $data): void
    {
        $origin = DB::table($data->table())->find($data->origin_id);
        abort_unless(is_object($origin), 404);

        DB::transaction(fn () => Committee::propose($data->origin_type, $origin->id, $data->title, $origin->name));
    }

    /** @param array<string, mixed> $input */
    public function update(User $actor, int $id, string $operation, array $input): void
    {
        DB::transaction(function () use ($actor, $id, $operation, $input) {
            $topic = Topic::lockForUpdate()->findOrFail($id);
            match ($operation) {
                'votar' => $this->vote($actor, $topic, $input),
                'abrir' => $this->open($actor, $topic, $input),
                'postergar', 'editar' => $this->edit($actor, $topic, $operation, $input),
                default => abort(404),
            };
        });
    }

    /** @param array<string, mixed> $input */
    private function vote(User $actor, Topic $topic, array $input): void
    {
        $data = validator($input, ['vote' => 'required|in:si,no,abstencion'])->validate();
        Committee::vote($topic, $actor, $data['vote']);
    }

    /** @param array<string, mixed> $input */
    private function open(User $actor, Topic $topic, array $input): void
    {
        $canOpen = $actor->hasRole('oficial')
            || in_array($topic->origin_type, ['privilege', 'access_review'], true)
            || $topic->status === 'pendiente_criterio';
        abort_unless($canOpen, 403);

        $rule = DB::table('committee_rules')->where('origin_type', $topic->origin_type === 'access_review' ? 'privilege' : $topic->origin_type)->first();
        $thresholds = $rule ? (array) $rule : validator($input, CommitteeRuleData::thresholds())->validate();
        $details = validator($input, [
            'deadline' => 'required|date|after:now',
            'meeting_id' => 'nullable|integer|exists:committee_meetings,id',
        ])->validate();

        Committee::open($topic, $thresholds + $details);
    }

    /** @param array<string, mixed> $input */
    private function edit(User $actor, Topic $topic, string $operation, array $input): void
    {
        abort_unless($actor->hasRole('oficial'), 403);
        abort_unless(in_array($topic->status, ['agenda', 'postergado']), 409);
        abort_if($operation === 'editar' && in_array($topic->origin_type, ['privilege', 'access_review'], true), 403);

        if ($operation === 'postergar') {
            $topic->update(['status' => 'postergado', 'meeting_id' => null]);
        } else {
            $fields = validator($input, [
                'title' => 'required|string|max:255',
                'meeting_id' => 'sometimes|nullable|integer',
            ])->validate();
            if (isset($fields['meeting_id'])) {
                Committee::editableMeeting($fields['meeting_id']);
            }
            $topic->update($fields + ['status' => 'agenda']);
        }

        Audit::record("comite.$operation", 'committee_topics', $topic->id, $topic->getChanges());
    }

    public function schedule(string $name, string $startsAt): void
    {
        DB::transaction(function () use ($name, $startsAt) {
            $meeting = ['name' => $name, 'starts_at' => $startsAt];
            $id = DB::table('committee_meetings')->insertGetId($meeting + ['created_at' => now()]);
            Topic::whereNull('meeting_id')
                ->whereIn('status', ['agenda', 'postergado'])
                ->update(['meeting_id' => $id, 'status' => 'agenda']);

            Audit::record('comite.sesion', 'committee_meetings', $id, $meeting);
        });
    }
}
