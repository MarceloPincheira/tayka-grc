<?php

namespace App\Workspace\Actions;

use App\Identity\Models\PrivilegeRequest;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Policies\OperationsPolicy;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Support\Facades\DB;

final class RecertifyAccess
{
    private const FIELDS = ['action', 'resource', 'resource_id', 'company_id', 'starts_at', 'ends_at', 'inventory_type'];

    public function start(User $actor, string $name, string $next): int
    {
        abort_unless($actor->hasRole('oficial'), 403);

        return DB::transaction(function () use ($actor, $name, $next) {
            $id = DB::table('access_campaigns')->insertGetId(['name' => $name, 'next_on' => $next, 'created_by' => $actor->id, 'created_at' => now()]);
            PrivilegeRequest::query()
                ->where('status', 'granted')
                ->where('action', '!=', 'remove')
                ->where('starts_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->orderBy('id')->eachById(function (PrivilegeRequest $grant) use ($id) {
                    DB::table('access_checks')->insert([
                        'campaign_id' => $id, 'user_id' => $grant->user_id, 'grant_id' => $grant->id,
                        'snapshot' => json_encode($grant->only(self::FIELDS), JSON_THROW_ON_ERROR),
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
            $entry = DB::table('access_checks')->where(['campaign_id' => $campaign, 'grant_id' => $grant])->lockForUpdate()->firstOrFail();
            abort_if($entry->user_id === $actor->id, 403);
            $target = User::findOrFail($entry->user_id);
            if ($target->hasRole('oficial')) {
                abort_unless($actor->hasRole('comite'), 403);
            }
            $current = PrivilegeRequest::lockForUpdate()->findOrFail($grant);
            abort_unless($current->user_id === $target->id, 409);
            $granted = PrivilegeRequest::query()->activeFor([$target->id])->whereKey($grant)->exists();
            $snapshot = json_decode($entry->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $same = $current->only(self::FIELDS) == $snapshot;
            if ($decision !== null) {
                abort_if($entry->decision || ! $same || ! $granted, 409);
                $values = ['decision' => $decision, 'reason' => $reason, 'decided_at' => now(), 'decided_by' => $actor->id];
                if ($decision === 'keep') {
                    $values += ['checked_at' => now(), 'checked_by' => $actor->id];
                }
            } else {
                abort_if($entry->checked_at || ! $entry->decision, 409);
                if ($entry->decision === 'revoke') {
                    abort_if($granted || $this->stillPermitted($target, $snapshot), 409);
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
        $fields = $replacement->only(self::FIELDS);
        abort_if($fields == $snapshot || ! $this->stillPermitted($target, $fields), 409);
    }

    /** @param array<string,mixed> $snapshot */
    private function stillPermitted(User $target, array $snapshot): bool
    {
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
}
