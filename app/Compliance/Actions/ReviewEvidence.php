<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\ReviewData;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Services\EvidenceNotices;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewEvidence
{
    public function execute(User $user, int $id, ReviewData $data): void
    {
        $candidate = DocumentPolicy::versions()->where('v.id', $id)->whereNotNull('doc.request_id')->firstOrFail();
        abort_unless($user->allows('approve', 'evidence', $candidate->request_id, $candidate->company_id)
            && EvidencePolicy::segregated($user, $candidate->company_id, $candidate->author_id), 403);
        VersionVault::verifyForDecision($candidate);
        DB::transaction(function () use ($data, $id, $user) {
            $version = DocumentPolicy::versions()->where('v.id', $id)->whereNotNull('doc.request_id')->lockForUpdate()->firstOrFail();
            $task = DB::table('evidence_requests')->where('id', $version->request_id)->lockForUpdate()->firstOrFail();
            $user->refresh();
            abort_unless($user->allows('approve', 'evidence', $task->id, $task->company_id)
                && EvidencePolicy::segregated($user, $task->company_id, $version->author_id), 403);
            abort_unless($task->status === 'review' && $version->status === 'review' && $version->confirmed_at && ! $version->damaged_at, 409);
            if (! $data->approved && empty($data->comment)) {
                throw ValidationException::withMessages(['comment' => 'Indica qué debe corregir el responsable.']);
            }
            if ($data->approved && $version->valid_until < today()->toDateString()) {
                throw ValidationException::withMessages(['approved' => 'Esta evidencia venció. Solicita una corrección.']);
            }
            $status = $data->approved ? 'approved' : 'observed';
            DB::table('document_versions')->where('id', $id)->update(['reviewer_id' => $user->id, 'reviewed_at' => now(),
                'comment' => $data->comment, 'status' => $status]);
            if ($data->approved) {
                DB::table('control_support')->insert(['decision_id' => $task->decision_id, 'version_id' => $id, 'created_at' => now()]);
            }
            DB::table('evidence_requests')->where('id', $task->id)->update(['status' => $status]);
            Audit::record('evidence.'.$status, 'document_version', $id, ['request_id' => $task->id]);
            $result = $data->approved ? 'Aprobada' : 'Observada · '.($data->comment ?? '');
            EvidenceNotices::notify($task, "evidence.review.$id", "$task->title · $result");
        });
    }
}
