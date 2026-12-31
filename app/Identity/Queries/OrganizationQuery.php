<?php

namespace App\Identity\Queries;

use App\Identity\Data\RaciData;
use App\Identity\Models\CatalogEntry;
use App\Identity\Models\Company;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\GroupLogo;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Services\DirectoryRevision;
use App\Identity\Services\RaciDistribution;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * @phpstan-type DirectoryRows Collection<int, stdClass>
 * @phpstan-type AccountRow array{
 *     id:int, name:string, person_id:?int, email:string, review_due_since:?string,
 *     active:bool, can_reset:bool, can_terminate:bool, roles:Collection<int, string>, confirmed:bool
 * }
 */
final class OrganizationQuery
{
    public function __construct(
        private AccessPolicy $policy,
        private PendingResponsibilities $pending,
    ) {}

    public function logo(User $actor): GroupLogo
    {
        abort_unless($this->policy->manageGroupLogo($actor), 403);

        return GroupLogo::current() ?? abort(404);
    }

    /**
     * @return array{
     *     corporateGroup:array{name:?string, revision:int,registration_company_id:?int},
     *     groupLogo:array{url:?string, alignment:string, width:int, revision:int}|null,
     *     people:DirectoryRows, companies:DirectoryRows, employments:DirectoryRows,
     *     users:Collection<int, AccountRow>, functional:bool, bootstrap:bool, canManageGroupScope:bool,
     *     catalogs:array<string, Collection<int, CatalogEntry>>, positionFunctions:DirectoryRows|array{}, resources:array<string, DirectoryRows>,
     *     assignments:DirectoryRows|array{}, raci:DirectoryRows|array{},
     *     pending:DirectoryRows|array{}, vacancies:DirectoryRows|array{}
     * }
     */
    public function data(User $actor): array
    {
        $functional = $this->policy->isOrganizationOfficer($actor);
        $users = $this->accounts($actor, $functional);

        return [
            'corporateGroup' => CorporateGroup::current(),
            'canManageGroupScope' => $actor->allows('manage', 'control'),
            'groupLogo' => $functional ? GroupLogo::settings() : null,
            'people' => DB::table('people')
                ->orderBy('name')
                ->get(['id', 'name', 'contact', 'terminated_at', 'updated_at'])
                ->map(DirectoryRevision::present(...)),
            'companies' => Company::query()
                ->orderBy('name')
                ->toBase()
                ->get(['id', 'name', 'country', 'updated_at'])
                ->map(DirectoryRevision::present(...)),
            'employments' => DB::table('employments')->latest('id')->get(),
            'users' => $users,
            'functional' => $functional,
            'bootstrap' => $actor->hasRole('arranque'),
            'catalogs' => $functional ? $this->catalogs() : [],
            'positionFunctions' => $functional ? DB::table('position_functions')
                ->orderBy('position_id')->orderBy('function_id')->get(['position_id', 'function_id']) : [],
            'assignments' => $functional ? DB::table('assignments')->latest('id')->get() : [],
            'raci' => $functional ? $this->activities() : [],
            'resources' => $functional ? $this->raciResources() : [],
            'pending' => $functional ? $this->pending->get($users->where('active', false)->pluck('id')) : [],
            'vacancies' => $functional ? PositionVacancies::get() : [],
        ];
    }

    /** @return array<string, Collection<int, CatalogEntry>> */
    private function catalogs(): array
    {
        $catalogs = [];
        foreach (CatalogEntry::TYPES as $type) {
            $fields = ['id', 'name', 'description', 'revision'];
            if ($type === 'positions') {
                $fields[] = 'duties';
            }
            $catalogs[$type] = CatalogEntry::forType($type)
                ->orderBy('name')
                ->get($fields);
        }

        return $catalogs;
    }

    /** @return DirectoryRows */
    private function activities(): Collection
    {
        $rows = DB::table('raci')->latest('id')->get();
        RaciDistribution::attach('raci', $rows);
        foreach ($rows as $row) {
            if ($row->informed_snapshot !== null) {
                $row->informed_snapshot = json_decode($row->informed_snapshot, true, flags: JSON_THROW_ON_ERROR);
            }
        }

        return $rows;
    }

    /** @return array<string, DirectoryRows> */
    private function raciResources(): array
    {
        $resources = [];
        foreach (RaciData::TYPES as $table) {
            $fields = match ($table) {
                'assets', 'processes' => ['id', 'name', 'company_id', 'owner_position_id', 'custodian_position_id', 'consulted_position_id', 'informed_position_id', 'inform_all_others'],
                'suppliers' => [
                    'id', 'owner_position_id', 'custodian_position_id', 'consulted_position_id', 'informed_position_id', 'inform_all_others',
                    DB::raw("coalesce(
                        nullif(concat_ws(' · ', trade_name, nullif(legal_name, trade_name)), ''),
                        name
                    ) as name"),
                ],
                default => ['id', 'name'],
            };
            $resources[$table] = DB::table($table)->orderBy('name')->orderBy('id')->get($fields);
            if ($table !== 'clients') {
                RaciDistribution::attach($table, $resources[$table]);
            }
        }

        return $resources;
    }

    /** @return Collection<int, AccountRow> */
    private function accounts(User $actor, bool $functional): Collection
    {
        $resettable = $this->policy->resettableUsers($actor)->pluck('id')->flip();

        return User::with('roles')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->accountRow($actor, $user, $functional, $resettable->has($user->id)));
    }

    /** @return AccountRow */
    private function accountRow(User $actor, User $user, bool $functional, bool $canReset): array
    {
        return [
            ...$user->only(['id', 'name', 'person_id', 'email', 'review_due_since']),
            'active' => $user->enabled(),
            'can_reset' => $canReset,
            'can_terminate' => ! $actor->is($user) && (! $user->hasRole('oficial') || $functional),
            'roles' => $functional || $actor->is($user) ? $user->getRoleNames() : collect(),
            'confirmed' => $user->hasEnabledTwoFactorAuthentication(),
        ];
    }
}
