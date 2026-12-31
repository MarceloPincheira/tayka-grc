<?php

namespace App\Review\Actions;

use App\Compliance\Services\ExtractDocumentText;
use App\Compliance\Services\Participants;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Review\Data\ReviewData;
use App\Review\Models\ReviewFile;
use App\Review\Models\ReviewNote;
use App\Review\Policies\ReviewPolicy;
use App\Review\Queries\DocumentImpact;
use App\Review\Queries\DocumentReview;
use App\Review\Services\ReviewAssistant;
use App\Review\Services\StructuredText;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class ReviewDocument
{
    /** @return array<string,mixed> */
    public function execute(User $actor, int $id, ReviewData $data): array
    {
        $op = $data->operation;
        $f = $data->fields;
        if ($op === 'transcribir') {
            $v = ReviewPolicy::version($actor, $id, operation: 'transcribe');
            $file = $f['file_id'] ? ReviewFile::query()->where('version_id', $id)->findOrFail($f['file_id']) : null;
            $result = StructuredText::extract($file->format ?? DocumentReview::format($v), $file?->verified() ?? VersionVault::verifiedBytes($v));
            ReviewPolicy::version($actor->refresh(), $id, operation: 'transcribe');
            Audit::record('review.transcribe', 'document_version', $id, ['file_id' => $f['file_id']]);

            return $result;
        }

        return DB::transaction(function () use ($actor, $id, $op, $f) {
            $operation = match ($op) {
                'programar', 'ratificar' => 'schedule',
                'comentar', 'responder', 'dictamen' => 'review',
                'adjuntar' => 'upload',
                'guardar', 'decidir', 'proponer' => 'update',
                default => 'manage',
            };
            $v = ReviewPolicy::version($actor, $id, true, true, $operation);
            $details = ['author_id' => $actor->id, 'created_at' => now(), 'version_id' => $id];
            $result = [];
            $key = ['version_id' => $id];
            switch ($op) {
                case 'adjuntar':
                    $format = $f['format'];
                    $bytes = $f['file']->get();
                    abort_unless($bytes && match ($format) {
                        'md' => mb_check_encoding($bytes, 'UTF-8'),
                        'pdf' => str_starts_with($bytes, '%PDF-') && $f['file']->getMimeType() === ExtractDocumentText::PDF,
                        'docx' => str_starts_with($bytes, 'PK') && $f['file']->getMimeType() === ExtractDocumentText::DOCX,
                        default => false
                    }, 422);
                    if ($format === 'md') {
                        VersionVault::validateMarkdown($bytes);
                    }
                    abort_if(isset($f['signer']) && ($format !== 'pdf' || $f['origin'] !== 'original'), 422);
                    abort_if($f['origin'] === 'original' && $format === DocumentReview::format($v) && ! isset($f['signer']), 409);
                    $attrs = ['format' => $format, 'origin' => $f['origin']];
                    abort_if(ReviewFile::query()->where($key + $attrs)->exists(), 409);
                    $file = new ReviewFile;
                    $file->forceFill($attrs + $details + ['sha256' => hash('sha256', $bytes), 'content' => $bytes, 'signer' => $f['signer'] ?? null, 'signed_on' => $f['signed_on'] ?? null])->saveOrFail();
                    $result = ['id' => $file->id];
                    break;
                case 'guardar':
                    $draft = DocumentReview::draft($v);
                    abort_unless((int) $f['revision'] === $draft['revision'], 409);
                    $result = $this->save($actor, $id, $draft['revision'], $f['markdown']);
                    break;
                case 'decidir':
                    $note = ReviewNote::query()->where($key)->where('kind', 'proponer')->whereNull('resolved_at')->findOrFail($f['change']);
                    if ($f['accept']) {
                        $draft = DocumentReview::draft($v);
                        $lines = explode("\n", $draft['markdown']);
                        $change = $note->details;
                        abort_unless($change['revision'] === $draft['revision'], 409);
                        $this->check($draft['markdown'], $change);
                        array_splice($lines, $change['line'], 1, ($change['replacement'] ?? '') === '' ? [] : [$change['replacement']]);
                        $result = $this->save($actor, $id, $draft['revision'], implode("\n", $lines));
                    }
                    $note->forceFill(['accepted' => $f['accept'], 'resolved_by' => $actor->id, 'resolved_at' => now()])->saveOrFail();
                    break;
                case 'comentar':
                case 'proponer':
                case 'responder':
                case 'ratificar':
                case 'impacto':
                case 'distribuir':
                    if ($op === 'distribuir') {
                        abort_unless($actor->hasRole('oficial'), 403);
                        $selected = array_map('intval', $f['recipients']);
                        sort($selected);
                        abort_unless($selected === array_column(DocumentReview::recipients($v), 'id'), 409);
                        $f['recipients'] = $selected;
                    }
                    if ($op === 'comentar') {
                        $this->check(DocumentReview::text($v), $f);
                    }
                    if ($op === 'proponer') {
                        $draft = DocumentReview::draft($v);
                        $this->check($draft['markdown'], $f);
                        $f['revision'] = $draft['revision'];
                    }
                    if ($op === 'responder') {
                        $note = ReviewNote::query()->where($key)->where('kind', 'comentar')->whereNull('resolved_at')->findOrFail($f['thread']);
                        if ($f['resolve']) {
                            $note->forceFill(['resolved_at' => now(), 'resolved_by' => $actor->id])->saveOrFail();
                        }
                    }
                    if ($op === 'impacto') {
                        $owner = Participants::eligible()->findOrFail($f['owner_id']);
                        abort_unless(isset(DocumentImpact::references($actor, $v)[$f['ref']]) && isset(DocumentImpact::references($owner, $v)[$f['ref']]), 403);
                    }
                    if ($op === 'ratificar') {
                        $schedule = DB::table('review_schedules')->where($key)->firstOrFail();
                        abort_unless($schedule->owner_id === $actor->id, 403);
                        $f['due_on'] = $schedule->due_on;
                        DB::table('review_schedules')->where($key)->update(['due_on' => today()->addDays($schedule->days)]);
                    }
                    $note = new ReviewNote;
                    $note->forceFill($details + ['kind' => $op, 'thread' => $f['thread'] ?? null, 'details' => $f])->saveOrFail();
                    $result = ['id' => $note->id];
                    break;
                case 'programar':
                    $owner = Participants::eligible()->findOrFail($f['owner_id']);
                    ReviewPolicy::version($owner, $id, operation: 'schedule');
                    DB::table('review_schedules')->updateOrInsert($key, ['owner_id' => $owner->id, 'due_on' => $f['due_on'], 'days' => $f['days']]);
                    break;
                case 'regla':
                    abort_unless($actor->hasRole('oficial'), 403);
                    DB::table('review_rules')->updateOrInsert(['company_id' => $v->company_id, 'kind' => $v->kind], ['count' => $f['count'], 'independent' => $f['independent']]);
                    break;
                case 'dictamen':
                    ReviewAssistant::decide($actor, 'revision', $id, $f);
                    break;
                default:abort(404);
            }
            Audit::record('review.'.$op, 'document_version', $id, $result);

            return $result;
        });
    }

    /** @param array<string,mixed> $f */
    private function check(string $text, array $f): void
    {
        abort_unless((explode("\n", $text)[$f['line']] ?? null) === $f['fragment'], 409);
    }

    /** @return array{revision:int,saved_at:string} */
    private function save(User $actor, int $id, int $revision, string $text): array
    {
        VersionVault::validateMarkdown($text);
        $saved = ['revision' => $revision + 1, 'saved_at' => now()->toDateTimeString()];
        DB::table('review_drafts')->updateOrInsert(['version_id' => $id], $saved + ['markdown' => encrypt($text), 'author_id' => $actor->id]);

        return $saved;
    }
}
