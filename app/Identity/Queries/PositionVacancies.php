<?php

namespace App\Identity\Queries;

use App\Identity\Models\Position;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class PositionVacancies
{
    /**
     * Pares de empresa y cargo en uso, sin duplicar por la cantidad de registros afectados.
     *
     * @return Collection<int, \stdClass>
     */
    public static function get(): Collection
    {
        $roles = DB::table('assets')->select('company_id', 'custodian_position_id as position_id')
            ->unionAll(DB::table('processes')->select('company_id', 'custodian_position_id'));
        foreach (['assets', 'services', 'processes', 'risks', 'contracts', 'supplier_services', 'actions', 'evidence_requests'] as $table) {
            $roles->unionAll(DB::table($table)->select('company_id', 'owner_position_id')
                ->when($table === 'actions', fn ($q) => $q->where('progress', '<', 100))
                ->when(in_array($table, ['contracts', 'supplier_services'], true), fn ($q) => $q->where(fn ($c) => $c->whereNull('ends_on')->orWhere('ends_on', '>=', today())))
                ->when($table === 'evidence_requests', fn ($q) => $q->where('status', '<>', 'approved')));
        }

        $decisions = DB::table('control_decisions as d')->join('control_scopes as s', 's.id', 'd.scope_id')
            ->where('s.period_until', '>=', today());
        $roles->unionAll((clone $decisions)->select('s.company_id', 'd.owner_position_id'));
        $roles->unionAll((clone $decisions)->join('control_measure_decisions as link', 'link.decision_id', 'd.id')
            ->join('control_measures as measure', 'measure.id', 'link.measure_id')
            ->where('d.applicable', true)->where('s.period_from', '<=', today())
            ->select('s.company_id', 'measure.owner_position_id'));
        $roles->unionAll((clone $decisions)->join('control_assessments as m', 'm.decision_id', 'd.id')
            ->whereIn('m.id', DB::table('control_assessments')->selectRaw('max(id)')->groupBy('decision_id'))
            ->select('s.company_id', 'm.owner_position_id'));
        $roles->unionAll((clone $decisions)->join('legal_obligations as l', 'l.decision_id', 'd.id')
            ->where('l.valid_until', '>=', today())->select('s.company_id', 'l.owner_position_id'));
        $roles->unionAll(Position::scheduledResponsibilities());

        $answers = DB::table('diligence_answers as a')->join('diligence_questionnaires as q', 'q.id', 'a.questionnaire_id');
        $roles->unionAll((clone $answers)->whereNull('a.answered_at')->whereNull('q.reviewed_at')->select('q.company_id', 'a.owner_position_id'));
        $roles->unionAll($answers->join('diligence_library as l', 'l.answer_id', 'a.id')->whereNull('l.invalidated_at')
            ->select('q.company_id', 'l.owner_position_id'));

        // Las fichas de cliente y proveedor son corporativas. No se les infiere una filial.
        $roles->unionAll(DB::table('raci as r')->whereNull('r.ends_at')
            ->leftJoin('assets as asset', fn ($join) => $join->on('asset.id', 'r.resource_id')->where('r.type', 'assets'))
            ->leftJoin('processes as process', fn ($join) => $join->on('process.id', 'r.resource_id')->where('r.type', 'processes'))
            ->selectRaw('coalesce(asset.company_id, process.company_id) as company_id, unnest(array[r.responsible_position_id,r.accountable_position_id,r.consulted_position_id,r.informed_position_id])'));

        return DB::query()->fromSub($roles, 'used')->join('positions as pos', 'pos.id', 'used.position_id')
            ->leftJoin('companies as c', 'c.id', 'used.company_id')
            ->whereNotExists(Position::current()->whereColumn('a.position_id', 'used.position_id')
                ->where(fn ($q) => $q->whereNull('used.company_id')->orWhereColumn('a.company_id', 'used.company_id')))
            ->distinct()->orderBy('c.name')->orderBy('pos.name')
            ->get(['used.company_id', 'used.position_id', 'c.name as company', 'pos.name as position']);
    }
}
