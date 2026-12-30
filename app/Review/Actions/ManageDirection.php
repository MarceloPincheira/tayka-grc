<?php

namespace App\Review\Actions;

use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Review\Data\ReviewData;
use App\Review\Models\ReviewCut;
use App\Review\Models\ReviewSuggestion;
use App\Review\Policies\ReviewPolicy;
use App\Review\Queries\DirectionRecords;
use App\Review\Queries\HistoricalReview;
use App\Review\Services\AuditDossier;
use App\Review\Services\ReviewAssistant;
use App\Review\Services\ReviewReport;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class ManageDirection
{
    /** @return array<string,mixed> */
    public function execute(User $actor, int $auditId, ReviewData $data): array
    {
        return DB::transaction(function () use ($actor, $auditId, $data) {
            $op = $data->operation;
            $f = $data->fields;
            $permission = match ($op) {
                'cortes' => 'direction.snapshot',
                'expedientes' => 'direction.dossier',
                'informes', 'indicadores', 'dictamen' => 'direction.report',
                'plantillas' => 'direction.template',
                'listas', 'respuestas' => 'direction.checklist',
                'actas', 'enmiendas' => 'direction.minutes',
                'acuerdos' => 'direction.agreement',
                'cerrar' => 'direction.close',
                default => abort(404),
            };
            $audit = ReviewPolicy::audit($actor, $auditId, true, false, $permission);
            $company = $audit->company_id;
            $author = ['author_id' => $actor->id, 'created_at' => now()];
            $key = ['audit_id' => $auditId];
            $result = [];
            switch ($op) {
                case 'cortes':
                    $cut = new ReviewCut;
                    $cut->forceFill($author + $key + ['date' => $f['date'], 'snapshot' => HistoricalReview::capture($actor, $audit, $f)])->saveOrFail();
                    $id = $cut->id;
                    break;
                case 'expedientes':
                    $id = AuditDossier::generate($actor, $audit, $f['reader_id'], array_map('intval', $f['versions']));
                    break;
                case 'informes':
                    $id = ReviewReport::issue($actor, $audit, $f['cut'], $f['template'], $f['format'], $f['conclusions'] ?? []);
                    break;
                case 'plantillas':
                    DB::table('control_scopes')->where('company_id', $company)->lockForUpdate()->where('id', $f['scope_id'])->firstOrFail();
                    $scope = ['scope_id' => $f['scope_id'], 'framework' => $f['framework'], 'name' => $f['name'], 'company_id' => $company];
                    $revision = 1 + (int) DB::table('review_templates')->where($scope)->max('revision');
                    $id = DB::table('review_templates')->insertGetId($author + $scope + ['revision' => $revision, 'questions' => encrypt($f['questions'])]);
                    $result = ['revision' => $revision];
                    break;
                case 'listas':
                    $template = DB::table('review_templates')->where('company_id', $company)->where('id', $f['template'])->firstOrFail();
                    $id = DB::table('review_lists')->insertGetId($author + $key + ['template' => $template->id]);
                    break;
                case 'respuestas':
                    $list = DirectionRecords::checklist($actor, $audit, $f['list']);
                    abort_unless(isset($list['questions'][$f['point']]), 422);
                    if (isset($f['version_id'])) {
                        ReviewPolicy::evidence($actor, $company, $f['version_id']);
                    }
                    if (isset($f['finding_id'])) {
                        DB::table('findings')->where($key)->where('id', $f['finding_id'])->firstOrFail();
                    }
                    $id = DB::table('review_answers')->insertGetId($author + ['list' => $list['id'], 'point' => $f['point'], 'text' => encrypt($f['text']), 'result' => $f['result'], 'version_id' => $f['version_id'] ?? null, 'finding_id' => $f['finding_id'] ?? null]);
                    break;
                case 'actas':
                    HistoricalReview::read($actor, $audit, ReviewCut::query()->findOrFail($f['cut']), true);
                    $f['previous'] = array_column(DirectionRecords::follow($actor, $audit)['pending'], 'id');
                    $id = DB::table('review_minutes')->insertGetId($author + ['cut_id' => $f['cut'], 'details' => encrypt($f)]);
                    break;
                case 'enmiendas':
                case 'acuerdos':
                    if (isset($f['minute'])) {
                        $minute = DB::table('review_minutes')->where('id', $f['minute'])->firstOrFail();
                        HistoricalReview::read($actor, $audit, ReviewCut::query()->findOrFail($minute->cut_id), true);
                    } else {
                        abort_unless($actor->hasRole('oficial') && DB::table('committee_minutes')->whereNotNull('official_at')->where('id', $f['committee'])->exists(), 403);
                    }
                    $fields = $author + ['minute' => $f['minute'] ?? null, 'text' => encrypt($f['text'])];
                    if ($op === 'enmiendas') {
                        $id = DB::table('review_amendments')->insertGetId($fields);
                        break;
                    }
                    $action = DB::table('actions')->where('company_id', $company)->lockForUpdate()->where('id', $f['action'])->firstOrFail();
                    abort_unless($actor->allows('view', 'actions', $action->id, $company), 403);
                    $origin = ['committee' => $f['committee'] ?? null, 'minute' => $fields['minute'], 'action' => $action->id];
                    abort_if(DB::table('review_agreements')->where($origin)->exists(), 409);
                    $id = DB::table('review_agreements')->insertGetId($fields + $key + $origin + ['owner_id' => $action->owner_id, 'owner_position_id' => $action->owner_position_id, 'due_on' => $action->due_on]);
                    break;
                case 'cerrar':
                    $agreement = DB::table('review_agreements')->where($key)->whereNull('closed_at')->lockForUpdate()->where('id', $f['id'])->firstOrFail();
                    if ($agreement->minute) {
                        DirectionRecords::requireMinute($actor, $audit->id, $agreement->minute);
                    }
                    abort_if($agreement->committee && ! $actor->hasRole('oficial'), 403);
                    $action = DB::table('actions')->where('company_id', $company)->lockForUpdate()->where('id', $agreement->action)->firstOrFail();
                    abort_unless($actor->allows('view', 'actions', $action->id, $company), 403);
                    $v = ReviewPolicy::evidence($actor, $company, $f['version_id']);
                    abort_unless($action->progress === 100 && in_array($v->id, json_decode($action->versions, true), true) && Coverage::valid(today()->toDateString())->where('v.id', $v->id)->exists(), 422);
                    $id = $agreement->id;
                    DB::table('review_agreements')->where('id', $id)->update(['version_id' => $v->id, 'closed_at' => now()]);
                    break;
                case 'indicadores':
                    $id = $actor->id;
                    DB::table('review_metrics')->updateOrInsert(['company_id' => $company, 'user_id' => $id], ['metrics' => json_encode($f['metrics'], JSON_THROW_ON_ERROR)]);
                    break;
                case 'dictamen':
                    $id = $f['id'];
                    $suggestion = ReviewSuggestion::query()->where('type', 'corte')->where('user_id', $actor->id)->findOrFail($id);
                    HistoricalReview::read($actor, $audit, ReviewCut::query()->findOrFail($suggestion->target), true);
                    ReviewAssistant::decide($actor, 'corte', $suggestion->target, $f);
                    break;
                default:abort(404);
            }
            Audit::record($op.'.recorded', 'audits', $auditId, ['id' => $id]);

            return ['id' => $id] + $result;
        });
    }
}
