<?php

namespace App\Diligence\Queries;

use App\Diligence\Models\Answer;
use App\Diligence\Models\DeliveryProfile;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\PackageArchive;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final readonly class QuestionnaireDeliveryQuery
{
    public function __construct(
        private User $actor,
        private Questionnaire $item,
        private QuestionnaireBackingQuery $backing,
        private PackageArchive $archive = new PackageArchive,
    ) {}

    /** @return Collection<int, covariant array<string, mixed>> */
    public function profiles(): Collection
    {
        return DeliveryProfile::forQuestionnaire($this->item)
            ->latest('id')
            ->get()
            ->map(fn (DeliveryProfile $profile) => [
                'name' => $profile->name,
                'id' => $profile->id,
                'fields' => json_decode($profile->fields, true),
                'exclude_codes' => json_decode($profile->exclude_codes, true),
                'exclude_versions' => json_decode($profile->exclude_versions, true),
                'redactions' => json_decode(Crypt::decryptString($profile->redactions), true),
            ]);
    }

    /**
     * @param  Collection<int, covariant array{id: int, stale: list<int>, ...}>  $answers
     * @return Collection<int, stdClass>
     */
    public function packages(bool $officer, Collection $answers): Collection
    {
        $packages = DB::table('diligence_packages as p')
            ->join('users as u', 'u.id', 'p.authorized_by')
            ->join('users as s', 's.id', 'p.sender_id')
            ->where('p.questionnaire_id', $this->item->id)
            ->when(! $officer, fn ($query) => $query->where('p.sender_id', $this->actor->id))
            ->orderByDesc('p.id')
            ->get([
                'p.id', 'p.questionnaire_id', 'p.profile_id', 'p.created_at', 'p.downloaded_at', 'p.sent_at',
                'p.confirmed_by', 'p.sender_id', 'p.recipient', 'p.versions', 'p.answer_ids',
                'u.name as authorized', 's.name as sender',
            ]);

        foreach ($packages as $package) {
            [$package->available, $package->repeatable] = $this->access($package);
            $package->versions = $this->backing->visibleVersions(json_decode($package->versions, true));
            $package->stale = $answers->whereIn('id', json_decode($package->answer_ids, true))
                ->pluck('stale')
                ->flatten()
                ->unique()
                ->values();
            unset($package->answer_ids, $package->confirmed_by);
        }

        return $packages;
    }

    /** @return array{bool, bool} */
    private function access(stdClass $package): array
    {
        try {
            return $this->archive->access($this->actor, $this->item, $package);
        } catch (HttpExceptionInterface $denied) {
            if ($denied->getStatusCode() !== 403) {
                throw $denied;
            }

            return [false, false];
        }
    }

    /**
     * @param  Collection<int, Answer>  $answers
     * @return Collection<int, stdClass>
     */
    public function alerts(Collection $answers): Collection
    {
        return DB::table('diligence_alerts as l')
            ->join('diligence_packages as p', 'p.id', 'l.package_id')
            ->whereIn('l.version_id', $answers->pluck('versions')->flatten())
            ->orderByDesc('l.id')
            ->get(['p.recipient', 'p.sent_at', 'p.questionnaire_id', 'l.version_id', 'l.package_id']);
    }
}
