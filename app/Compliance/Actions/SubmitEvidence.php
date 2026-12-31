<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\EvidenceSubmissionData;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

final class SubmitEvidence
{
    /** @param Closure(): EvidenceSubmissionData $validate */
    public function execute(User $actor, int $id, Closure $validate): void
    {
        $request = $this->authorizedRequest($actor, $id);
        $data = $validate();
        $document = [
            'request_id' => $id,
            'title' => $request->title,
            'kind' => 'evidence',
            'company_id' => $request->company_id,
        ];

        VersionVault::store(
            $actor,
            $data->file,
            $document,
            ['valid_from' => today()->toDateString(), 'valid_until' => $data->valid_until],
            fn (object $v) => $this->confirm($actor, $id, $v->id),
        );
    }

    private function authorizedRequest(User $actor, int $id, bool $lock = false): object
    {
        $request = DB::table('evidence_requests')
            ->where('id', $id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->firstOrFail();

        abort_unless(EvidencePolicy::submit($lock ? $actor->refresh() : $actor, $request), 403);
        abort_unless(in_array($request->status, ['open', 'observed']), 409);

        return $request;
    }

    // VersionVault ya tiene abierta la transacción que confirma la versión almacenada.
    private function confirm(User $actor, int $id, int $versionId): string
    {
        $this->authorizedRequest($actor, $id, lock: true);
        DB::table('evidence_requests')->where('id', $id)->update(['status' => 'review']);
        DB::afterCommit(fn () => app(ManageEvidenceText::class)->submitted($actor, $versionId));

        return 'review';
    }
}
