<?php

namespace App\Review\Services;

use App\Compliance\Queries\Coverage;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Review\Policies\ReviewPolicy;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use ZipStream\ZipStream;

final class AuditDossier
{
    /** @param list<int> $versions
     * @return list<array<string,mixed>>
     */
    private static function entries(User $author, object $audit, int $reader, array $versions): array
    {
        abort_unless($author->allows('manage', 'audits', $audit->id, $audit->company_id)
            && $audit->starts_on <= today()->toDateString() && $audit->ends_on >= today()->toDateString()
            && User::find($reader)?->enabled()
            && DB::table('audit_readers')->where(['audit_id' => $audit->id, 'user_id' => $reader])->whereNull('revoked_at')->exists()
            && ! array_diff($versions, json_decode($audit->versions, true)), 403);
        $current = Coverage::valid(today()->toDateString())->whereIn('v.id', $versions)->pluck('v.id')->all();
        abort_if(array_diff($versions, $current) !== [], 403);
        $entries = [];
        foreach ($versions as $id) {
            $v = ReviewPolicy::evidence($author, $audit->company_id, $id);
            $controls = Coverage::decisions()->join('control_support as cs', 'cs.decision_id', 'd.id')->where('cs.version_id', $id)
                ->where('s.company_id', $audit->company_id)->get();
            abort_if($controls->isEmpty(), 403);
            foreach ($controls as $c) {
                abort_unless(Coverage::visibleTo($author, $c->control_id, $c->company_id), 403);
                $entries[] = ['id' => $v->id, 'title' => $v->title, 'number' => $v->number, 'sha256' => $v->sha256, 'framework' => $c->framework, 'edition' => $c->edition, 'code' => $c->code, 'control' => $c->name, 'decision' => $c->id, 'service' => $c->service];
            }
        }

        return $entries;
    }

    /** @param list<int> $versions */
    public static function generate(User $author, object $audit, int $reader, array $versions): int
    {
        abort_unless($author->hasRole('oficial'), 403);
        $index = self::entries($author, $audit, $reader, $versions);
        foreach ($versions as $id) {
            VersionVault::verifiedBytes(ReviewPolicy::evidence($author, $audit->company_id, $id));
        }
        $id = DB::table('review_dossiers')->insertGetId(['author_id' => $author->id, 'created_at' => now(), 'reader_id' => $reader, 'audit_id' => $audit->id, 'entries' => encrypt($index)]);
        Audit::record('expedientes.authorized', 'review_dossier', $id, ['reader_id' => $reader, 'versions' => $versions]);

        return $id;
    }

    /** @return array<string,mixed>|string */
    public static function open(User $actor, object $audit, int $id, bool $download): array|string
    {
        $dossier = DB::table('review_dossiers')->where('audit_id', $audit->id)->where('id', $id)->first();
        abort_unless($dossier && in_array($actor->id, [$dossier->author_id, $dossier->reader_id], true), 403);
        $author = User::findOrFail($dossier->author_id);
        $index = decrypt($dossier->entries);
        $versions = array_values(array_unique(array_column($index, 'id')));
        $fresh = self::entries($author, $audit, $dossier->reader_id, $versions);
        foreach ($index as $entry) {
            abort_unless(collect($fresh)->where('id', $entry['id'])->where('decision', $entry['decision'])->where('sha256', $entry['sha256'])->isNotEmpty(), 403);
        }
        $details = ['id' => $id, 'created_at' => $dossier->created_at, 'index' => $index];
        if (! $download) {
            Audit::record('expedientes.view', 'review_dossier', $id);

            return $details;
        }
        $stream = fopen('php://temp/maxmemory:33554432', 'w+b');
        abort_if(! $stream, 503);
        try {
            $zip = new ZipStream(outputStream: $stream, sendHttpHeaders: false, enableZip64: false);
            $zip->addFile('indice.json', json_encode($details, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $size = 0;
            foreach ($versions as $version) {
                $v = ReviewPolicy::evidence($author, $audit->company_id, $version);
                $size += $v->bytes;
                abort_if($size > 30 * 1024 * 1024, 413);
                $zip->addFile("respaldo-$version-v$v->number", VersionVault::verifiedBytes($v));
            }
            $zip->finish();
            rewind($stream);
            $bytes = stream_get_contents($stream);
            abort_if(! $bytes, 503);
            self::entries($author->refresh(), $audit, $dossier->reader_id, $versions);
            Audit::record('expedientes.download', 'review_dossier', $id);

            return $bytes;
        } finally {
            fclose($stream);
        }
    }
}
