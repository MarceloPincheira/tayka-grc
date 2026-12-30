<?php

namespace App\Review\Queries;

use App\Compliance\Models\DocumentIssue;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\ExtractDocumentText;
use App\Compliance\Services\Participants;
use App\Compliance\Services\VersionVault;
use App\Identity\Models\Company;
use App\Models\User;
use App\Review\Models\ReviewFile;
use App\Review\Models\ReviewNote;
use App\Review\Services\ReviewAssistant;
use App\Review\Services\StructuredText;
use App\Support\Services\Audit;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

final class DocumentReview
{
    /** @return array{string,string} */
    public static function download(object $v, string $kind, int $file): array
    {
        $id = $v->id;
        if ($kind === 'archivos') {
            $item = ReviewFile::query()->where('version_id', $id)->findOrFail($file);
            $bytes = $item->verified();
        } else {
            $item = DocumentIssue::query()->where('version_id', $id)->findOrFail($file);
            try {
                $bytes = $item->verifiedBytes($v->sha256);
            } catch (DecryptException|UnexpectedValueException) {
                Audit::record('review.damaged', 'document_issue', $file);
                abort(409, 'No se pudo comprobar la integridad del archivo emitido.');
            }
        }

        return [$bytes, $item->format];
    }

    public static function format(object $v): string
    {
        return match ($v->mime) {
            ExtractDocumentText::DOCX => 'docx',ExtractDocumentText::PDF => 'pdf',VersionVault::MARKDOWN,'text/plain' => 'md',default => 'other'
        };
    }

    public static function text(object $v): string
    {
        if (self::format($v) === 'md' && $v->bytes <= VersionVault::MAX_TEXT_BYTES) {
            $text = VersionVault::verifiedBytes($v);
            if (mb_check_encoding($text, 'UTF-8')) {
                return $text;
            }
        }
        if (in_array(self::format($v), ['pdf', 'docx'], true)) {
            return StructuredText::extract(self::format($v), VersionVault::verifiedBytes($v))['text'];
        }

        return '';
    }

    /** @return array<string,mixed> */
    public static function draft(object $v, ?string $source = null): array
    {
        $draft = DB::table('review_drafts')->where('version_id', $v->id)->first();
        if (! $draft) {
            return ['revision' => 0, 'markdown' => $source ?? self::text($v), 'saved_at' => null];
        }
        $draft->markdown = decrypt($draft->markdown);

        return (array) $draft;
    }

    /** @return list<array{id:int,name:string,due:?string}> */
    public static function recipients(object $v): array
    {
        if (! $v->confirmation || ! in_array($v->kind, DocumentPolicy::READING_KINDS, true) || ! ($v->area_id || $v->position_id || $v->target_company_id)) {
            return [];
        }
        $current = DocumentPolicy::current()->where('v.id', $v->id)->exists();
        $members = DocumentPolicy::targetMemberships($v->area_id || $v->position_id)
            ->when($v->area_id, fn ($q) => $q->where('area_id', $v->area_id))
            ->when($v->position_id, fn ($q) => $q->where('position_id', $v->position_id))
            ->when($v->target_company_id, fn ($q) => $q->where('company_id', $v->target_company_id))->select('person_id');
        $recipients = [];
        foreach (Participants::eligible()->whereIn('person_id', $members)->with('roles')->lazyById() as $user) {
            $grant = DocumentPolicy::granted($user, $v);
            if ($grant && ($deadline = DocumentPolicy::deadline($user, $v, $grant))) {
                $recipients[] = ['id' => $user->id, 'name' => $user->name, 'due' => $current ? $deadline : null];
            }
        }

        return $recipients;
    }

    /** @return array<string,mixed> */
    public static function details(User $actor, object $v): array
    {
        $notes = ReviewNote::query()->where('version_id', $v->id)->orderBy('id')->get();
        $files = ReviewFile::query()->where('version_id', $v->id)->orderBy('id')->get(['id', 'format', 'origin', 'sha256', 'signer', 'signed_on', 'author_id', 'created_at'])->toArray();
        array_unshift($files, ['id' => 0, 'format' => self::format($v), 'origin' => 'source', 'created_at' => $v->created_at, 'author_id' => $v->author_id, 'sha256' => $v->sha256]);
        $manage = DocumentPolicy::manage($actor, $v);
        $text = self::text($v);

        return [
            ...self::approvals($actor, $v, $notes),
            'version' => DocumentPolicy::summary($v) + ['organization_wide' => $v->organization_wide], 'files' => $files, 'text' => $text,
            'issues' => DocumentIssue::query()->where('version_id', $v->id)->get(['id', 'format', 'issued_by', 'issued_at', 'sha256'])->map(fn ($i) => $i->only(['id', 'format', 'issued_by', 'issued_at', 'sha256'])),
            'draft' => $manage ? self::draft($v, $text) : null,
            'threads' => $notes->where('kind', 'comentar')->map(fn ($n) => $n->present() + ['replies' => $notes->where('thread', $n->id)->map(fn ($r) => $r->present())->values()])->values(),
            'changes' => $manage ? $notes->where('kind', 'proponer')->map(fn ($n) => $n->present())->values() : [],
            'suggestions' => ReviewAssistant::visible($actor, 'revision', $v->id),
        ];
    }

    /**
     * @param  Collection<int, ReviewNote>|null  $notes
     * @return array<string,mixed>
     */
    public static function approvals(User $actor, object $v, ?Collection $notes = null): array
    {
        $manage = DocumentPolicy::manage($actor, $v);
        $schedule = DocumentPolicy::manage($actor, $v, 'schedule');
        $links = DocumentImpact::references($actor, $v);
        $notes ??= ReviewNote::query()->where('version_id', $v->id)
            ->whereIn('kind', ['distribuir', 'ratificar', 'impacto'])->orderBy('id')->get();

        return [
            'manage' => $manage,
            'can_schedule' => $schedule,
            'recipients' => $actor->hasRole('oficial') ? self::recipients($v) : [],
            'confirmedRecipients' => $actor->hasRole('oficial') ? ($notes->where('kind', 'distribuir')->last()?->details['recipients'] ?? []) : [],
            'rule' => DB::table('review_rules')->where(['company_id' => $v->company_id, 'kind' => $v->kind])->first(['count', 'independent']),
            ...($manage && $actor->hasRole('oficial') ? ['rule_company' => Company::query()->whereKey($v->company_id)->value('name')] : []),
            'votes' => DB::table('review_votes')->where('version_id', $v->id)->get(['user_id', 'created_at', 'required']),
            'schedule' => DB::table('review_schedules')->where('version_id', $v->id)->first(),
            'reviews' => $notes->where('kind', 'ratificar')->map(fn ($n) => $n->present())->values(),
            'references' => $links, 'impacts' => $notes->where('kind', 'impacto')->filter(fn ($n) => isset($links[$n->details['ref']]))->map(fn ($n) => $n->present())->values(),
            'owners' => $schedule ? Participants::eligible()->get()->filter(fn ($u) => DocumentPolicy::manage($u, $v, 'schedule'))->map->only(['id', 'name'])->values() : [],
        ];
    }
}
