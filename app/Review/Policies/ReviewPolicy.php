<?php

namespace App\Review\Policies;

use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Support\Facades\DB;

final class ReviewPolicy
{
    public static function version(User $actor, int $id, bool $manage = false, bool $lock = false, string $operation = 'details'): object
    {
        $v = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')->whereColumn('v.company_id', 'doc.company_id')
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($v && $v->confirmed_at && ! $v->damaged_at, 403);
        $schedule = in_array($operation, ['schedule', 'approvals'], true)
            && DocumentPolicy::manage($actor, $v, 'schedule');
        if ($schedule) {
            return $v;
        }

        $allowed = match ($operation) {
            'schedule' => false,
            'compare', 'transcribe', 'upload', 'update' => DocumentPolicy::manage($actor, $v, $operation),
            'review' => DocumentPolicy::manage($actor, $v) || ($v->status === 'review' && DocumentPolicy::review($actor, $v)),
            default => DocumentPolicy::manage($actor, $v) || (! $manage && $v->status === 'review'
                && (DocumentPolicy::review($actor, $v) || DocumentPolicy::approve($actor, $v))),
        };
        // Los adjuntos internos exigen acceso al panel de revisión y permiso de descarga.
        abort_unless($allowed && DocumentPolicy::download($actor, $v, $operation === 'download' ? 'download' : 'file'), 403);

        return $v;
    }

    public static function audit(User $actor, int $id, bool $manage = false, bool $reader = false, string $operation = 'direction.view'): object
    {
        $audit = DB::table('audits')->where('id', $id)->when($manage, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($audit && ($actor->allows($manage ? 'manage' : 'view', 'audits', $id, $audit->company_id, $operation)
            || ($reader && ! $manage && AuditReaderPolicy::grant($actor->id, $id) !== null)), 403);

        return $audit;
    }

    public static function evidence(User $actor, int $company, int $id): object
    {
        $v = DocumentPolicy::versions()->where('v.id', $id)->where('v.company_id', $company)->first();
        abort_unless($v && DocumentPolicy::download($actor, $v), 403);

        return $v;
    }
}
