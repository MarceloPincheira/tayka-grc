<?php

namespace App\Assistance\Policies;

use App\Assistance\Models\LocalSession;
use App\Mcp\Services\Connector;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Support\Facades\DB;

final class LocalPolicy
{
    public const CLASSES = ['public', 'internal', 'confidential', 'restricted'];

    public const OPERATIONS = ['read', 'content', 'propose', 'write'];

    public function administer(User $actor): bool
    {
        return $actor->enabled() && ! AuditReaderPolicy::active($actor->id) && $actor->hasRole('oficial');
    }

    /** @return array{operations:list<string>,classes:list<string>} */
    public function rule(User $actor, string $client): array
    {
        $row = DB::table('local_rules')->where(['user_id' => $actor->id, 'client' => $client])->sharedLock()->first();

        return ['operations' => json_decode($row->operations ?? '[]', true), 'classes' => json_decode($row->classes ?? '[]', true)];
    }

    public function current(User $actor, LocalSession $session): bool
    {
        return $actor->id === $session->user_id && $actor->enabled() && ! AuditReaderPolicy::active($actor->id) && $actor->hasEnabledTwoFactorAuthentication()
            && $session->session_version === $actor->session_version && $session->destination === Connector::issuer()
            && ! $session->revoked_at && $session->expires_at->isFuture();
    }

    /** @return list<string> */
    public function classes(User $actor, LocalSession $session, string $operation): array
    {
        if (! $this->current($actor, $session)) {
            return [];
        }
        $rule = $this->rule($actor, $session->client);
        if (! in_array($operation, array_intersect($rule['operations'], $session->operations), true)) {
            return [];
        }

        return array_values(array_intersect($rule['classes'], $session->classes));
    }

    public function require(User $actor, LocalSession $session, string $operation, string $classification = 'restricted'): void
    {
        abort_unless(in_array($classification, $this->classes($actor, $session, $operation), true), 403);
    }
}
