<?php

namespace App\Review\Policies;

use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Risk\Policies\RiskPolicy;
use Illuminate\Support\Facades\DB;

final class ReviewPolicy
{
    public static function version(User $actor, int $id, bool $manage = false, bool $lock = false): object
    {
        $v = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')->whereColumn('v.company_id', 'doc.company_id')
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($v && DocumentPolicy::download($actor, $v) && (DocumentPolicy::manage($actor, $v) || (! $manage && $v->status === 'review' && DocumentPolicy::approve($actor, $v))), 403);

        return $v;
    }

    public static function audit(User $actor, int $id, bool $manage = false, bool $reader = false): object
    {
        $audit = DB::table('audits')->where('id', $id)->when($manage, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($audit && ($actor->allows($manage ? 'manage' : 'view', 'audits', $id, $audit->company_id)
            || ($reader && ! $manage && (new RiskPolicy)->view($actor, 'audits', $audit))), 403);

        return $audit;
    }

    public static function evidence(User $actor, int $company, int $id): object
    {
        $v = DocumentPolicy::versions()->where('v.id', $id)->where('v.company_id', $company)->first();
        abort_unless($v && DocumentPolicy::download($actor, $v), 403);

        return $v;
    }
}
