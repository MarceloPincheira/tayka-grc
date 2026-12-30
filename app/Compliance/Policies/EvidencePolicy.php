<?php

namespace App\Compliance\Policies;

use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class EvidencePolicy
{
    public static function request(User $user, object $cell): bool
    {
        return $user->allows('create', 'evidence', null, $cell->company_id)
            && ($user->allows('view', 'control', $cell->control_id, $cell->company_id)
            || $user->allows('update', 'control', $cell->control_id, $cell->company_id));
    }

    /** Equivalente a request() para decisiones aplicables en bloque. */
    public static function requestable(User $actor): Builder
    {
        $query = Coverage::visibleDecisions($actor)->where('d.applicable', true);
        if (! $actor->allows('create', 'evidence')) {
            $query->whereExists(AccessPolicy::grants($actor, 'create', 'evidence')
                ->whereNull('resource_id')
                ->where(fn ($q) => $q->whereNull('company_id')->orWhereColumn('company_id', 's.company_id')));
        }

        return $query;
    }

    public static function assign(User $user, object $item): bool
    {
        return $user->allows('manage', 'evidence', $item->id, $item->company_id, 'evidence.assign')
            && Coverage::visibleTo($user, $item->control_id, $item->company_id);
    }

    public static function owns(User $user, object $item): bool
    {
        return $user->enabled() && ($item->owner_position_id !== null
            ? Position::holds($user, $item->company_id, $item->owner_position_id)
            : $user->id === $item->owner_id);
    }

    public static function ownedBy(User $user): Builder
    {
        return DB::table('evidence_requests as r')->where(fn ($query) => $query
            ->where(fn ($legacy) => $legacy->whereNull('r.owner_position_id')->where('r.owner_id', $user->id))
            ->orWhereExists(Position::assignmentsFor($user)
                ->whereColumn('a.company_id', 'r.company_id')->whereColumn('a.position_id', 'r.owner_position_id')))
            ->when(! $user->enabled(), fn ($query) => $query->whereRaw('false'));
    }

    public static function submit(User $user, object $item): bool
    {
        return self::owns($user, $item) || $user->allows('upload', 'evidence', $item->id, $item->company_id);
    }

    public static function file(User $user, object $item): bool
    {
        return self::owns($user, $item) || $user->allows('view', 'evidence', $item->id, $item->company_id, 'evidence.file')
            || $user->allows('upload', 'evidence', $item->id, $item->company_id, 'evidence.file')
            || $user->allows('approve', 'evidence', $item->id, $item->company_id, 'evidence.file');
    }

    public static function view(User $user, object $item): bool
    {
        return $user->allows('view', 'evidence', $item->id, $item->company_id) || self::file($user, $item) || ($item->status !== 'approved' && self::extend($user, $item)
            && DB::table('evidence_events')->where('request_id', $item->id)->where('kind', 'extension')->whereNull('approved')->exists());
    }

    /** Equivalente a view() por lote. Decidir una prórroga no concede acceso a los archivos. */
    public static function visibleTo(User $user): Builder
    {
        $requests = DB::table('evidence_requests as r')
            ->join('control_decisions as d', 'd.id', 'r.decision_id')
            ->join('control_scopes as s', 's.id', 'd.scope_id')
            ->whereColumn('r.company_id', 's.company_id')
            ->leftJoin('evidence_rules as rule', 'rule.company_id', 'r.company_id');
        if (! $user->enabled()) {
            return $requests->whereRaw('false');
        }
        if ($user->allows('view', 'evidence')) {
            return $requests;
        }

        $pending = DB::table('evidence_events')->whereColumn('request_id', 'r.id')
            ->where('kind', 'extension')->whereNull('approved');

        return $requests->where(fn ($visible) => $visible
            ->whereIn('r.id', self::ownedBy($user)->select('r.id'))
            ->orWhereExists(self::grant($user, 'view'))
            ->orWhereExists(self::grant($user, 'upload'))
            ->orWhereExists(self::grant($user, 'approve'))
            ->orWhere(fn ($extension) => $extension->where('r.status', '<>', 'approved')
                ->whereExists($pending)
                ->where(fn ($eligible) => self::restrictExtension($eligible, $user))));
    }

    private static function grant(User $actor, string $action): Builder
    {
        return AccessPolicy::scopedGrants($actor, $action, 'evidence', 'r.id', 'r.company_id');
    }

    /** Los permisos globales incluyen suplencias. Los demás se evalúan por registro y empresa. */
    public static function projectGrants(User $actor, Builder $requests): Builder
    {
        foreach (['view', 'upload', 'approve', 'manage', 'extend'] as $action) {
            $alias = 'grant_'.$action;
            if ($actor->allows($action, 'evidence')) {
                $requests->selectRaw("true as $alias");
            } else {
                $requests->selectSub(self::grant($actor, $action)->selectRaw('true')->limit(1), $alias);
            }
        }

        foreach (['file', 'history'] as $right) {
            $allowed = AccessPolicy::scopedGrants($actor, 'view', 'evidence', 'r.id', 'r.company_id', 'evidence.'.$right);
            $legacy = self::grant($actor, 'approve')->where('resource', 'evidence');
            $upload = self::grant($actor, 'upload')->where('resource', 'evidence');
            if ($actor->allows('view', 'evidence', null, null, 'evidence.'.$right)) {
                $requests->selectRaw("true as grant_$right");
            } else {
                $requests->selectSub(DB::query()->selectRaw('true')->whereExists($allowed)->orWhereExists($legacy)->orWhereExists($upload), 'grant_'.$right);
            }
        }
        $requests->selectSub(AccessPolicy::scopedGrants($actor, 'manage', 'evidence', 'r.id', 'r.company_id', 'evidence.assign')->selectRaw('true')->limit(1), 'grant_assign');

        return $requests->leftJoinSub(self::ownedBy($actor)->select('r.id'), 'owned', 'owned.id', 'r.id')
            ->selectRaw('owned.id IS NOT NULL as is_mine');
    }

    private static function restrictExtension(Builder $eligible, User $actor): void
    {
        $role = DB::raw("coalesce(s.extension_role, rule.extension_role, 'oficial')");
        $eligible->whereIn($role, $actor->getRoleNames())
            ->orWhere(fn ($default) => $default->where($role, 'oficial')
                ->when(! $actor->allows('extend', 'evidence'), fn ($q) => $q->whereExists(self::grant($actor, 'extend'))));
    }

    public static function pendingExtensions(User $actor): Builder
    {
        return self::visibleTo($actor)
            ->join('evidence_events as e', 'e.request_id', 'r.id')
            ->where('r.status', '<>', 'approved')
            ->where('e.kind', 'extension')->whereNull('e.approved')
            ->where(fn ($q) => self::restrictExtension($q, $actor))
            ->where(fn ($q) => $q->where('e.author_id', '!=', $actor->id)->orWhere('rule.segregation', false));
    }

    public static function pendingReviews(User $actor): Builder
    {
        $versions = DocumentPolicy::awaitingReview()->select('doc.request_id', 'v.author_id', 'v.company_id');

        return self::visibleTo($actor)
            ->joinSub($versions, 'version', 'version.request_id', 'r.id')
            ->whereColumn('version.company_id', 'r.company_id')
            ->where('r.status', 'review')
            ->where(fn ($q) => $q->where('version.author_id', '!=', $actor->id)->orWhere('rule.segregation', false))
            ->when(! $actor->allows('approve', 'evidence'), fn ($q) => $q->whereExists(self::grant($actor, 'approve')));
    }

    public static function segregated(User $user, int $company, int $author): bool
    {
        return $user->id !== $author || DB::table('evidence_rules')->where('company_id', $company)->value('segregation') === false;
    }

    public static function extend(User $user, object $item): bool
    {
        $role = $item->extension_role ?? DB::table('control_decisions as d')->join('control_scopes as s', 'd.scope_id', 's.id')->where('d.id', $item->decision_id)->value('s.extension_role')
            ?? DB::table('evidence_rules')->where('company_id', $item->company_id)->value('extension_role') ?? 'oficial';
        if ($role !== 'oficial') {
            return $user->enabled() && $user->hasRole($role);
        }

        return $user->allows('extend', 'evidence', $item->id, $item->company_id);
    }
}
