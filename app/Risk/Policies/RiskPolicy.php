<?php

namespace App\Risk\Policies;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Models\Topic;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RiskPolicy
{
    public static function external(int $id): bool
    {
        return DB::table('audit_readers as r')->join('audits as a', 'a.id', 'r.audit_id')
            ->where('r.user_id', $id)->whereNull('r.revoked_at')->where('a.ends_on', '>=', today()->toDateString())->exists();
    }

    public static function eligibleDelegate(User $user): bool
    {
        return $user->enabled() && ! $user->hasAnyRole('tecnico', 'arranque') && ! self::external($user->id);
    }

    public function inventory(User $user, string $table, int $id, int $company): void
    {
        abort_unless(InventoryQuery::visible($user, $table)->where(['id' => $id, 'company_id' => $company])->exists(), 403);
    }

    /** @return Builder<User> */
    public static function readers(): Builder
    {
        return User::query()->where('active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->doesntHave('roles')->doesntHave('permissions')
            ->whereNotIn('id', DB::table('document_readers')->whereNull('revoked_at')->select('user_id'))
            ->whereNotIn('id', DB::table('evidence_requests')->whereNotNull('owner_id')->select('owner_id'))
            ->whereNotIn('id', DB::table('evidence_schedules')->whereNotNull('next_start')->whereNotNull('owner_id')->select('owner_id'))
            ->where(fn ($q) => $q->whereNull('users.person_id')->orWhereNotIn('users.person_id', Position::evidenceAssignments()))
            ->whereNotIn('id', DB::table('privilege_requests')->whereIn('status', ['granted', 'pending', 'verification', 'committee'])
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->select('user_id'))
            ->whereNotIn('id', DB::table('substitutions')->whereNull('revoked_at')->where('ends_at', '>', now())->select('delegate_id'));
    }

    public function control(User $user, int $id, int $company): void
    {
        abort_unless($user->allows('view', 'control', $id, $company) && DB::table('controls')->where('id', $id)->exists(), 403);
    }

    /** @return array<int, string> */
    public function available(User $user, int $company): array
    {
        $versions = Coverage::available($company, today()->toDateString());

        return DocumentPolicy::versions()->whereIn('v.id', array_keys($versions))->orderBy('v.title')->get()
            ->filter(fn ($version) => DocumentPolicy::download($user, $version))
            ->mapWithKeys(fn ($version) => [$version->id => $version->title.' · v'.$version->number])->all();
    }

    /** @param list<int|numeric-string> $versions */
    public function attach(User $user, int $company, array $versions, string $previous = '[]'): string
    {
        $ids = array_map('intval', $versions);
        if ($ids && array_diff($ids, array_keys($this->available($user, $company)))) {
            throw ValidationException::withMessages(['versions' => 'Elige versiones aprobadas, vigentes y accesibles de esta empresa.']);
        }

        return json_encode(array_values(array_unique([...json_decode($previous, true), ...$ids])), JSON_THROW_ON_ERROR);
    }

    public function view(User $user, string $table, object $row): bool
    {
        if ($user->allows('view', $table, $row->id, $row->company_id)) {
            return true;
        }
        if (! $user->enabled() || $table !== 'audits') {
            return false;
        }
        $day = today()->toDateString();

        return $row->starts_on <= $day && $row->ends_on >= $day &&
            DB::table('audit_readers')->where(['audit_id' => $row->id, 'user_id' => $user->id])->whereNull('revoked_at')->exists();
    }

    public function manage(User $user, string $table, int $id): object
    {
        $columns = $table === 'incidents' ? ['id', 'company_id', 'name', 'status', 'versions'] : ['*'];
        $row = DB::table($table)->lockForUpdate()->find($id, $columns);
        abort_unless(is_object($row) && $user->allows('manage', $table, $id, $row->company_id), 403);

        return $row;
    }

    public function origin(User $user, string $type, int $id, int $company): ?object
    {
        if ($type === 'topic') {
            if (! $user->hasRole('oficial')) {
                return null;
            }
            $topic = Topic::where('status', 'aprobado')->find($id);
            if (! $topic) {
                return null;
            }

            return (object) ['name' => $topic->title, 'id' => $id, 'origin_type' => $topic->origin_type, 'origin_id' => $topic->origin_id];
        }
        $table = match ($type) {
            'risk' => 'risks','finding' => 'findings','incident' => 'incidents',default => null,
        };
        if (! $table) {
            return null;
        }
        $columns = $type === 'finding' ? ['id', 'company_id', 'name', 'audit_id'] : ['id', 'company_id', 'name'];
        $row = DB::table($table)->where('company_id', $company)->find($id, $columns);
        if (! is_object($row)) {
            return null;
        }
        $source = $type === 'finding' ? DB::table('audits')->find($row->audit_id) : $row;
        if (! $this->view($user, $type === 'finding' ? 'audits' : $table, $source)) {
            return null;
        }

        return $row;
    }
}
