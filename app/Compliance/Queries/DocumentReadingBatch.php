<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Datos de lectura para una sola consulta de la biblioteca. Las operaciones individuales revalidan en la política.
 *
 * @phpstan-type GroupedRows Collection<int, Collection<int, \stdClass>>
 */
final readonly class DocumentReadingBatch
{
    /** @var Collection<string, \stdClass> */
    private Collection $direct;

    /** @var GroupedRows */
    private Collection $permissions;

    /** @var Collection<int, string> */
    private Collection $officers;

    /** @var Collection<int, string|null> */
    private Collection $affiliations;

    /** @var GroupedRows */
    private Collection $employments;

    /** @var GroupedRows */
    private Collection $assignments;

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, \stdClass>  $versions
     */
    public function __construct(Collection $users, Collection $versions)
    {
        $ids = $users->pluck('id')->all();
        $people = $users->pluck('person_id')->filter()->all();
        $this->direct = DB::table('document_readers')->whereIn('user_id', $ids)
            ->whereIn('document_id', $versions->pluck('document_id'))->whereNull('revoked_at')->where('granted_at', '<=', now())
            ->get(['user_id', 'document_id', 'granted_at'])->keyBy(fn ($row) => "$row->user_id/$row->document_id");
        $this->permissions = AccessPolicy::grantsForUsers($ids, 'view', 'document')
            ->selectRaw('user_id, resource_id, company_id, greatest(starts_at, granted_at) as since')
            ->get()->groupBy('user_id');
        $this->officers = DocumentPolicy::officerAppointments()->whereIn('user_id', $ids)
            ->selectRaw('user_id, min(greatest(starts_at, granted_at)) as since')->groupBy('user_id')->pluck('since', 'user_id');
        $this->affiliations = collect();
        if ($people && $versions->contains('organization_wide', true)) {
            $eligible = Position::eligibleUsers()->whereIn('id', $ids)->pluck('person_id', 'id');
            $employment = DocumentPolicy::currentEmployments()->whereIn('e.person_id', $people)
                ->selectRaw('e.person_id, min(e.starts_at) as since')->groupBy('e.person_id')->pluck('since', 'person_id');
            $assignment = Position::current()->whereIn('a.person_id', $people)
                ->selectRaw('a.person_id, min(a.starts_at) as since')->groupBy('a.person_id')->pluck('since', 'person_id');
            foreach ($eligible as $id => $person) {
                $this->affiliations->put($id, collect([$employment->get($person), $assignment->get($person)])->filter()->min());
            }
        }

        $this->employments = $people && $versions->contains(fn ($v) => $v->target_company_id && ! $v->area_id && ! $v->position_id)
            ? DocumentPolicy::targetMemberships(false)->whereIn('person_id', $people)
                ->get(['person_id', 'company_id', 'starts_at'])->groupBy('person_id') : collect();
        $this->assignments = $people && $versions->contains(fn ($v) => $v->area_id || $v->position_id)
            ? DocumentPolicy::targetMemberships(true)->whereIn('person_id', $people)
                ->get(['person_id', 'company_id', 'area_id', 'position_id', 'starts_at'])->groupBy('person_id') : collect();
    }

    public function direct(User $user, object $version): bool
    {
        return $this->direct->has("$user->id/$version->document_id")
            || ($version->organization_wide && in_array($version->kind, DocumentPolicy::READING_KINDS, true)
                && $this->affiliations->get($user->id) !== null);
    }

    public function granted(User $user, object $version): ?string
    {
        if (! $user->enabled()) {
            return null;
        }
        $individual = $this->direct->get("$user->id/$version->document_id")?->granted_at;
        $permission = $this->permissions->get($user->id, collect())
            ->filter(fn ($row) => ($row->resource_id === null || $row->resource_id === $version->document_id)
                && ($row->company_id === null || $row->company_id === $version->company_id))
            ->min('since');
        $role = $user->hasRole('oficial')
            ? ($this->officers->get($user->id) ?? $user->created_at?->toDateTimeString() ?? $version->created_at) : null;
        $since = $version->organization_wide && in_array($version->kind, DocumentPolicy::READING_KINDS, true)
            ? $this->affiliations->get($user->id) : null;
        $organization = $since ? max($since, $user->created_at?->toDateTimeString() ?? $since) : null;

        return collect([$individual, $permission, $role, $organization])->filter()->min();
    }

    public function membership(User $user, object $version): ?string
    {
        $rows = $version->area_id || $version->position_id ? $this->assignments : $this->employments;

        return $rows->get($user->person_id, collect())->filter(fn ($row) => (! $version->target_company_id || $row->company_id === $version->target_company_id)
            && (! $version->area_id || $row->area_id === $version->area_id)
            && (! $version->position_id || $row->position_id === $version->position_id)
        )->min('starts_at');
    }
}
