<?php

namespace App\Compliance;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EvidencePolicy
{
    public static function request(User $user, object $cell): bool
    {
        return $user->allows('create', 'evidence', null, $cell->company_id)
            && ($user->allows('view', 'control', $cell->control_id, $cell->company_id)
            || $user->allows('update', 'control', $cell->control_id, $cell->company_id));
    }

    public static function submit(User $user, object $item): bool
    {
        return $user->enabled() && ($user->id === $item->owner_id || $user->allows('upload', 'evidence', $item->id, $item->company_id));
    }

    public static function file(User $user, object $item): bool
    {
        return self::submit($user, $item) || $user->allows('view', 'evidence', $item->id, $item->company_id)
            || $user->allows('approve', 'evidence', $item->id, $item->company_id);
    }

    public static function view(User $user, object $item): bool
    {
        return self::file($user, $item) || self::extend($user, $item);
    }

    public static function segregated(User $user, int $company, int $author): bool
    {
        return $user->id !== $author || DB::table('evidence_rules')->where('company_id', $company)->value('segregation') === false;
    }

    public static function extend(User $user, object $item): bool
    {
        $role = DB::table('control_decisions as d')->join('control_scopes as s', 'd.scope_id', 's.id')->where('d.id', $item->decision_id)->value('s.extension_role')
            ?? DB::table('evidence_rules')->where('company_id', $item->company_id)->value('extension_role') ?? 'oficial';
        if ($role !== 'oficial') {
            return $user->enabled() && $user->hasRole($role);
        }

        return $user->allows('extend', 'evidence', $item->id, $item->company_id);
    }
}
