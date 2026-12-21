<?php

namespace App\Risk\Queries;

use App\Models\User;
use App\Risk\Data\CommitteeRuleData;
use App\Risk\Data\SubstitutionData;
use App\Risk\Models\Topic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CommitteeQuery
{
    /** @return Builder<User> */
    public static function activeUsers(): Builder
    {
        return User::query()->where('active', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** @return array<string, mixed> */
    public function agenda(User $actor): array
    {
        $officer = $actor->hasRole('oficial');
        $member = $actor->hasRole('comite');

        return [
            'actor' => $actor->id,
            'officer' => $officer,
            'member' => $member,
            'meetings' => DB::table('committee_meetings')->orderByDesc('starts_at')->get(),
            'topics' => $this->topics($actor, $member),
            'minutes' => $this->minutes(),
            'origins' => $officer ? $this->origins() : [],
            'reports' => $this->reports($actor),
            'delegations' => $this->delegations($actor),
            'officers' => self::activeUsers()->role('oficial')->pluck('id'),
            'members' => self::activeUsers()->role('comite')->pluck('id'),
            'users' => self::activeUsers()->orderBy('name')->get(['id', 'name']),
            'resources' => SubstitutionData::RESOURCES,
            'types' => CommitteeRuleData::TYPES,
            'rules' => DB::table('committee_rules')->get()->keyBy('origin_type'),
            'currentTime' => now()->toDateTimeString(),
        ];
    }

    /** @return Collection<int, Topic> */
    private function topics(User $actor, bool $member): Collection
    {
        $topics = Topic::latest('id')->get();
        $resolved = $topics->whereNotNull('resolved_at')->modelKeys();
        $votes = self::votesFor($resolved);
        $actions = $this->actionsFor($actor, $resolved);
        // Para votaciones abiertas solo interesa si el propio integrante ya votó.
        $voted = $member
            ? DB::table('committee_votes')->where('user_id', $actor->id)->pluck('topic_id')->flip()
            : collect();

        foreach ($topics as $topic) {
            $topic->can_vote = $member
                && $topic->status === 'votacion'
                && $topic->deadline?->isFuture()
                && in_array($actor->id, $topic->electorate ?? [], true)
                && ! $voted->has($topic->id);

            if (! $topic->resolved_at) {
                continue;
            }

            $topic->votes = $votes->get($topic->id, collect());
            $topic->actions = $actions->get($topic->id, collect());

            if ($topic->snapshot) {
                $current = RiskQuery::snapshot($topic->snapshot['id']);
                $topic->current = RiskQuery::committeeSummary($current);
                $topic->snapshot = RiskQuery::committeeSummary($topic->snapshot);
            }
        }

        return $topics;
    }

    /**
     * @param  list<int>  $topicIds
     * @return Collection<int, Collection<int, \stdClass>>
     */
    public static function votesFor(array $topicIds): Collection
    {
        return DB::table('committee_votes')
            ->whereIn('topic_id', $topicIds)
            ->get()
            ->groupBy('topic_id');
    }

    /**
     * @param  list<int>  $topicIds
     * @return Collection<int, Collection<int, \stdClass>>
     */
    private function actionsFor(User $actor, array $topicIds): Collection
    {
        $actions = RiskQuery::actions()
            ->join('action_origins as o', 'actions.id', 'o.action_id')
            ->where('o.origin_type', 'topic')
            ->whereIn('o.origin_id', $topicIds)
            ->addSelect('o.origin_id')
            ->get()
            ->filter(fn ($action) => $actor->allows('view', 'actions', $action->id, $action->company_id))
            ->groupBy('origin_id');

        foreach ($actions as $group) {
            foreach ($group as $action) {
                unset($action->origin_id);
            }
        }

        return $actions;
    }

    /** @return Collection<int, \stdClass> */
    private function minutes(): Collection
    {
        $minutes = DB::table('committee_minutes')->orderByDesc('id')->get();
        $signatures = DB::table('minute_signatures')->get()->groupBy('minute_id');
        $amendments = DB::table('minute_amendments')->get()->groupBy('minute_id');

        foreach ($minutes as $minute) {
            $minute->attendees = json_decode($minute->attendees, true);
            $minute->signers = json_decode($minute->signers, true);
            $minute->agreements = $this->publicAgreements($minute->agreements);
            $minute->signatures = $signatures->get($minute->id, collect());
            $minute->amendments = $amendments->get($minute->id, collect());
        }

        return $minutes;
    }

    /** @return list<array<string, mixed>> */
    private function publicAgreements(string $json): array
    {
        // Redactar instantáneas antiguas sin cambiar el acta firmada.
        $agreements = json_decode($json, true);
        foreach ($agreements as $index => $agreement) {
            if (isset($agreement['snapshot'])) {
                $agreements[$index]['snapshot'] = RiskQuery::committeeSummary($agreement['snapshot']);
            }
        }

        return $agreements;
    }

    /** @return array<string, Collection<int, \stdClass>> */
    private function origins(): array
    {
        return [
            'risk' => DB::table('risks')->get(['name', 'id']),
            'finding' => DB::table('findings')->get(['name', 'id']),
            'control' => DB::table('controls')->get(['name', 'id']),
            'action' => RiskQuery::actions()->where('progress', '<', 100)->orderBy('due_on')->get(),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function reports(User $actor): Collection
    {
        return DB::table('substitutions')
            ->where('holder_id', $actor->id)
            ->whereNotNull('reported_at')
            ->pluck('report')
            ->map(fn ($json) => json_decode($json, true));
    }

    /** @return Collection<int, \stdClass> */
    private function delegations(User $actor): Collection
    {
        return DB::table('substitutions')
            ->where('holder_id', $actor->id)
            ->get(['id', 'delegate_id', 'starts_at', 'ends_at', 'permissions', 'approved_at', 'revoked_at'])
            ->each(function ($item) {
                $item->permissions = json_decode($item->permissions, true);
            });
    }
}
