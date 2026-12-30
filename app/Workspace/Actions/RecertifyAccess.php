<?php

namespace App\Workspace\Actions;

use App\Identity\Models\PrivilegeRequest;
use App\Identity\Policies\PrivilegePolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Identity\Services\ProfileDefinition;
use App\Models\User;
use App\Risk\Actions\Committee;
use App\Support\Services\Audit;
use App\Workspace\Policies\OperationsPolicy;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class RecertifyAccess
{
    private const FIELDS = ['action', 'resource', 'resource_id', 'company_id', 'starts_at', 'ends_at', 'inventory_type', 'scope_type', 'scope_kind', 'profile_version_id', 'permission_code', 'supersedes_id'];

    public function start(User $actor, string $name, string $next): int
    {
        return DB::transaction(function () use ($actor, $name, $next) {
            PrivilegePolicy::lockAuthority();
            PrivilegePolicy::authorize($actor->refresh());
            $id = DB::table('access_campaigns')->insertGetId(['name' => $name, 'next_on' => $next, 'created_by' => $actor->id, 'created_at' => now()]);
            PrivilegeRequest::query()
                ->where('status', 'granted')
                ->where('action', '!=', 'remove')
                ->where(fn ($q) => $q->whereNull('replaced_at')->orWhere('replaced_at', '>', now()))
                ->where('starts_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->orderBy('id')->eachById(function (PrivilegeRequest $grant) use ($id) {
                    DB::table('access_checks')->insert([
                        'campaign_id' => $id, 'user_id' => $grant->user_id, 'grant_id' => $grant->id,
                        'snapshot' => json_encode(self::snapshot($grant), JSON_THROW_ON_ERROR),
                    ]);
                });
            Audit::record('access.campaign', 'access_campaigns', $id);

            return $id;
        });
    }

    public function review(User $actor, int $campaign, int $grant, ?string $decision, ?string $reason, ?int $replacement = null): void
    {
        abort_unless(OperationsPolicy::mayReview($actor), 403);
        DB::transaction(function () use ($actor, $campaign, $grant, $decision, $reason, $replacement) {
            PrivilegePolicy::lockAuthority();
            PrivilegePolicy::authorize($actor->refresh());
            $entry = DB::table('access_checks')->where(['campaign_id' => $campaign, 'grant_id' => $grant])->lockForUpdate()->firstOrFail();
            abort_if($entry->user_id === $actor->id, 403);
            $target = User::lockForUpdate()->findOrFail($entry->user_id);
            $current = PrivilegeRequest::lockForUpdate()->findOrFail($grant);
            abort_unless($current->user_id === $target->id, 409);
            $granted = PrivilegeRequest::query()->activeFor([$target->id])->whereKey($grant)->exists();
            $snapshot = json_decode($entry->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $same = Arr::only(self::snapshot($current), array_keys($snapshot)) == $snapshot;
            if ($decision !== null) {
                abort_if($entry->decision || $entry->proposal || ! $same || ! $granted || ! $target->enabled(), 409);
                if ($target->hasRole('oficial')) {
                    $proposal = match ($decision) {
                        'keep' => 'Mantener',
                        'revoke' => 'Retirar',
                        'change' => 'Cambiar',
                        default => abort(422),
                    };
                    $topic = Committee::propose('access_review', $entry->id, "Revisión de acceso #$grant del OSI",
                        "$proposal · $target->name (#$target->id) · $current->resource · ".($snapshot['label'] ?? $current->action).
                        ' · Empresa '.($current->company_id ?? 'todas').' · Registro '.($current->resource_id ?? 'todos')." · $reason");
                    DB::table('access_checks')->where('id', $entry->id)->update(['proposal' => $decision, 'committee_id' => $topic->id, 'reason' => $reason]);
                    Audit::record('access.review.proposed', 'access_checks', $entry->id, ['decision' => $decision, 'committee_id' => $topic->id]);

                    return;
                }
                $values = ['decision' => $decision, 'reason' => $reason, 'decided_at' => now(), 'decided_by' => $actor->id];
                if ($decision === 'keep') {
                    $values += ['checked_at' => now(), 'checked_by' => $actor->id];
                }
            } else {
                abort_if($entry->checked_at || ! $entry->decision, 409);
                if ($entry->decision === 'revoke') {
                    $remaining = self::remaining($target, $snapshot);
                    abort_if($granted || $remaining || $this->stillPermitted($target, $snapshot), 409,
                        $remaining ? 'El permiso continúa por las concesiones '.implode(', ', $remaining).'.' : 'La cuenta aún tiene acceso.');
                } else {
                    abort_if($granted || ! $replacement, 409);
                    $this->verifyReplacement($target, $snapshot, $replacement, $entry->decided_at);
                }
                $values = ['checked_at' => now(), 'checked_by' => $actor->id];
            }
            DB::table('access_checks')->where('id', $entry->id)->update($values);
            Audit::record('access.review', 'access_checks', $entry->id, ['decision' => $decision ?? 'checked', 'replacement' => $entry->decision === 'change' ? $replacement : null]);
        });
    }

    /** @param array<string,mixed> $snapshot */
    private function verifyReplacement(User $target, array $snapshot, int $id, string $decidedAt): void
    {
        $replacement = PrivilegeRequest::query()
            ->activeFor([$target->id])
            ->where('action', '!=', 'remove')
            ->where('resource', $snapshot['resource'])
            ->where('granted_at', '>=', $decidedAt)
            ->lockForUpdate()
            ->find($id);
        abort_unless($replacement && $target->enabled(), 409);
        $fields = self::snapshot($replacement);
        abort_if($fields == $snapshot || ! $this->stillPermitted($target, $fields), 409);
    }

    /** @param array<string,mixed> $snapshot */
    private function stillPermitted(User $target, array $snapshot): bool
    {
        if (! $target->enabled()) {
            return false;
        }
        if ($snapshot['resource'] === 'auditor') {
            return PrivilegeRequest::query()->activeFor([$target->id])->where('resource', 'auditor')->where('resource_id', $snapshot['resource_id'])->exists();
        }
        if (in_array($snapshot['resource'], ['profile', 'permission'], true)) {
            foreach ($snapshot['permissions'] as $code) {
                $root = Catalog::root($code);
                $legacy = in_array($root, ['assets', 'contracts', 'integrations', 'services', 'processes'], true) ? 'inventory' : $root;
                if (Permissions::allows($target, $code, $snapshot['resource_id'], $snapshot['company_id'])
                    || $target->allows(str_ends_with($code, '.view') ? 'view' : 'manage', $legacy, $snapshot['resource_id'], $snapshot['company_id'], $code)) {
                    return true;
                }
            }

            return false;
        }
        if ($snapshot['action'] === 'grant') {
            return $target->hasRole($snapshot['resource']);
        }
        if ($snapshot['resource'] === 'inventory' && $snapshot['inventory_type'] && $snapshot['resource_id']) {
            return InventoryQuery::visible($target, $snapshot['inventory_type'])
                ->where('id', $snapshot['resource_id'])->exists();
        }

        return $target->allows(
            $snapshot['action'],
            $snapshot['resource'],
            $snapshot['resource_id'],
            $snapshot['company_id'],
        );
    }

    /** @return array<string, mixed> */
    private static function snapshot(PrivilegeRequest $grant): array
    {
        $snapshot = $grant->only(self::FIELDS);
        if ($grant->profile_version_id) {
            $version = DB::table('permission_profile_versions')->where('id', $grant->profile_version_id)->firstOrFail();
            $snapshot['label'] = "$version->name · v$version->number";
            $snapshot['permissions'] = ProfileDefinition::codes($version->id);
        } elseif ($grant->permission_code) {
            $snapshot['label'] = Catalog::operations()[$grant->permission_code]['label'] ?? $grant->permission_code;
            $snapshot['permissions'] = [$grant->permission_code];
        } elseif ($grant->resource === 'auditor') {
            $snapshot['label'] = 'P06 · Auditor';
            $snapshot['permissions'] = Catalog::profiles()['P06']['permissions'];
        }

        return $snapshot;
    }

    /**
     * Incluye concesiones futuras o más acotadas que se solapen con la facultad retirada.
     *
     * @param  array<string,mixed>  $snapshot
     * @return list<int>
     */
    public static function remaining(User $target, array $snapshot): array
    {
        $codes = $snapshot['permissions'] ?? [];
        if (! $codes || ! $target->enabled()) {
            return [];
        }

        return PrivilegeRequest::query()->where('user_id', $target->id)->where('status', 'granted')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('replaced_at')->orWhere('replaced_at', '>', now()))
            ->when($snapshot['company_id'], fn ($q, $id) => $q->where(fn ($scope) => $scope->whereNull('company_id')->orWhere('company_id', $id)))
            ->when($snapshot['resource_id'], fn ($q, $id) => $q->where(fn ($scope) => $scope->whereNull('resource_id')->orWhere('resource_id', $id)))
            ->where(fn ($q) => $q->whereIn('permission_code', $codes)->orWhereIn('profile_version_id',
                DB::table('permission_profile_items')->whereIn('code', $codes)->select('profile_version_id'))
                ->when($snapshot['resource'] === 'auditor', fn ($query) => $query->orWhere('resource', 'auditor')))
            ->pluck('id')->all();
    }

    public static function committeeDecision(int $check, int $topic, bool $approved): void
    {
        PrivilegePolicy::lockAuthority();
        $entry = DB::table('access_checks')->where(['id' => $check, 'committee_id' => $topic])->lockForUpdate()->firstOrFail();
        abort_if(! $entry->proposal || $entry->decision, 409);
        $grant = PrivilegeRequest::query()->activeFor([$entry->user_id])->lockForUpdate()->find($entry->grant_id);
        $snapshot = json_decode($entry->snapshot, true, flags: JSON_THROW_ON_ERROR);
        $accepted = $approved && $grant && Arr::only(self::snapshot($grant), array_keys($snapshot)) == $snapshot;
        $values = ['proposal' => null];
        if ($accepted) {
            $values += ['decision' => $entry->proposal, 'decided_at' => now()];
            if ($entry->proposal === 'keep') {
                $values['checked_at'] = now();
            }
        }
        DB::table('access_checks')->where('id', $check)->update($values);
        Audit::record('access.review.committee', 'access_checks', $check, ['committee_id' => $topic, 'accepted' => $accepted, 'decision' => $entry->proposal]);
    }
}
