<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\Participants;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class DocumentLibraryQuery
{
    private const TRANSCRIPTION = 'exists(
        select 1 from document_transcriptions t where t.version_id = v.id and t.source_sha256 = v.sha256
    ) as transcribed';

    /**
     * @return array{
     *     readings: list<array<string, string|int|bool|null>>,
     *     versions: Collection<int, covariant array<string, string|int|bool|null>>,
     *     pending: array<int, list<array{id: int, name: string, due_on: string}>>,
     *     history: Collection<array-key, Collection<int, stdClass>>,
     *     readers: Collection<array-key, Collection<int, stdClass>>,
     *     areas: Collection<int, stdClass>|array{},
     *     people: Collection<int, stdClass>|array{}
     * }
     */
    public function forUser(User $actor): array
    {
        $active = DocumentPolicy::current()->selectRaw(self::TRANSCRIPTION)->orderByDesc('v.id')->get();
        $rights = new DocumentCapabilities($actor);
        $readings = $this->readings($actor, $active, $rights);
        $versions = $this->versions($actor, $active, $rights, $readings);
        $managed = $versions->where('can_readers', true);
        $managedIds = $managed->pluck('id');
        $history = $this->history($managedIds);

        $required = $active->whereIn('id', $managedIds)
            ->whereIn('kind', DocumentPolicy::READING_KINDS)
            ->where('confirmation', true);

        return [
            'readings' => $readings,
            'versions' => $versions,
            'pending' => $this->pending($required, $history),
            'history' => $history,
            'readers' => DB::table('document_readers')
                ->whereIn('document_id', $managed->pluck('document_id'))
                ->whereNull('revoked_at')
                ->get(['user_id', 'document_id', 'granted_at'])
                ->groupBy('document_id'),
            'areas' => $actor->allows('manage', 'document') ? DB::table('areas')->get(['id', 'name']) : [],
            'people' => $versions->contains('can_external', true) ? $this->externalReaders() : [],
        ];
    }

    /**
     * @param  Collection<int, stdClass>  $active
     * @return list<array<string, int|string|bool|null>>
     */
    private function readings(User $actor, Collection $active, DocumentCapabilities $rights): array
    {
        if ($active->isEmpty()) {
            return [];
        }

        $records = DB::table('document_readings')->where('user_id', $actor->id)->pluck('read_on', 'version_id');
        $access = new DocumentReadingBatch(collect([$actor]), $active);
        $readings = [];
        foreach ($active as $version) {
            $grant = $access->granted($actor, $version);
            if (! $grant) {
                continue;
            }

            $file = $rights->forVersion($version, $access->direct($actor, $version));
            $readings[] = [
                'can_file' => $file['can_file'],
                'can_download' => $file['can_download'],
                'can_export' => $file['can_export'],
                'id' => $version->id,
                'document_id' => $version->document_id,
                'number' => $version->number,
                'title' => $version->title,
                'sgsi_group_name' => $version->sgsi_group_name,
                'kind' => $version->kind,
                'mime' => $version->mime,
                'transcribed' => $version->transcribed,
                'previewable' => DocumentPolicy::previewable($version),
                'organization_wide' => $version->organization_wide,
                'valid_from' => $version->valid_from,
                'valid_until' => $version->valid_until,
                'due_on' => DocumentPolicy::deadline($actor, $version, $grant, $access),
                'read_on' => $records->get($version->id),
            ];
        }

        return $readings;
    }

    /**
     * @param  Collection<int, stdClass>  $active
     * @param  list<array<string, int|string|bool|null>>  $readings
     * @return Collection<int, covariant array<string, int|string|bool|null>>
     */
    private function versions(User $actor, Collection $active, DocumentCapabilities $rights, array $readings): Collection
    {
        $versions = DocumentPolicy::versions()
            ->leftJoin('users as authors', 'authors.id', 'v.author_id')
            ->leftJoin('users as reviewers', 'reviewers.id', 'v.reviewer_id')
            ->addSelect('authors.name as author_name', 'reviewers.name as reviewer_name')
            ->selectRaw(self::TRANSCRIPTION)
            ->whereNull('doc.request_id')
            ->whereNotNull('v.confirmed_at')
            ->selectRaw('max(v.number) over (partition by v.document_id) as latest_number')
            ->orderByDesc('v.id')
            ->get();

        $readable = collect($readings)->keyBy('id');
        $eligible = DocumentPolicy::approvalsFor($actor)->pluck('v.id')->flip();
        $visible = [];
        foreach ($versions as $version) {
            $permissions = $rights->forVersion($version);
            if (! DocumentCapabilities::visible($version, $permissions)) {
                continue;
            }
            foreach (['can_file', 'can_download', 'can_export'] as $file) {
                $permissions[$file] = $permissions[$file] || ($readable->get($version->id)[$file] ?? false);
            }
            $permissions['can_approve'] = $permissions['can_approve'] && $eligible->has($version->id);

            $visible[] = DocumentPolicy::summary($version) + $permissions + [
                'author_name' => DocumentVersionRows::participantName($version->author_name),
                'approver_name' => DocumentPolicy::wasApproved($version->status)
                    ? DocumentVersionRows::participantName($version->reviewer_name)
                    : null,
                'transcribed' => $version->transcribed,
                'superseded' => DocumentPolicy::superseded($version, $version->latest_number),
                'previewable' => DocumentPolicy::previewable($version),
                'source_note' => $version->source_note,
                'organization_wide' => $version->organization_wide,
                'current' => $active->contains('id', $version->id),
            ];
        }

        return collect($visible);
    }

    /**
     * @param  Collection<int, int>  $managedIds
     * @return Collection<array-key, Collection<int, stdClass>>
     */
    private function history(Collection $managedIds): Collection
    {
        return DB::table('document_readings as r')
            ->leftJoin('people as p', 'r.person_id', 'p.id')
            ->leftJoin('users as u', 'r.user_id', 'u.id')
            ->whereIn('r.version_id', $managedIds)
            ->get([
                'r.id', 'r.version_id', 'r.person_id', 'r.user_id', 'r.author_id', 'r.read_on',
                'r.created_at', 'r.proof', 'p.name as person', 'u.name as reader',
            ])
            ->groupBy('version_id');
    }

    /**
     * @param  Collection<int, stdClass>  $required
     * @param  Collection<array-key, Collection<int, stdClass>>  $history
     * @return array<int, list<array{id: int, name: string, due_on: string}>>
     */
    private function pending(Collection $required, Collection $history): array
    {
        if ($required->isEmpty()) {
            return [];
        }

        $pending = [];
        $confirmed = $history->map(fn ($rows) => $rows->pluck('user_id')->filter()->flip());
        Participants::eligible()->with('roles')->chunkById(250, function ($users) use ($required, $confirmed, &$pending) {
            $batch = new DocumentReadingBatch($users, $required);
            foreach ($users as $reader) {
                foreach ($required as $version) {
                    if ($confirmed->get($version->id)?->has($reader->id)) {
                        continue;
                    }

                    $grant = $batch->granted($reader, $version);
                    $deadline = $grant ? DocumentPolicy::deadline($reader, $version, $grant, $batch) : null;
                    if ($deadline) {
                        $pending[$version->id][] = [
                            'id' => $reader->id,
                            'name' => $reader->name,
                            'due_on' => $deadline,
                        ];
                    }
                }
            }
        });

        return $pending;
    }

    /** @return Collection<int, stdClass> */
    private function externalReaders(): Collection
    {
        return DB::table('people as p')
            ->leftJoin('users as u', 'u.person_id', 'p.id')
            ->whereNull('u.id')
            ->whereNull('p.terminated_at')
            ->orderBy('p.name')
            ->get(['p.id', 'p.name']);
    }
}
