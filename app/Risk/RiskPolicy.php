<?php

namespace App\Risk;

use App\Compliance\Coverage;
use App\Compliance\DocumentPolicy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RiskPolicy
{
    public static function external(int $id): bool
    {
        return DB::table('audit_readers as r')->join('audits as a', 'a.id', 'r.audit_id')
            ->where('r.user_id', $id)->whereNull('r.revoked_at')->where('a.ends_on', '>=', today()->toDateString())->exists();
    }

    public function ensureOwner(int $id): void
    {
        if (! User::find($id)?->enabled() || self::external($id)) {
            throw ValidationException::withMessages(['owner_id' => 'Elige un responsable interno con la cuenta activa.']);
        }
    }

    public function inventory(User $user, string $table, int $id, int $company): void
    {
        abort_unless($user->allows('view', 'inventory', $id, $company)
            && DB::table($table)->where(['id' => $id, 'company_id' => $company])->exists(), 403);
    }

    public function control(User $user, int $id, int $company): void
    {
        abort_unless($user->allows('view', 'control', $id, $company) && DB::table('controls')->where('id', $id)->exists(), 403);
    }

    public function available(User $user, int $company): array
    {
        $versions = Coverage::available($company, today()->toDateString());

        return DocumentPolicy::versions()->whereIn('v.id', array_keys($versions))->orderBy('v.title')->get()
            ->filter(fn ($version) => DocumentPolicy::download($user, $version))
            ->mapWithKeys(fn ($version) => [$version->id => $version->title.' · v'.$version->number])->all();
    }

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
        $row = DB::table($table)->lockForUpdate()->find($id);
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
        $row = DB::table($table)->where('company_id', $company)->find($id);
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
