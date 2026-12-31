<?php

namespace App\Identity\Queries;

use App\Identity\Models\Company;
use App\Identity\Models\PrivilegeRequest;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Policies\PrivilegePolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Identity\Services\ProfileDefinition;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PrivilegeQuery
{
    /** @return array<string, mixed> */
    public function forActor(User $actor): array
    {
        $officer = PrivilegePolicy::officer($actor);
        $bootstrap = PrivilegePolicy::bootstrap($actor);
        $requests = $this->requests($actor, $officer, $bootstrap);
        $access = $this->myAccess($actor, $requests);
        $operations = Catalog::operations();
        if (! $officer) {
            $operations = array_intersect_key($operations, array_flip(collect($access)->pluck('permissions')->flatten()->all()));
        }

        return [
            'admin' => $officer || $bootstrap,
            'actorId' => $actor->id,
            'bootstrap' => $bootstrap,
            'approver' => $officer || $bootstrap,
            'requests' => $requests,
            'users' => $this->users($actor, $officer || $bootstrap),
            'companies' => $this->companies($actor, $officer),
            'roles' => $bootstrap ? ['oficial'] : AccessPolicy::ROLES,
            'myAccess' => $access,
            'profiles' => $officer ? $this->profiles($requests) : [],
            'operations' => $operations,
            'audits' => $officer ? $this->audits() : [],
        ];
    }

    /** @return Collection<int, stdClass> */
    private function audits(): Collection
    {
        return DB::table('audits')->whereNull('closed_at')->where('ends_on', '>=', today())->orderBy('name')->get(['id', 'name', 'company_id', 'starts_on', 'ends_on'])
            ->each(function ($audit) {
                $audit->min_utc = CarbonImmutable::parse($audit->starts_on)->utc()->format('Y-m-d\TH:i');
                $audit->max_utc = CarbonImmutable::parse($audit->ends_on)->addDay()->utc()->format('Y-m-d\TH:i');
            });
    }

    /** @return Collection<int, stdClass> */
    private function requests(User $actor, bool $officer, bool $bootstrap): Collection
    {
        $fields = [
            'id', 'user_id', 'action', 'resource', 'inventory_type', 'resource_id', 'company_id', 'profile_version_id',
            'permission_code', 'scope_kind', 'scope_type', 'supersedes_id', 'withdraws_id', 'replaced_at',
            'starts_at', 'ends_at', 'status', 'reason', 'slack_url', 'committee_id',
        ];
        $requests = PrivilegeRequest::query()->toBase();
        if ($officer || $bootstrap) {
            $fields[] = 'requested_by';
            $fields[] = 'decided_by';
            if ($bootstrap) {
                $requests->where(['requested_by' => $actor->id, 'resource' => 'oficial', 'action' => 'grant']);
            }
        } else {
            $requests->where('user_id', $actor->id);
        }
        $rows = $requests->latest('id')->get($fields);
        $ids = $rows->pluck('profile_version_id')->filter()->unique();
        $versions = DB::table('permission_profile_versions')->whereIn('id', $ids)->get(['id', 'name', 'number'])->keyBy('id');
        $items = DB::table('permission_profile_items')->whereIn('profile_version_id', $ids)->orderBy('code')->get()->groupBy('profile_version_id');

        return $rows->each(function ($row) use ($versions, $items) {
            $version = $versions->get($row->profile_version_id);
            $row->label = match ($row->resource) {
                'profile' => "$version->name · v$version->number",
                'permission' => Catalog::operations()[$row->permission_code]['label'] ?? $row->permission_code,
                'auditor' => 'P06 · Auditor',
                'withdrawal' => "Retiro de concesión #$row->withdraws_id",
                default => '',
            };
            $row->permissions = match ($row->resource) {
                'profile' => $items->get($row->profile_version_id)?->pluck('code')->all() ?? [],
                'permission' => [$row->permission_code],
                'auditor' => Catalog::profiles()['P06']['permissions'],
                default => [],
            };
            if ($row->replaced_at) {
                $row->ends_at = $row->replaced_at;
            }
        });
    }

    /**
     * @param  Collection<int, stdClass>  $requests
     * @return list<array<string,mixed>>
     */
    private function profiles(Collection $requests): array
    {
        $templates = Catalog::profiles();
        $system = ['id' => null, 'versions' => [], 'retired' => false];
        $profiles = [['code' => 'P01', 'description' => 'Oficial de seguridad de la organización. Se gestiona mediante el rol protegido.', 'scopes' => 'G'] + $system + $templates['P01']];
        $custom = [];
        $versions = DB::table('permission_profile_versions')->orderByDesc('number')
            ->get(['id', 'profile_id', 'number', 'name', 'description', 'revision', 'status'])->groupBy('profile_id');
        $permissions = DB::table('permission_profile_items')->orderBy('code')->get()->groupBy('profile_version_id');
        $grants = $requests->groupBy('profile_version_id');
        foreach (DB::table('permission_profiles')->orderBy('code')->orderBy('id')->get() as $profile) {
            $history = [];
            foreach ($versions->get($profile->id, collect()) as $version) {
                $codes = $permissions->get($version->id)?->pluck('code')->all() ?? [];
                $counts = ['active' => 0, 'scheduled' => 0, 'pending' => 0];
                foreach ($grants->get($version->id, collect()) as $row) {
                    if ($row->ends_at && CarbonImmutable::parse($row->ends_at)->lte(now())) {
                        continue;
                    }
                    if ($row->status === 'granted') {
                        $counts[CarbonImmutable::parse($row->starts_at)->isFuture() ? 'scheduled' : 'active']++;
                    } elseif (in_array($row->status, ['pending', 'committee', 'verification'], true)) {
                        $counts['pending']++;
                    }
                }
                $history[] = (array) $version + $counts + ['permissions' => $codes, 'scopes' => ProfileDefinition::scopes($codes)];
            }
            $latest = collect($history)->firstWhere('status', 'published') ?? $history[0];
            $entry = ['id' => $profile->id, 'code' => $profile->code, 'retired' => (bool) $profile->retired_at, 'versions' => $history,
                'name' => $latest['name'], 'description' => $latest['description'], 'scopes' => $latest['scopes'], 'permissions' => $latest['permissions']];
            if ($profile->code) {
                $profiles[] = $entry;
            } else {
                $custom[] = $entry;
            }
        }
        $profiles[] = ['code' => 'P06', 'description' => 'Lectura del expediente habilitado durante el período de una auditoría.', 'scopes' => 'R'] + $system + $templates['P06'];

        return [...$profiles, ...$custom];
    }

    /**
     * @param  Collection<int, stdClass>  $requests
     * @return list<array<string,mixed>>
     */
    private function myAccess(User $actor, Collection $requests): array
    {
        $sources = [];
        $roles = ['oficial' => 'P01 · OSI (rol oficial)', 'tecnico' => 'Soporte técnico', 'comite' => 'Comité', 'arranque' => 'Arranque'];
        foreach ($actor->getRoleNames() as $role) {
            $grant = $requests->where('user_id', $actor->id)->where('status', 'granted')->where('action', 'grant')->firstWhere('resource', $role);
            $sources[] = ['source' => $roles[$role] ?? $role, 'permissions' => match ($role) {
                'oficial' => Catalog::profiles()['P01']['permissions'],
                'tecnico' => ['directory.view', 'directory.group', 'directory.company', 'directory.person', 'directory.transfer', 'directory.terminate', 'accounts.create', 'accounts.disable', 'accounts.reset'],
                'comite' => ['committee.view', 'committee.vote', 'committee.sign'],
                default => [],
            }, 'scope_type' => null, 'company_id' => null, 'resource_id' => null, 'starts_at' => $grant?->starts_at,
                'ends_at' => $actor->expires_at?->toDateTimeString(), 'grant_id' => $grant?->id];
        }
        $active = PrivilegeRequest::query()->activeFor([$actor->id])->where('action', '!=', 'remove')->pluck('id')->flip();
        foreach ($requests as $row) {
            if (! $active->has($row->id) || in_array($row->resource, AccessPolicy::ROLES, true)) {
                continue;
            }
            if ($row->permission_code && ! Permissions::allows($actor, $row->permission_code, $row->resource_id, $row->company_id)) {
                continue;
            }
            $sources[] = ['source' => $row->label ?: "Concesión anterior · $row->resource · $row->action", 'permissions' => $row->permissions,
                'company_id' => $row->company_id, 'resource_id' => $row->resource_id, 'scope_type' => $row->scope_type ?? $row->inventory_type,
                'starts_at' => $row->starts_at, 'ends_at' => $row->ends_at, 'grant_id' => $row->id];
        }

        return $sources;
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
