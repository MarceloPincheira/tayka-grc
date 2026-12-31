<?php

namespace App\Compliance\Jobs;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\EvidenceTextQuery;
use App\Compliance\Services\ExtractEvidenceText;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProcessEvidenceText implements ShouldQueue
{
    use Queueable;

    public int $timeout = 55;

    public int $tries = 2;

    public function __construct(
        public int $versionId,
        public int $attempt,
        public string $origin,
    ) {}

    private function pending(): Builder
    {
        return DB::table('evidence_texts')->where('version_id', $this->versionId)
            ->where('attempt', $this->attempt)->where('status', 'pending');
    }

    private function authorized(EvidenceTextQuery $query, object $record): bool
    {
        $actor = User::find($record->actor_id);
        $v = $actor ? $query->forUser($actor, $this->versionId)->get($this->versionId) : null;

        return $actor && $v && hash_equals($record->source_sha256, $v->sha256) && match ($this->origin) {
            'upload' => EvidencePolicy::submit($actor, DB::table('evidence_requests')->where('id', $v->request_id)->firstOrFail()),
            'batch' => $actor->hasRole('oficial'),
            'reprocess' => $v->can_manage,
            default => false,
        };
    }

    public function handle(EvidenceTextQuery $query): void
    {
        $record = $this->pending()->first();
        if (! $record) {
            return;
        }
        if (! $this->authorized($query, $record)) {
            $this->failed();

            return;
        }
        $v = DocumentPolicy::versions()->where('v.id', $this->versionId)->where('v.sha256', $record->source_sha256)->first();
        if (! $v) {
            $this->failed();

            return;
        }
        // La conversión se ejecuta sin bloquear la base ni serializar bytes o texto en la cola.
        try {
            $bytes = VersionVault::verifiedBytes($v);
            $pages = app(ExtractEvidenceText::class)->extract($v->mime, $bytes);
            $encrypted = Crypt::encryptString(json_encode($pages, JSON_THROW_ON_ERROR));
        } catch (Throwable) {
            $this->failed();

            return;
        }

        DB::transaction(function () use ($query, $encrypted) {
            $record = $this->pending()->lockForUpdate()->first();
            if (! $record) {
                return;
            }
            if (! $this->authorized($query, $record)) {
                $this->failed();

                return;
            }

            $this->pending()->update([
                'status' => 'ready', 'revision' => $record->revision + 1, 'pages' => $encrypted,
                'reviewed_by' => null, 'reviewed_at' => null, 'updated_at' => now(),
            ]);
            Audit::record('evidence.text.ready', 'document_version', $this->versionId, [
                'actor_id' => $record->actor_id, 'attempt' => $this->attempt, 'revision' => $record->revision + 1,
            ]);
        });
    }

    public function failed(): void
    {
        DB::transaction(function () {
            if ($this->pending()->update(['status' => 'failed', 'updated_at' => now()])) {
                Audit::record('evidence.text.failed', 'document_version', $this->versionId, ['attempt' => $this->attempt]);
            }
        });
    }
}
