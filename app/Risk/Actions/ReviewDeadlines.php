<?php

namespace App\Risk\Actions;

use App\Risk\Models\Topic;
use App\Risk\Queries\RiskQuery;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Support\Facades\DB;

final class ReviewDeadlines
{
    public function run(): void
    {
        Topic::where('status', 'votacion')->where('deadline', '<=', now())->eachById(function (Topic $topic) {
            DB::transaction(fn () => Committee::resolve(Topic::lockForUpdate()->findOrFail($topic->id)));
        });
        DB::table('risk_decisions')->where('status', 'vigente')->eachById(function (object $decision) {
            DB::transaction(function () use ($decision) {
                $day = today()->toDateString();
                $soon = today()->addDays(7)->toDateString();
                foreach (['review_on' => 'Revisar', 'expires_on' => 'Vencimiento de'] as $key => $text) {
                    if ($decision->$key && $soon >= $decision->$key) {
                        Committee::informOfficers("decision.$key.$decision->id", "$text decisión #$decision->id · {$decision->$key}", "/riesgos?id=$decision->risk_id");
                    }
                }
                if ($decision->expires_on && $decision->expires_on < $day) {
                    if (DB::table('risk_decisions')->where(['id' => $decision->id, 'status' => 'vigente'])->update(['status' => 'vencida', 'updated_at' => now()])) {
                        Audit::record('riesgo.vencida', 'risk_decisions', $decision->id);
                    }

                    return;
                }
                $state = RiskQuery::snapshot($decision->risk_id);
                if ($state['pending']) {
                    Committee::informOfficers("decision.respaldo.$decision->id.".$state['residual']['id'],
                        "Falta verificación de un control del riesgo #$decision->risk_id. Revisa las condiciones de la decisión #$decision->id.",
                        "/riesgos?id=$decision->risk_id");
                }
            });
        });
        DB::table('substitutions')->whereNotNull('approved_at')->whereNull('reported_at')
            ->where(fn ($q) => $q->where('ends_at', '<=', now())->orWhereNotNull('revoked_at'))
            ->eachById(fn (object $row) => DB::transaction(fn () => $this->report($row->id)));
    }

    private function report(int $id): void
    {
        $sub = DB::table('substitutions')->where('id', $id)->whereNull('reported_at')->lockForUpdate()->first();
        if (! $sub) {
            return;
        }
        $start = max($sub->starts_at, $sub->approved_at);
        $end = min($sub->ends_at, $sub->revoked_at ?? $sub->ends_at);
        $types = [
            'actions' => ['actions'], 'incidents' => ['incidents'], 'audits' => ['audits', 'findings'],
            'risks' => ['risks', 'risk_decisions', 'risk_assessments'],
            'evidence' => ['evidence_request', 'evidence_event', 'document_version'],
        ];
        /** @var list<string> $permissions */
        $permissions = json_decode($sub->permissions, true);
        $scope = collect($permissions)->flatMap(fn ($key) => $types[$key] ?? []);
        $events = DB::table('audit_events')->where('user_id', $sub->delegate_id)
            ->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->whereIn('object_type', $scope)->where('result', 'ok')
            ->where(fn ($q) => $q->where('object_type', '!=', 'document_version')->orWhere('event', 'like', 'evidence.%'))
            ->orderBy('id')->get(['object_type', 'object_id', 'event', 'created_at']);
        $actions = $events->where('object_type', 'actions')->pluck('object_id')->filter(fn ($value) => is_numeric($value));
        $pending = RiskQuery::actions()->whereIn('actions.id', $actions)->where('progress', '<', 100)->get();
        $report = ['id' => $id, 'delegate_id' => $sub->delegate_id, 'from' => $start, 'until' => $end, 'events' => $events, 'pending' => $pending];
        DB::table('substitutions')->where('id', $id)->update(['reported_at' => now(), 'report' => json_encode($report, JSON_THROW_ON_ERROR)]);
        Audit::record('suplencia.informe', 'substitutions', $id);
        Inbox::send($sub->holder_id, "suplencia.$id", "Suplencia #$id finalizada. Informe de acciones, decisiones y pendientes disponible.", '/comite#informes');
    }
}
