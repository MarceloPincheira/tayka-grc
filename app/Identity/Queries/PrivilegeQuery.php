<?php

namespace App\Identity\Queries;

use App\Identity\Models\Company;
use App\Identity\Models\PrivilegeRequest;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Support\Collection;
use stdClass;

final class PrivilegeQuery
{
    public function __construct(private AccessPolicy $policy) {}

    /** @return array<string, mixed> */
    public function forActor(User $actor): array
    {
        $admin = $this->policy->administer($actor);
        $actions = [];
        foreach (AccessPolicy::RESOURCES as $resource) {
            $actions[$resource] = AccessPolicy::actionsFor($resource);
        }

        return [
            'admin' => $admin,
            'actorId' => $actor->id,
            'bootstrap' => $actor->hasRole('arranque'),
            'approver' => $actor->hasAnyRole(['oficial', 'arranque']),
            'requests' => $this->requests($actor, $admin),
            'users' => $this->users($actor, $admin),
            'companies' => $this->companies($actor, $admin),
            'resources' => AccessPolicy::RESOURCES,
            'actions' => $actions,
            'companyOnly' => AccessPolicy::COMPANY_ONLY,
            'inventoryTypes' => AccessPolicy::INVENTORY_TYPES,
            'roles' => AccessPolicy::ROLES,
        ];
    }

    /** @return Collection<int, stdClass> */
    private function requests(User $actor, bool $admin): Collection
    {
        $fields = [
            'id', 'user_id', 'action', 'resource', 'inventory_type', 'resource_id', 'company_id',
            'starts_at', 'ends_at', 'status', 'reason', 'slack_url', 'committee_id',
        ];
        $requests = PrivilegeRequest::query()->toBase();
        if ($admin) {
            $fields[] = 'requested_by';
            $fields[] = 'decided_by';
        } else {
            $requests->where('user_id', $actor->id);
        }

        return $requests->latest('id')->get($fields);
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    private function users(User $actor, bool $admin): Collection
    {
        return User::with('roles')
            ->when(! $admin, fn ($query) => $query->whereKey($actor->id))
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                ...$user->only('id', 'name', 'review_due_since'),
                'active' => $user->enabled(),
                'roles' => $user->getRoleNames(),
            ]);
    }

    /** @return Collection<int, Company> */
    private function companies(User $actor, bool $admin): Collection
    {
        $companies = Company::query();
        if (! $admin) {
            $requested = PrivilegeRequest::query()->where('user_id', $actor->id)->select('company_id');
            $companies->whereIn('id', $requested);
        }

        return $companies->orderBy('name')->get(['id', 'name']);
    }
}
