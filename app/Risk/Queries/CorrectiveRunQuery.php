<?php

namespace App\Risk\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CorrectiveRunQuery
{
    /**
     * Los riesgos pueden compartir una corrección. Recupera una sola vez sus pruebas,
     * incluso si ya finalizó el período de aplicación del control.
     *
     * @param  array<int, int>  $actionIds  Acciones visibles de los riesgos autorizados.
     * @return array<int, list<array<string, mixed>>>
     */
    public static function forActions(User $actor, array $actionIds): array
    {
        if (! $actionIds) {
            return [];
        }

        $runs = DB::table('corrective_runs as link')
            ->join('actions as a', 'a.id', 'link.action_id')
            ->join('control_measure_runs as r', 'r.id', 'link.run_id')
            ->join('control_measures as m', 'm.id', 'r.measure_id')
            ->join('control_decisions as d', 'd.id', 'r.decision_id')
            ->join('control_scopes as s', 's.id', 'd.scope_id')
            ->join('controls as c', 'c.id', 'd.control_id')
            ->join('document_versions as v', 'v.id', 'r.version_id')
            ->whereIn('a.id', $actionIds)->whereColumn('a.company_id', 's.company_id')
            ->whereColumn('v.company_id', 's.company_id')->where('r.approved', true)
            ->whereJsonContains('r.results', 'fail')->orderByDesc('r.performed_on')->orderByDesc('r.id')
            ->get(['link.action_id', 'r.id', 'r.performed_on', 'r.results', 'r.version_id', 'm.name', 'm.steps',
                'd.control_id', 'c.code', 's.company_id', 's.service', 's.period_from', 's.period_until'])
            ->filter(fn ($run) => Coverage::visibleTo($actor, $run->control_id, $run->company_id));

        $files = DocumentPolicy::permitted($actor, $runs->pluck('version_id'));
        $byAction = [];
        foreach ($runs as $run) {
            $results = json_decode($run->results, true, flags: JSON_THROW_ON_ERROR);
            $steps = json_decode($run->steps, true, flags: JSON_THROW_ON_ERROR);
            $byAction[$run->action_id][] = [
                'id' => $run->id, 'name' => $run->name, 'performed_on' => $run->performed_on,
                'control' => $run->code, 'service' => $run->service,
                'period_from' => $run->period_from, 'period_until' => $run->period_until,
                'steps' => array_values(array_intersect_key($steps, array_filter($results, fn ($result) => $result === 'fail'))),
                'version_id' => isset($files[$run->version_id]) ? $run->version_id : null,
            ];
        }

        return $byAction;
    }
}
