<?php

namespace App\Compliance\Actions;

use App\Compliance\Jobs\ProcessEvidenceText;
use App\Compliance\Queries\EvidenceTextQuery;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ManageEvidenceText
{
    public function __construct(private EvidenceTextQuery $query) {}

    public function reprocess(User $actor, int $versionId): void
    {
        $this->schedule($actor, $versionId, 'reprocess');
    }

    public function prepare(User $actor, int $versionId): bool
    {
        abort_unless($actor->enabled() && $actor->hasRole('oficial'), 403);

        return $this->schedule($actor, $versionId, 'batch');
    }

    public function submitted(User $actor, int $versionId): void
    {
        // Un fallo de preparación después del commit no debe repetir una entrega ya confirmada.
        try {
            $this->schedule($actor, $versionId, 'upload');
        } catch (Throwable) {
            Audit::record('evidence.text.failed', 'document_version', $versionId, ['phase' => 'schedule']);
        }
    }

    private function schedule(User $actor, int $versionId, string $origin): bool
    {
        return DB::transaction(function () use ($actor, $versionId, $origin) {
            DB::table('document_versions')->where('id', $versionId)->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            $v = $actor ? $this->query->forUser($actor, $versionId)->get($versionId) : null;
            if ($origin === 'reprocess') {
                abort_unless($v !== null, 404);
                abort_unless($v->can_manage, 403);
            }
            if (! $actor || ! $v || ($origin === 'batch' && ! $actor->hasRole('oficial'))
                || ($origin !== 'reprocess' && $v->processing_status === 'ready')) {
                return false;
            }
            $record = DB::table('evidence_texts')->where('version_id', $versionId)->lockForUpdate()->first();
            if ($v->processing_status === 'pending' && $record && $record->updated_at > now()->subMinutes(15)->toDateTimeString()) {
                return false;
            }
            $attempt = ($record->attempt ?? 0) + 1;
            $fields = [
                'source_sha256' => $v->sha256, 'status' => 'pending', 'actor_id' => $actor->id,
                'updated_at' => now(), 'attempt' => $attempt,
            ];
            if (! $record) {
                $fields['created_at'] = now();
            } elseif ($record->source_sha256 !== $v->sha256) {
                $fields += ['pages' => null, 'reviewed_at' => null, 'reviewed_by' => null];
            }
            DB::table('evidence_texts')->updateOrInsert(['version_id' => $versionId], $fields);
            Audit::record('evidence.text.queued', 'document_version', $versionId, [
                'origin' => $origin, 'attempt' => $attempt, 'actor_id' => $actor->id,
            ]);

            DB::afterCommit(function () use ($versionId, $attempt, $origin) {
                $job = new ProcessEvidenceText($versionId, $attempt, $origin);
                try {
                    dispatch($job);
                } catch (Throwable) {
                    $job->failed();
                }
            });

            return true;
        });
    }

    public function review(User $actor, int $versionId, int $revision): void
    {
        DB::transaction(function () use ($actor, $versionId, $revision) {
            $text = DB::table('evidence_texts')->where('version_id', $versionId)->lockForUpdate()->first();
            $v = $this->query->forUser($actor->refresh(), $versionId)->get($versionId);
            abort_unless($v !== null, 404);
            abort_unless($v->can_manage, 403);
            abort_unless($text && $revision > 0 && $v->revision === $revision && $v->pages, 409);
            if (! $v->reviewed) {
                DB::table('evidence_texts')->where('version_id', $versionId)
                    ->update(['reviewed_by' => $actor->id, 'reviewed_at' => now(), 'updated_at' => now()]);
                Audit::record('evidence.text.reviewed', 'document_version', $versionId, ['revision' => $revision]);
            }
        });
    }
}
