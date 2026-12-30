<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\EvidencePolicy;
use App\Models\User;
use App\Workspace\Data\DiscussionData;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CommunicationQuery
{
    /** @return array{company: ?int, officer: bool, ...} */
    public function page(User $actor, ?int $company): array
    {
        $companies = Scope::companies($actor, 'communication');
        $company ??= $companies->first()?->id;
        $officer = $actor->hasRole('oficial');
        abort_unless($company ? $companies->contains('id', $company) : $officer, 403);

        $topics = $company ? $this->topics($actor, $company) : [];
        $entries = $this->entries($company, $officer, $topics);
        $settings = DB::table('channels')->where('company_id', $company)->first();

        return [
            'companies' => $companies,
            'company' => $company,
            'officer' => $officer,
            'settings' => $settings ?? ['chat' => false, 'slack' => false],
            'topics' => $topics,
            'chat' => $entries->where('kind', '!=', 'private')->values(),
            'notes' => $entries->where('kind', 'private')->values(),
            'writable' => $company && $actor->allows('manage', 'communication', null, $company, 'communication.post'),
        ];
    }

    /**
     * @param  array<string, string>  $topics
     * @return Collection<int, \stdClass>
     */
    private function entries(?int $company, bool $officer, array $topics): Collection
    {
        return DB::table('discussion_entries as e')
            ->join('users as u', 'u.id', 'e.user_id')
            ->where('e.company_id', $company)
            ->when(! $officer, fn ($query) => $query->where('e.kind', '!=', 'private'))
            ->orderByDesc('e.id')
            ->get(['e.*', 'u.name as author'])
            ->filter(fn ($item) => isset($topics[$item->resource.':'.$item->object_id]));
    }

    /** @return array<string, string> */
    private function topics(User $actor, int $company): array
    {
        $topics = [];
        foreach (DiscussionData::RESOURCES as $resource) {
            foreach (self::records($resource, $company)->get() as $row) {
                if (self::visible($actor, $resource, $company, $row)) {
                    $topics[$resource.':'.$row->id] = $row->name ?? $row->title;
                }
            }
        }

        return $topics;
    }

    public static function hasTopic(User $actor, int $company, string $resource, int $id): bool
    {
        if (! in_array($resource, DiscussionData::RESOURCES, true)) {
            return false;
        }
        $record = self::records($resource, $company)->find($id);

        return $record !== null && self::visible($actor, $resource, $company, $record);
    }

    private static function records(string $resource, int $company): Builder
    {
        if ($resource !== 'controls') {
            return DB::table($resource)->where('company_id', $company);
        }

        $controls = DB::table('control_decisions as d')
            ->join('control_scopes as s', 's.id', 'd.scope_id')
            ->where('s.company_id', $company)
            ->select('control_id');

        return DB::table('controls')->whereIn('id', $controls);
    }

    private static function visible(User $actor, string $resource, int $company, object $row): bool
    {
        return match ($resource) {
            'controls' => $actor->allows('view', 'control', $row->id, $company),
            'findings' => $actor->allows('view', 'audits', $row->audit_id, $company),
            'evidence_requests' => EvidencePolicy::owns($actor, $row)
                || $actor->allows('view', 'evidence', $row->id, $company),
            default => $actor->allows('view', $resource, $row->id, $company),
        };
    }
}
