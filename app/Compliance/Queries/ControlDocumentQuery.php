<?php

namespace App\Compliance\Queries;

use App\Compliance\Data\ControlFiltersData;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class ControlDocumentQuery
{
    /** @return Collection<int, stdClass> */
    public static function legalCells(User $actor, ControlFiltersData $filters, string $today): Collection
    {
        $scope = $filters->toArray();
        $cells = Coverage::onDate($filters->cutoff($today))
            ->when($filters->company(), fn ($q, $id) => $q->where('s.company_id', $id))
            ->when($scope['country'] ?? null, fn ($q, $country) => $q->where('c.country', $country))
            ->when($scope['control_id'] ?? null, fn ($q, $id) => $q->where('d.control_id', $id))
            ->when($scope['scope_id'] ?? null, fn ($q, $id) => $q->where('d.scope_id', $id));
        if (! $actor->allows('view', 'control', null, null, 'legal.view')) {
            $cells->whereExists(AccessPolicy::scopedGrants($actor, 'view', 'control', 'd.control_id', 's.company_id', 'legal.view'));
        }

        return $cells->select(['d.id', 'd.owner_position_id', 's.company_id', 's.period_from', 's.period_until', 's.service', 'c.country', 'c.name as company', 'k.code', 'k.name'])->get();
    }

    private static function evidenceWithScope(string $date): Builder
    {
        return Coverage::valid($date)
            ->join('control_decisions as d', 'r.decision_id', 'd.id')
            ->join('control_scopes as s', 's.id', 'd.scope_id');
    }

    public static function sourceControlFor(int $version, object $target, string $today): ?int
    {
        return self::evidenceWithScope($today)
            ->where('v.id', $version)
            ->where('v.company_id', $target->company_id)
            ->where('s.service', $target->service)
            ->where('r.period_from', '<=', $target->period_from)
            ->where('v.valid_until', '>=', $target->period_from)
            ->where('r.period_until', '>=', max($target->period_from, $today))
            ->value('d.control_id');
    }

    /**
     * @param  list<int>  $companyIds
     * @param  list<int>  $decisionIds
     * @return Collection<int, stdClass>
     */
    public static function obligations(User $actor, array $decisionIds, array $companyIds, ControlFiltersData $filters): Collection
    {
        $scope = $filters->toArray();
        $visible = DB::table('legal_obligations as obligation')
            ->whereNull('obligation.withdrawn_at');
        $obligations = (clone $visible)
            ->leftJoin('positions', 'positions.id', 'obligation.owner_position_id')
            ->leftJoin('control_decisions as d', 'd.id', 'obligation.decision_id')
            ->leftJoin('control_scopes as s', 's.id', 'd.scope_id')
            ->join('companies as c', 'c.id', '=', DB::raw('coalesce(obligation.company_id, s.company_id)'))
            ->where(function ($query) use ($decisionIds, $companyIds, $scope) {
                $query->whereIn('obligation.decision_id', $decisionIds);
                if (empty($scope['control_id'])) {
                    $query->orWhere(fn ($standalone) => $standalone->whereNull('obligation.decision_id')
                        ->whereIn('c.id', $companyIds)
                        ->when($scope['scope_id'] ?? null, fn ($q, $id) => $q->whereIn('c.id', DB::table('control_scopes')
                            ->select('company_id')->where('id', $id))));
                }
            })
            ->when($filters->company(), fn ($q, $id) => $q->where('c.id', $id))
            ->when($scope['country'] ?? null, fn ($q, $country) => $q->where('c.country', $country))
            ->orderByDesc('obligation.id')
            ->get([
                'obligation.id',
                'obligation.batch_id',
                'c.id as company_id', 'c.country', 'c.name as company',
                'obligation.decision_id',
                'obligation.regulation',
                'obligation.article',
                'obligation.duty',
                'obligation.owner_position_id',
                'obligation.version_id',
                'obligation.valid_from',
                'obligation.valid_until',
                'obligation.status',
                DB::raw("coalesce(positions.name, 'Cargo pendiente') as owner"),
            ]);

        // El filtro de pantalla no puede retirar empresas al guardar el formulario.
        $members = $visible->whereIn('obligation.batch_id', $obligations->pluck('batch_id')->filter()->unique())
            ->whereIn('obligation.company_id', $companyIds)
            ->get(['batch_id', 'company_id'])->groupBy('batch_id');
        $permitted = DocumentPolicy::permitted($actor, $obligations->pluck('version_id'));
        foreach ($obligations as $obligation) {
            $obligation->company_ids = $members->get($obligation->batch_id)?->pluck('company_id')->all() ?? [$obligation->company_id];
            unset($obligation->batch_id);
            if (! isset($permitted[$obligation->version_id])) {
                $obligation->version_id = null;
            }
        }

        return $obligations;
    }

    /** @return list<array{id: int, title: string, company_id: int, number: int}> */
    public static function policies(User $actor): array
    {
        return DocumentPolicy::current()->get()
            ->filter(fn ($version) => DocumentPolicy::download($actor, $version))
            ->map(fn ($version) => [
                'id' => $version->id,
                'title' => $version->title,
                'company_id' => $version->company_id,
                'number' => $version->number,
            ])
            ->values()
            ->all();
    }

    /** @return list<array<string, int|string>> */
    public static function evidence(User $actor, string $today): array
    {
        return self::evidenceWithScope($today)
            ->get([
                'v.title', 'v.id as version_id', 'v.number', 'v.valid_until',
                'r.period_from', 'r.period_until', 'r.id', 'r.company_id',
                'r.owner_position_id', 'r.owner_id', 'd.control_id', 's.service',
            ])
            ->filter(fn ($version) => EvidencePolicy::file($actor, $version))
            ->map(fn ($version) => [
                'id' => $version->version_id,
                'title' => $version->title,
                'company_id' => $version->company_id,
                'number' => $version->number,
                'control_id' => $version->control_id,
                'service' => $version->service,
                'valid_until' => $version->valid_until,
                'period_from' => $version->period_from,
                'period_until' => $version->period_until,
            ])
            ->values()
            ->all();
    }
}
