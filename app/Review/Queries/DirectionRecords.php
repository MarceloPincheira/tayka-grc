<?php

namespace App\Review\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Review\Models\ReviewCut;
use App\Review\Policies\ReviewPolicy;
use App\Risk\Policies\AuditReaderPolicy;
use App\Risk\Policies\RiskPolicy;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class DirectionRecords
{
    /** @return list<object> */
    public static function visible(User $actor, RiskPolicy $policy): array
    {
        $dossiers = DB::table('review_dossiers')->where(fn ($q) => $q->where('author_id', $actor->id)->orWhere('reader_id', $actor->id))
            ->when(AuditReaderPolicy::active($actor->id), fn ($q) => $q->where('reader_id', $actor->id)
                ->whereExists(AuditReaderPolicy::admissions()->where('readers.user_id', $actor->id)
                    ->whereColumn('readers.audit_id', 'review_dossiers.audit_id')
                    ->whereRaw('readers.grant_id = COALESCE(review_dossiers.privilege_request_id, 0)')))
            ->get(['id', 'audit_id', 'created_at'])->groupBy('audit_id');

        return DB::table('audits as a')->join('companies as c', 'c.id', 'a.company_id')->orderByDesc('a.id')
            ->get(['a.id', 'a.company_id', 'a.name', 'a.starts_on', 'a.ends_on', 'c.name as company_name', 'c.country'])
            ->filter(fn ($a) => $policy->view($actor, 'audits', $a))->map(function ($a) use ($actor, $dossiers) {
                $a->internal = $actor->allows('view', 'audits', $a->id, $a->company_id, 'direction.view');
                $a->can = [];
                foreach (['snapshot', 'dossier', 'report', 'template', 'checklist', 'minutes', 'agreement', 'close', 'download'] as $operation) {
                    $a->can[$operation] = $a->internal && $actor->allows($operation === 'download' ? 'view' : 'manage', 'audits', $a->id, $a->company_id, "direction.$operation");
                }
                $a->manage = in_array(true, array_diff_key($a->can, ['download' => true]), true);
                $a->dossiers = $dossiers->get($a->id, collect());

                return $a;
            })->filter(fn ($a) => $a->internal || AuditReaderPolicy::grant($actor->id, $a->id) !== null)->values()->all();
    }

    /** @return array<string,mixed> */
    public static function cut(User $actor, object $audit, int $id): array
    {
        return HistoricalReview::read($actor, $audit, ReviewCut::query()->findOrFail($id));
    }

    /** @return array<string,mixed> */
    public static function checklist(User $actor, object $audit, int $id): array
    {
        $list = DB::table('review_lists')->where('audit_id', $audit->id)->where('id', $id)->firstOrFail();
        $template = DB::table('review_templates')->where('company_id', $audit->company_id)->where('id', $list->template)->firstOrFail();
        $answers = DB::table('review_answers')->where('list', $id)->orderByDesc('id')->get();
        $allowed = DocumentPolicy::permitted($actor, $answers->pluck('version_id'));
        foreach ($answers as $answer) {
            $answer->text = decrypt($answer->text);
            if (! isset($allowed[$answer->version_id])) {
                $answer->version_id = null;
            }
        }

        return ['id' => $id, 'name' => $template->name, 'template' => $template->id, 'revision' => $template->revision, 'questions' => decrypt($template->questions), 'answers' => $answers];
    }

    /** @return array<string,mixed> */
    public static function follow(User $actor, object $audit): array
    {
        $minutes = $pending = $closed = [];
        foreach (DB::table('review_minutes as m')->join('review_cuts as c', 'c.id', 'm.cut_id')->where('c.audit_id', $audit->id)->get(['m.*']) as $row) {
            try {
                HistoricalReview::read($actor, $audit, ReviewCut::query()->findOrFail($row->cut_id), true);
            } catch (HttpExceptionInterface) {
                continue;
            }
            $row->details = decrypt($row->details);
            $row->amendments = DB::table('review_amendments')->where('minute', $row->id)->get()->each(function ($item) {
                $item->text = decrypt($item->text);
            });
            $minutes[] = $row;
        }
        $rows = DB::table('review_agreements as g')->join('actions as a', 'a.id', 'g.action')->where('a.company_id', $audit->company_id)->get(['g.*', 'a.progress', 'a.name']);
        foreach ($rows as $row) {
            if (! $actor->allows('view', 'audits', $row->audit_id, $audit->company_id, 'direction.view') || ! $actor->allows('view', 'actions', $row->action, $audit->company_id) || ($row->committee && ! $actor->hasRole('oficial'))) {
                continue;
            }
            if ($row->minute) {
                try {
                    self::requireMinute($actor, $row->audit_id, $row->minute);
                } catch (HttpExceptionInterface) {
                    continue;
                }
            }
            $row->text = decrypt($row->text);
            $row->late = ! $row->closed_at && $row->due_on < today()->toDateString();
            if ($row->closed_at) {
                if (! DocumentPolicy::permitted($actor, collect([$row->version_id]))) {
                    $row->version_id = null;
                }
                $closed[] = $row;
            } else {
                $pending[] = $row;
            }
        }

        return compact('minutes', 'pending', 'closed');
    }

    public static function requireMinute(User $actor, int $auditId, int $minute): void
    {
        $audit = ReviewPolicy::audit($actor, $auditId);
        $cut = DB::table('review_minutes')->where('id', $minute)->value('cut_id');
        HistoricalReview::read($actor, $audit, ReviewCut::query()->findOrFail($cut), true);
    }

    /** @return array<string,mixed> */
    public static function catalog(User $actor, object $audit): array
    {
        $cuts = ReviewCut::query()->where('audit_id', $audit->id)->orderByDesc('id')->get(['id', 'date', 'created_at', 'author_id']);
        $company = $audit->company_id;
        $versions = DocumentPolicy::versions()->whereIn('v.id', json_decode($audit->versions, true))->where('v.company_id', $company)->get()
            ->filter(fn ($v) => DocumentPolicy::download($actor, $v))->map(fn ($v) => DocumentPolicy::summary($v))->values();

        return [
            'frameworks' => DB::table('control_editions')->distinct()->pluck('framework'),
            'cuts' => $cuts, 'versions' => $versions,
            'templates' => DB::table('review_templates')->where('company_id', $company)->get(['id', 'name', 'scope_id', 'framework', 'revision']),
            'lists' => DB::table('review_lists')->where('audit_id', $audit->id)->get(['id', 'template']),
            'reports' => DB::table('review_reports')->whereIn('cut_id', $cuts->pluck('id'))->get(['id', 'template', 'format', 'created_at', 'cut_id']),
            'readers' => $actor->allows('manage', 'audits', $audit->id, $company, 'direction.dossier') ? AuditReaderPolicy::admissions()
                ->when(! $actor->hasRole('oficial'), fn ($q) => $q->where('readers.grant_id', 0))->join('users as u', 'readers.user_id', 'u.id')
                ->where('readers.audit_id', $audit->id)->where('u.active', true)
                ->where(fn ($q) => $q->whereNull('u.expires_at')->orWhere('u.expires_at', '>', now()))
                ->select('u.id', 'u.name')->selectRaw('grant_id > 0 as internal')->get() : [],
            'findings' => DB::table('findings')->where('audit_id', $audit->id)->get(['id', 'name']),
            'actions' => DB::table('actions')->where('company_id', $company)->get(['id', 'name'])->filter(fn ($a) => $actor->allows('view', 'actions', $a->id, $company))->values(),
            'committee' => $actor->hasRole('oficial') ? DB::table('committee_minutes')->whereNotNull('official_at')->get(['id', 'version', 'official_at']) : [],
            'scopes' => DB::table('control_scopes')->where('company_id', $company)->get(['id', 'service', 'period_from', 'period_until']),
        ];
    }
}
