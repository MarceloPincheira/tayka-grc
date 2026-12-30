<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\ExternalReadingData;
use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordDocumentReading
{
    public function confirm(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $version = DocumentPolicy::current()->where('v.id', $id)->lockForUpdate()->firstOrFail();
            $grant = DocumentPolicy::granted($actor, $version);
            abort_unless($grant && DocumentPolicy::deadline($actor, $version, $grant), 403);

            $this->record($actor, $id, [
                'user_id' => $actor->id,
                'person_id' => $actor->person_id,
                'read_on' => today()->toDateString(),
            ]);
        });
    }

    /** @param Closure(): ExternalReadingData $validate */
    public function external(User $actor, int $id, Closure $validate): void
    {
        DB::transaction(function () use ($actor, $id, $validate) {
            $version = DocumentPolicy::versions()
                ->where('v.id', $id)
                ->whereIn('doc.kind', DocumentPolicy::READING_KINDS)
                ->whereNotNull('v.published_at')
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($actor->allows('manage', 'document', $version->document_id, $version->company_id, 'document.external_reading'), 403);

            $reading = $validate();
            $this->requireActiveVersion($version, $reading->read_on);
            $this->record($actor, $id, $reading->toArray());
        });
    }

    private function requireActiveVersion(object $version, string $readOn): void
    {
        $firstDay = max(substr($version->published_at, 0, 10), $version->valid_from);
        $obsolete = $version->obsolete_at && $readOn >= substr($version->obsolete_at, 0, 10);

        if ($version->damaged_at || $obsolete || $readOn < $firstDay || DocumentPolicy::expiredOn($version, $readOn)) {
            throw ValidationException::withMessages([
                'read_on' => 'La versión debía estar publicada y vigente al leerla.',
            ]);
        }
    }

    /** @param array{user_id?: int, person_id: ?int, proof?: string, read_on: string} $reading */
    private function record(User $actor, int $id, array $reading): void
    {
        $inserted = DB::table('document_readings')->insertOrIgnore($reading + [
            'version_id' => $id,
            'author_id' => $actor->id,
            'created_at' => now(),
        ]);

        if (! $inserted) {
            throw ValidationException::withMessages(['read_on' => 'Esta lectura ya quedó registrada.']);
        }

        Audit::record('document.read', 'document_version', $id, [
            'person_id' => $reading['person_id'],
            'read_on' => $reading['read_on'],
        ]);
    }
}
