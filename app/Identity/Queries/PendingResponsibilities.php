<?php

namespace App\Identity\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PendingResponsibilities
{
    /**
     * Las responsabilidades anteriores al uso de cargos requieren revisión aun si la cuenta sigue activa.
     * Solo las entregas pendientes necesitan identificar al remitente inactivo.
     *
     * @param  Collection<int, int>  $inactiveUsers
     * @return Collection<int, stdClass>
     */
    public function get(Collection $inactiveUsers): Collection
    {
        $pending = DB::table('actions')
            ->whereNotNull('owner_id')
            ->where('progress', '<', 100)
            ->selectRaw("id, owner_id, name, due_on, 'Acción' AS kind");

        $sources = [
            ...$this->compliance(),
            ...$this->thirdParties($inactiveUsers),
            ...$this->inventory(),
        ];
        foreach ($sources as $source) {
            $pending->unionAll($source);
        }

        return $pending->orderBy('due_on')->orderBy('kind')->orderBy('id')->get()
            ->each(function (stdClass $row) {
                if ($row->kind !== 'Entrega pendiente') {
                    $row->owner_id = null;
                }
            });
    }

    /** @return list<Builder> */
    private function compliance(): array
    {
        return [
            DB::table('evidence_requests')
                ->whereNotNull('owner_id')
                ->where('status', '<>', 'approved')
                ->selectRaw("id, owner_id, title, due_on, 'Evidencia' AS kind"),
            DB::table('evidence_schedules')
                ->whereNotNull('owner_id')
                ->whereNotNull('next_start')
                ->selectRaw("id, owner_id, title, next_start, 'Solicitud periódica' AS kind"),
            DB::table('risks')
                ->whereNotNull('owner_id')
                ->selectRaw("id, owner_id, name, NULL, 'Riesgo' AS kind"),
            $this->latestAssessments(),
            DB::table('legal_obligations')
                ->whereNull('withdrawn_at')
                ->whereNotNull('owner_id')
                ->where('valid_until', '>=', today())
                ->selectRaw("id, owner_id, regulation, valid_until, 'Obligación legal' AS kind"),
            $this->applicability(),
        ];
    }

    private function latestAssessments(): Builder
    {
        $unassignedDecisions = DB::table('control_decisions as decision')
            ->join('control_scopes as scope', 'scope.id', 'decision.scope_id')
            ->whereNull('decision.owner_position_id')
            ->where('scope.period_until', '>=', today())
            ->select('decision.id');
        $latest = DB::table('control_assessments')->selectRaw('max(id)')->groupBy('decision_id');

        return DB::table('control_assessments')
            ->whereNotNull('owner_id')
            ->whereIn('decision_id', $unassignedDecisions)
            ->whereIn('id', $latest)
            ->selectRaw("id, owner_id, measure, NULL, 'Control' AS kind");
    }

    private function applicability(): Builder
    {
        $activeScopes = DB::table('control_scopes')->where('period_until', '>=', today())->select('id');
        $assigned = DB::table('control_assessments')
            ->whereColumn('decision_id', 'control_decisions.id')
            ->whereNotNull('owner_position_id');

        return DB::table('control_decisions')
            ->whereNotNull('owner_id')
            ->whereIn('scope_id', $activeScopes)
            ->whereNotExists($assigned)
            ->selectRaw("id, owner_id, justification, review_on, 'Aplicabilidad' AS kind");
    }

    /**
     * @param  Collection<int, int>  $inactiveUsers
     * @return list<Builder>
     */
    private function thirdParties(Collection $inactiveUsers): array
    {
        return [
            DB::table('contracts')
                ->whereNotNull('owner_id')
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', today()))
                ->selectRaw("id, owner_id, service, ends_on, 'Contrato' AS kind"),
            DB::table('diligence_answers as a')
                ->join('diligence_questionnaires as q', 'q.id', 'a.questionnaire_id')
                ->whereNotNull('a.owner_id')
                ->whereNull('q.reviewed_at')
                ->whereNull('a.answered_at')
                ->selectRaw("a.id, a.owner_id, concat(q.title, ' · ', a.code), a.due_on, 'Pregunta' AS kind"),
            DB::table('diligence_library as l')
                ->join('diligence_answers as a', 'a.id', 'l.answer_id')
                ->whereNotNull('l.owner_id')
                ->whereNull('l.invalidated_at')
                ->selectRaw("l.id, l.owner_id, a.code, NULL, 'Biblioteca' AS kind"),
            DB::table('diligence_packages')
                ->whereIn('sender_id', $inactiveUsers)
                ->whereNull('sent_at')
                ->selectRaw("id, sender_id, recipient, NULL, 'Entrega pendiente' AS kind"),
        ];
    }

    /** @return list<Builder> */
    private function inventory(): array
    {
        $sources = [];
        foreach (['assets' => 'Activo', 'services' => 'Servicio', 'processes' => 'Proceso'] as $table => $label) {
            $sources[] = DB::table($table)
                ->whereNotNull('owner_id')
                ->selectRaw('id, owner_id, name, NULL, ? AS kind', [$label]);
        }
        $sources[] = DB::table('assets')
            ->whereNotNull('custodian_id')
            ->selectRaw("id, custodian_id, name, NULL, 'Custodia' AS kind");
        $sources[] = DB::table('raci')
            ->whereNull('ends_at')
            ->whereNotNull('responsible_id')
            ->selectRaw("id, NULL, activity, NULL, 'RACI' AS kind");

        return $sources;
    }
}
